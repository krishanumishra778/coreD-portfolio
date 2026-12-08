<?php

namespace App\CoreD\Http\Controllers;

use App\CoreD\Models\RequirementAttachment;
use App\CoreD\Models\RequirementSession;
use App\CoreD\Requirements\RequirementIntake;
use App\CoreD\Requirements\RequirementSchema;
use App\CoreD\Requirements\RequirementUploads;
use App\CoreD\Services\TurnstileVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Public, stateless JSON API for the requirements portal. POST only (plus the CORS preflight), no cookies.
 *  POST /cored/api/requirements/session                      Turnstile -> short-lived opaque session (upload + submit capability)
 *  POST /cored/api/requirements/uploads                      reserve an upload (category, name, size, type)
 *  POST /cored/api/requirements/uploads/chunk                raw bytes; headers X-Upload-Id + X-Chunk-Index
 *  POST /cored/api/requirements/uploads/complete             {id} -> assemble + verify -> state
 *  POST /cored/api/requirements/uploads/remove               {id} -> discard a draft upload
 *  POST /cored/api/requirements                              submit the brief -> receipt
 * Every response is generic: no CRM ids, no contact lookups, no information about other submissions.
 */
class RequirementApiController
{
    public const HEADER = 'X-Requirement-Session';

    public function session(Request $r, TurnstileVerifier $turnstile): JsonResponse
    {
        if ($off = $this->disabled()) {
            return $off;
        }
        $key = 'cored:req:session:'.hash('sha256', (string) $r->ip());
        if (RateLimiter::tooManyAttempts($key, (int) config('cored.requirements.rate_limits.sessions_per_hour_ip', 12))) {
            return $this->err('rate_limited', 429);
        }
        RateLimiter::hit($key, 3600);
        $token = $r->input('turnstile_token');
        // The portal has its own Turnstile widget; its secret/hostnames fall back to the website widget's when unset.
        $t = $turnstile->verify(is_string($token) ? $token : null, $r->ip(), Str::random(24), [
            'secret' => config('cored.requirements.turnstile.secret'),
            'allowed_hostnames' => config('cored.requirements.turnstile.hostnames', []),
        ]);
        if (! $t['ok']) {
            Log::warning('cored.requirements.turnstile_failed', ['reason' => $t['reason']]);

            return $this->err('verification_failed', $t['reason'] === 'not_configured' ? 503 : 422);
        }
        $plain = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $s = RequirementSession::create(['token_hash' => hash('sha256', $plain), 'ip_hash' => hash('sha256', (string) $r->ip()),
            'expires_at' => now()->addMinutes((int) config('cored.requirements.session_minutes', 180))]);

        return response()->json(['ok' => true, 'session' => $plain, 'expires_at' => $s->expires_at->toIso8601String(),
            'uploads' => RequirementUploads::policy() + ['enabled' => (bool) config('cored.requirements.uploads.enabled')],
            'schema_version' => RequirementSchema::version()]);
    }

    public function uploadInit(Request $r, RequirementUploads $up): JsonResponse
    {
        if ($res = $this->guardUpload($r, $s)) {
            return $res;
        }
        [$a, $err] = $up->init($s, $r->only(['category', 'name', 'size', 'type', 'service']));
        if ($err) {
            return $this->err($err, 422);
        }

        return response()->json(['ok' => true, 'id' => $a->public_id, 'chunk_bytes' => (int) config('cored.requirements.uploads.chunk_bytes'),
            'chunks' => (int) ceil($a->expected_bytes / (int) config('cored.requirements.uploads.chunk_bytes'))]);
    }

    public function uploadChunk(Request $r, RequirementUploads $up): JsonResponse
    {
        if ($res = $this->guardUpload($r, $s)) {
            return $res;
        }
        if ((int) $r->header('Content-Length', 0) > (int) config('cored.requirements.uploads.chunk_bytes') + 1024) {
            return $this->err('chunk_size', 413);
        }
        $n = $r->header('X-Chunk-Index');
        $a = $this->attachment($s, (string) $r->header('X-Upload-Id'));
        if (! $a || ! is_string($n) || ! preg_match('/^\d{1,5}$/', $n)) {
            return $this->err('not_found', 404);
        }
        if ($err = $up->chunk($a, (int) $n, $r->getContent())) {
            return $this->err($err, 422);
        }

        return response()->json(['ok' => true]);
    }

