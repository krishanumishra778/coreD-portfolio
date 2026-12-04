<?php

namespace App\CoreD\Requirements;

use App\CoreD\Models\Requirement;
use App\CoreD\Models\RequirementAttachment;
use App\CoreD\Models\RequirementEvent;
use App\CoreD\Security\MalwareScanner;
use App\CoreD\Services\AlertService;
use App\CoreD\Models\RequirementSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Private, resumable uploads for the requirements portal (OWASP File Upload Cheat Sheet controls):
 *  - allow-listed category -> kind -> extension + declared type, per-kind size caps, per-session count/total caps
 *  - random storage keys outside the web root; the client's file name is only a sanitised display label
 *  - signature (magic bytes) check after assembly; kind-specific structure checks (image decode, MP4 ftyp, PDF active content)
 *  - images get a re-encoded derivative (content disarm) used for staff previews; the original is never served inline
 *  - malware scan (Security/MalwareScanner): local EICAR/executable check always, then the configured engine. Only a clean
 *    engine result makes a file available; otherwise it stays `pending_review` (blocked) until a later re-scan
 *    (`cored:requirements-scan`) clears it or a permitted CRM user releases it. Infected files are deleted at once.
 *  - retention: sent briefs and their files are deleted CORED_REQ_RETENTION_DAYS after submission (privacy notice)
 */
class RequirementUploads
{
    public const KIND_BY_CATEGORY = ['logo' => 'image', 'image' => 'image', 'video' => 'video', 'document' => 'pdf'];

    public const EXT = ['image' => ['png', 'jpg', 'jpeg', 'webp'], 'video' => ['mp4'], 'pdf' => ['pdf']];

    public const MIME = ['image' => ['image/png', 'image/jpeg', 'image/webp'], 'video' => ['video/mp4'], 'pdf' => ['application/pdf']];

    public static function root(): string
    {
        return rtrim(storage_path(trim((string) config('cored.requirements.uploads.disk_path', 'app/cored-requirements'), '/')), '/');
    }

    public static function cfg(string $key, mixed $default = null): mixed
    {
        return config('cored.requirements.uploads.'.$key, $default);
    }

    public static function policy(): array
    {
        return ['chunk_bytes' => (int) self::cfg('chunk_bytes'), 'max_files' => (int) self::cfg('max_files'),
            'max_total_bytes' => (int) self::cfg('max_total_bytes'), 'max_bytes' => self::cfg('max_bytes'), 'max_links' => (int) self::cfg('max_links', 10)];
    }

    /** @return array{0: ?RequirementAttachment, 1: ?string} */
    public function init(RequirementSession $s, array $in): array
    {
        $category = (string) ($in['category'] ?? '');
        $kind = self::KIND_BY_CATEGORY[$category] ?? null;
        $name = self::displayName((string) ($in['name'] ?? ''));
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $size = filter_var($in['size'] ?? null, FILTER_VALIDATE_INT);
        $type = strtolower(trim((string) ($in['type'] ?? '')));
        $service = $in['service'] ?? null;

        if (! $kind) {
            return [null, 'category'];
        }
        if ($name === '' || ! in_array($ext, self::EXT[$kind], true)) {
            return [null, 'file_type'];
        }
        if ($type !== '' && $type !== 'application/octet-stream' && ! in_array($type, self::MIME[$kind], true)) {
            return [null, 'file_type'];
        }
        $max = (int) (self::cfg('max_bytes')[$kind] ?? 0);
        if (! is_int($size) || $size < 1 || $size > $max) {
            return [null, 'file_size'];
        }
        if ($service !== null && ! (is_string($service) && in_array($service, RequirementSchema::serviceIds(), true))) {
            return [null, 'service'];
        }

        // Reserve count and bytes atomically so parallel uploads cannot exceed the session caps.
        $ok = DB::table('cored_requirement_sessions')->where('id', $s->id)
            ->where('upload_count', '<', (int) self::cfg('max_files'))
            ->whereRaw('upload_bytes + ? <= ?', [$size, (int) self::cfg('max_total_bytes')])
            ->update(['upload_count' => DB::raw('upload_count + 1'), 'upload_bytes' => DB::raw('upload_bytes + '.(int) $size), 'updated_at' => now()]);
        if (! $ok) {
            return [null, 'session_limit'];
        }

        $a = RequirementAttachment::create([
            'public_id' => strtolower((string) Str::ulid()), 'session_id' => $s->id, 'category' => $category, 'service' => $service,
            'kind' => $kind, 'display_name' => $name, 'declared_mime' => $type ?: null, 'expected_bytes' => $size, 'state' => 'uploading',
            'expires_at' => now()->addHours((int) config('cored.requirements.draft_upload_hours', 24)),
        ]);

        return [$a, null];
    }

    /** Chunks are stored separately and may be re-sent (idempotent); no gaps are allowed. */
    public function chunk(RequirementAttachment $a, int $index, string $body): ?string
    {
        if ($a->state !== 'uploading') {
            return 'state';
        }
        $chunk = (int) self::cfg('chunk_bytes');
        $count = (int) ceil($a->expected_bytes / $chunk);
        $len = strlen($body);
        if ($index < 0 || $index >= $count || $index > $a->chunks_received) {
            return 'chunk_index';
        }
        $expected = $index < $count - 1 ? $chunk : $a->expected_bytes - $chunk * ($count - 1);
        if ($len !== $expected) {
            return 'chunk_size';
        }
        $dir = self::root().'/drafts/'.$a->public_id;
        if (! is_dir($dir) && ! @mkdir($dir, 0750, true) && ! is_dir($dir)) {
            return 'storage';
        }
        if (file_put_contents($dir.'/'.sprintf('%05d', $index), $body, LOCK_EX) !== $len) {
            return 'storage';
        }
        RequirementAttachment::whereKey($a->id)->where('chunks_received', '<=', $index)->update(['chunks_received' => $index + 1]);

        return null;
    }

    /** Assemble, verify and classify. Returns the fresh model. */
    public function complete(RequirementAttachment $a): RequirementAttachment
    {
        if ($a->state !== 'uploading') {
            return $a;
        }
        $chunk = (int) self::cfg('chunk_bytes');
        $count = (int) ceil($a->expected_bytes / $chunk);
        $dir = self::root().'/drafts/'.$a->public_id;
        for ($i = 0; $i < $count; $i++) {
            if (! is_file($dir.'/'.sprintf('%05d', $i))) {
                return $this->reject($a, 'incomplete', false);
            }
        }
        $key = 'files/'.now()->format('Y/m').'/'.Str::random(40);
        $path = self::root().'/'.$key;
        @mkdir(dirname($path), 0750, true);
        $out = fopen($path, 'wb');
        $hash = hash_init('sha256');
        $bytes = 0;
        for ($i = 0; $i < $count; $i++) {
            $part = file_get_contents($dir.'/'.sprintf('%05d', $i));
            fwrite($out, $part);
            hash_update($hash, $part);
            $bytes += strlen($part);
        }
        fclose($out);
        self::rmdir($dir);
        $a->forceFill(['storage_key' => $key, 'bytes' => $bytes, 'sha256' => hash_final($hash)])->save();

        if ($bytes !== (int) $a->expected_bytes) {
            return $this->reject($a, 'size_mismatch');
        }
        [$mime, $why] = $this->inspect($a->kind, $path);
        if ($why !== null) {
            return $this->reject($a, $why);
        }
        $a->detected_mime = $mime;
        if ($a->kind === 'image') {
            $a->preview_key = $this->preview($path);
            if ($a->preview_key === null) {
                return $this->reject($a, 'image_decode');
            }
        }
        $this->applyScan($a, $path);

        return $a;
    }

    /** Scan one stored original and move the attachment to its next state. Returns the scanner result. */
    public function applyScan(RequirementAttachment $a, ?string $path = null): string
    {
        $path ??= self::path($a->storage_key);
        if (! $path || ! is_file($path)) {                    // stored original gone: stop retrying, keep the file blocked
            $a->forceFill(['state_reason' => 'file_missing', 'scan_attempts' => 255, 'scanned_at' => now()])->save();

            return 'missing';
        }
        $r = app(MalwareScanner::class)->scan($path, $a->id);
        if ($r['result'] !== 'none') {                          // "none" = no engine yet: not an attempt, re-scan as soon as one exists
            $a->forceFill(['scan_engine' => $r['engine'], 'scan_attempts' => min(255, (int) $a->scan_attempts + 1), 'scanned_at' => now()]);
        }
        if ($r['result'] === 'infected') {
            $this->reject($a, 'malware');
            if ($a->requirement_id) {
                RequirementEvent::create(['requirement_id' => $a->requirement_id, 'user_id' => null, 'type' => 'attachment_scan',
                    'data' => ['file' => $a->public_id, 'result' => 'infected', 'engine' => $r['engine'], 'signature' => $r['signature']], 'created_at' => now()]);
            }
            try {
                app(AlertService::class)->malware((int) $r['event_id'], $a, $r);
            } catch (\Throwable $e) {
                Log::warning('cored.scan.alert_failed', ['error' => class_basename($e)]);
            }

            return 'infected';
        }
        $a->state = $r['result'] === 'clean' ? 'available' : 'pending_review';
        $a->state_reason = match ($r['result']) {
            'clean' => 'scanned_clean',
            'none' => 'awaiting_staff_review',
            'too_large' => 'too_large_for_scanner',
            default => 'scanner_unavailable',
        };
        $a->save();
        if ($a->requirement_id && $a->state === 'available') {
            RequirementEvent::create(['requirement_id' => $a->requirement_id, 'user_id' => null, 'type' => 'attachment_scan',
                'data' => ['file' => $a->public_id, 'result' => 'clean', 'engine' => $r['engine']], 'created_at' => now()]);
        }

        return $r['result'];
    }