    public function uploadComplete(Request $r, RequirementUploads $up): JsonResponse
    {
        if ($res = $this->guardUpload($r, $s)) {
            return $res;
        }
        $a = $this->attachment($s, (string) $r->input('id'));
        if (! $a) {
            return $this->err('not_found', 404);
        }

        return response()->json(['ok' => true, 'file' => $up->complete($a)->toClient()]);
    }

    public function uploadRemove(Request $r, RequirementUploads $up): JsonResponse
    {
        if ($res = $this->guardUpload($r, $s)) {
            return $res;
        }
        if ($a = $this->attachment($s, (string) $r->input('id'))) {
            $up->remove($a);
        }

        return response()->json(['ok' => true]);
    }

    public function submit(Request $r, RequirementIntake $intake): JsonResponse
    {
        if ($off = $this->disabled()) {
            return $off;
        }
        if (strlen($r->getContent()) > (int) config('cored.requirements.max_body_bytes', 262144)) {
            return $this->err('too_large', 413);
        }
        $ipKey = 'cored:req:submit:'.hash('sha256', (string) $r->ip());
        if (RateLimiter::tooManyAttempts($ipKey, (int) config('cored.requirements.rate_limits.submits_per_minute_ip', 5))) {
            return $this->err('rate_limited', 429);
        }
        RateLimiter::hit($ipKey, 60);
        $s = $this->findSession($r->header(self::HEADER));
        if (! $s) {
            return $this->err('session', 401);
        }
        if ((string) $r->input('website', '') !== '') {                 // honeypot: acknowledge, store nothing
            $a = '23456789ABCDEFGHJKMNPQRSTVWXYZ';                   // same alphabet and shape as a real receipt
            $pick = fn () => implode('', array_map(fn () => $a[random_int(0, 29)], range(1, 4)));

            return response()->json(['ok' => true, 'status' => 'recorded', 'receipt' => 'CDR-'.$pick().'-'.$pick()]);
        }
        $email = $r->input('answers.contact\.email');
        $email = is_string($email) ? mb_strtolower(trim($email)) : '';
        if ($email !== '') {
            $eKey = 'cored:req:email:'.hash('sha256', $email);
            if (RateLimiter::tooManyAttempts($eKey, (int) config('cored.requirements.rate_limits.submits_per_hour_email', 5))) {
                return $this->err('rate_limited', 429);
            }
            RateLimiter::hit($eKey, 3600);
        }

        $out = $intake->submit($s, $r->json()->all());
        $body = ['ok' => in_array($out['status'], ['recorded', 'replayed'], true), 'status' => $out['status']];
        foreach (['receipt', 'errors', 'attachments'] as $k) {
            if (isset($out[$k])) {
                $body[$k] = $out[$k];
            }
        }

        return response()->json($body, $out['http']);
    }

    // ------------------------------------------------------------------ helpers

    protected function guardUpload(Request $r, ?RequirementSession &$s): ?JsonResponse
    {
        if ($off = $this->disabled()) {
            return $off;
        }
        if (! config('cored.requirements.uploads.enabled')) {
            return $this->err('uploads_disabled', 403);
        }
        $s = $this->findSession($r->header(self::HEADER));
        if (! $s) {
            return $this->err('session', 401);
        }
        $key = 'cored:req:upload:'.$s->id;
        if (RateLimiter::tooManyAttempts($key, (int) config('cored.requirements.rate_limits.upload_calls_per_minute_session', 240))) {
            return $this->err('rate_limited', 429);
        }
        RateLimiter::hit($key, 60);

        return null;
    }

    protected function findSession(?string $token): ?RequirementSession
    {
        if (! is_string($token) || ! preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            return null;
        }

        return RequirementSession::where('token_hash', hash('sha256', $token))->where('expires_at', '>', now())->first();
    }

    protected function attachment(RequirementSession $s, string $id): ?RequirementAttachment
    {
        return preg_match('/^[0-9a-z]{26}$/', $id) ? RequirementAttachment::where('public_id', $id)->where('session_id', $s->id)->first() : null;
    }

    protected function disabled(): ?JsonResponse
    {
        return config('cored.requirements.enabled') ? null : $this->err('disabled', 404);
    }

    protected function err(string $code, int $status): JsonResponse
    {
        return response()->json(['ok' => false, 'error' => $code], $status);
    }
}