    /**
     * Background re-scan (`cored:requirements-scan`, every 5 minutes): files still blocked because no engine was configured
     * or the engine failed. Files a person already released or rejected are never touched; too-large files are skipped.
     */
    public function rescanPending(int $limit = 20): array
    {
        $stats = ['scanned' => 0, 'clean' => 0, 'infected' => 0, 'still_blocked' => 0];
        if (MalwareScanner::engine() === 'none') {
            return $stats;
        }
        $max = (int) config('cored.requirements.uploads.scan.max_attempts', 5);
        RequirementAttachment::where('state', 'pending_review')->whereIn('state_reason', ['awaiting_staff_review', 'scanner_unavailable'])
            ->whereNotNull('storage_key')->where('scan_attempts', '<', $max)
            ->where(fn ($q) => $q->whereNull('scanned_at')->orWhere('scanned_at', '<=', now()->subMinutes(4)))
            ->orderBy('id')->limit($limit)->get()->each(function (RequirementAttachment $a) use (&$stats) {
                $res = $this->applyScan($a);
                $stats['scanned']++;
                $stats[$res === 'clean' ? 'clean' : ($res === 'infected' ? 'infected' : 'still_blocked')]++;
            });

        return $stats;
    }

    public function remove(RequirementAttachment $a): void
    {
        if ($a->requirement_id !== null || in_array($a->state, ['removed', 'expired'], true)) {
            return;
        }
        $this->deleteFiles($a);
        $release = ! in_array($a->state, ['rejected'], true);      // rejected uploads were released already
        $a->forceFill(['state' => 'removed', 'storage_key' => null, 'preview_key' => null])->save();
        if ($release) {
            $this->release($a);
        }
    }

    /** Draft cleanup (scheduled hourly): unattached uploads past their expiry, and their chunk folders. */
    public function cleanup(): array
    {
        $n = 0;
        RequirementAttachment::whereNull('requirement_id')->whereNotIn('state', ['removed', 'expired'])->where('expires_at', '<', now())
            ->orderBy('id')->limit(500)->get()->each(function (RequirementAttachment $a) use (&$n) {
                $this->deleteFiles($a);
                $a->forceFill(['state' => 'expired', 'storage_key' => null, 'preview_key' => null])->save();
                $n++;
            });
        $sessions = RequirementSession::where('expires_at', '<', now()->subDays(30))
            ->whereNotExists(fn ($q) => $q->from('cored_requirements')->whereColumn('cored_requirements.session_id', 'cored_requirement_sessions.id'))
            ->delete();

        return ['expired_uploads' => $n, 'sessions_deleted' => $sessions] + $this->purgeExpiredBriefs();
    }

    /**
     * Retention (privacy notice): delete sent briefs older than CORED_REQ_RETENTION_DAYS with their files, links, services
     * and events. The Krayin person and lead are not touched. 0 disables the job. Batches of 100 per run.
     */
    public function purgeExpiredBriefs(): array
    {
        $days = (int) config('cored.requirements.retention_days', 730);
        if ($days <= 0) {
            return ['briefs_deleted' => 0];
        }
        $n = 0;
        Requirement::where('submitted_at', '<', now()->subDays($days))->orderBy('id')->limit(100)->get()->each(function (Requirement $r) use (&$n) {
            $atts = RequirementAttachment::where('requirement_id', $r->id)->get();
            $atts->each(fn (RequirementAttachment $a) => $this->deleteFiles($a));
            DB::transaction(function () use ($r, $atts) {
                DB::table('cored_scan_events')->whereIn('attachment_id', $atts->pluck('id'))->update(['attachment_id' => null]);
                RequirementAttachment::where('requirement_id', $r->id)->delete();
                RequirementEvent::where('requirement_id', $r->id)->delete();
                DB::table('cored_requirement_services')->where('requirement_id', $r->id)->delete();
                $r->delete();
            });
            $n++;
        });
        if ($n > 0) {
            Log::info('cored.requirements.retention_purge', ['briefs' => $n, 'days' => $days]);  // counts only, no client data
        }

        return ['briefs_deleted' => $n];

    }

    public static function path(?string $key): ?string
    {
        if (! $key || ! preg_match('#^(files|previews)/\d{4}/\d{2}/[A-Za-z0-9]{40}(\.(png|jpg))?$#', $key)) {
            return null;
        }
        $p = self::root().'/'.$key;

        return is_file($p) ? $p : null;
    }

    public static function displayName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^\p{L}\p{N} ._()\-]/u', '_', $name) ?? '';
        $name = preg_replace('/\.{2,}/', '.', ltrim($name, '. ')) ?? '';

        return mb_substr(trim($name), -120);
    }

    /** @return array{0: ?string, 1: ?string} [detected mime, rejection reason] */
    protected function inspect(string $kind, string $path): array
    {
        $fh = fopen($path, 'rb');
        $head = (string) fread($fh, 64);
        fclose($fh);

        if ($kind === 'image') {
            $mime = match (true) {
                str_starts_with($head, "\x89PNG\r\n\x1a\n") => 'image/png',
                str_starts_with($head, "\xFF\xD8\xFF") => 'image/jpeg',
                substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WEBP' => 'image/webp',
                default => null,
            };
            if (! $mime) {
                return [null, 'signature'];
            }
            $info = @getimagesize($path);
            if (! $info || $info['mime'] !== $mime || $info[0] < 1 || $info[1] < 1 || $info[0] > 12000 || $info[1] > 12000 || $info[0] * $info[1] > 60_000_000) {
                return [null, 'image_invalid'];
            }

            return [$mime, null];
        }
        if ($kind === 'video') {
            $brand = substr($head, 8, 4);
            if (substr($head, 4, 4) !== 'ftyp' || ! preg_match('/^(isom|iso[2-9]|mp4[12]|avc1|M4V |mmp4|dash|MSNV|f4v )$/', $brand)) {
                return [null, 'signature'];
            }

            return ['video/mp4', null];
        }
        if ($kind === 'pdf') {
            if (! str_starts_with($head, '%PDF-')) {
                return [null, 'signature'];
            }
            // Refuse PDFs that declare active content in their (uncompressed) object syntax. Compressed object streams can hide
            // such keys, which is why PDFs also stay pending staff review unless a scanner clears them.
            $fh = fopen($path, 'rb');
            $tail = '';
            while (! feof($fh)) {
                $buf = $tail.fread($fh, 1 << 20);
                if (preg_match('#/(JavaScript|JS|Launch|EmbeddedFile|RichMedia|XFA|AA)\b#', $buf)) {
                    fclose($fh);

                    return [null, 'pdf_active_content'];
                }
                $tail = substr($buf, -32);
            }
            fclose($fh);

            return ['application/pdf', null];
        }

        return [null, 'file_type'];
    }

    /** Re-encode through GD (drops metadata and any trailing payload), max 1600 px. Returns the storage key or null. */
    protected function preview(string $path): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }
        $img = @imagecreatefromstring((string) file_get_contents($path));
        if (! $img) {
            return null;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, 1600 / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $key = 'previews/'.now()->format('Y/m').'/'.Str::random(40).'.png';
        @mkdir(dirname(self::root().'/'.$key), 0750, true);
        $ok = imagepng($dst, self::root().'/'.$key, 6);
        imagedestroy($img);
        imagedestroy($dst);

        return $ok ? $key : null;
    }

    protected function reject(RequirementAttachment $a, string $reason, bool $hasFile = true): RequirementAttachment
    {
        $this->deleteFiles($a);
        $a->forceFill(['state' => 'rejected', 'state_reason' => $reason, 'storage_key' => null, 'preview_key' => null])->save();
        $this->release($a);

        return $a;
    }

    protected function release(RequirementAttachment $a): void
    {
        DB::table('cored_requirement_sessions')->where('id', $a->session_id)->update([
            'upload_count' => DB::raw('CASE WHEN upload_count > 0 THEN upload_count - 1 ELSE 0 END'),
            'upload_bytes' => DB::raw('CASE WHEN upload_bytes > '.($b = (int) $a->expected_bytes).' THEN upload_bytes - '.$b.' ELSE 0 END'),
        ]);
    }

    protected function deleteFiles(RequirementAttachment $a): void
    {
        foreach ([$a->storage_key, $a->preview_key] as $k) {
            if ($p = self::path($k)) {
                @unlink($p);
            }
        }
        self::rmdir(self::root().'/drafts/'.$a->public_id);
    }

    protected static function rmdir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (glob($dir.'/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($dir);
    }
}
