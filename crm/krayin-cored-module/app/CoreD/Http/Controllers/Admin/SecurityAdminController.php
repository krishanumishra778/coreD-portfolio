<?php

namespace App\CoreD\Http\Controllers\Admin;

use App\CoreD\Models\AlertLog;
use App\CoreD\Requirements\RequirementUploads;
use App\CoreD\Security\MalwareScanner;
use App\CoreD\Services\AlertService;
use App\CoreD\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * CRM > Security: virus-scanning status and history for requirements uploads, and who gets CRM alerts.
 * Route permissions come from Config/acl.php: security (view) and security.manage (change settings, run tests and re-scans).
 * The page never shows file names, file contents or client details, only receipts, engines, results and threat names.
 */
class SecurityAdminController
{
    public function index(): View
    {
        $events = DB::table('cored_scan_events as e')
            ->leftJoin('cored_requirement_attachments as a', 'a.id', '=', 'e.attachment_id')
            ->leftJoin('cored_requirements as r', 'r.id', '=', 'a.requirement_id')
            ->orderByDesc('e.id')->limit(50)
            ->get(['e.id', 'e.engine', 'e.result', 'e.signature', 'e.error', 'e.ms', 'e.is_test', 'e.created_at', 'a.kind', 'a.requirement_id', 'r.public_ref']);

        $blocked = DB::table('cored_requirement_attachments')->where('state', 'pending_review')
            ->select('state_reason', DB::raw('count(*) as n'))->groupBy('state_reason')->pluck('n', 'state_reason')->all();

        $since = now()->subDays(30);
        $totals = DB::table('cored_scan_events')->where('is_test', false)->where('created_at', '>=', $since)
            ->select('result', DB::raw('count(*) as n'))->groupBy('result')->pluck('n', 'result')->all();

        $alerts = AlertLog::orderByDesc('id')->limit(25)->get(['id', 'event', 'ref_id', 'channel', 'status', 'attempts', 'error', 'created_at', 'sent_at']);

        return view('cored::admin.security.index', [
            'scanner' => MalwareScanner::status(),
            'events' => $events,
            'blocked' => $blocked,
            'totals' => $totals,
            'alerts' => $alerts,
            'recipients' => Settings::notifyTo(),
            'recipientsFromEnv' => Settings::get('alerts.notify_to') === null,
            'bell' => Settings::channelOn('bell'),
            'email' => Settings::channelOn('email'),
            'mailReady' => (string) config('mail.default') !== 'log' && (string) config('mail.default') !== 'array',
            'canManage' => bouncer()->hasPermission('security.manage'),
            'retentionDays' => (int) config('cored.requirements.retention_days', 730),
        ]);
    }

    public function updateAlerts(Request $r): RedirectResponse
    {
        $raw = mb_substr((string) $r->input('recipients', ''), 0, 600);
        $list = Settings::emails($raw);
        $bad = array_values(array_filter(preg_split('/[\s,;]+/', $raw) ?: [], fn ($e) => trim($e) !== '' && ! filter_var(trim($e), FILTER_VALIDATE_EMAIL)));
        if ($bad) {
            return back()->withErrors(['recipients' => 'These addresses are not valid: '.implode(', ', array_slice($bad, 0, 3)).'.'])->withInput();
        }
        if (count(preg_split('/[\s,;]+/', trim($raw), -1, PREG_SPLIT_NO_EMPTY) ?: []) > 5) {
            return back()->withErrors(['recipients' => 'Add up to 5 addresses.'])->withInput();
        }
        $uid = auth()->guard('user')->id();
        Settings::set('alerts.notify_to', implode(',', $list), $uid);
        Settings::set('alerts.email', $r->boolean('email') ? '1' : '0', $uid);
        Settings::set('alerts.bell', $r->boolean('bell') ? '1' : '0', $uid);

        return redirect()->route('admin.cored.security.index')->with('success', 'Alert settings saved.');
    }

    public function testAlert(): RedirectResponse
    {
        $uid = (int) auth()->guard('user')->id();
        if (! $this->allow('test-alert:'.$uid, 5)) {
            return redirect()->route('admin.cored.security.index')->withErrors(['test' => 'Too many test alerts. Try again in a few minutes.']);
        }
        $res = app(AlertService::class)->test($uid);
        $txt = fn ($v) => $v === null ? 'sent' : str_replace('_', ' ', (string) $v);

        return redirect()->route('admin.cored.security.index')->with('success', 'Test alert: bell '.$txt($res['bell']).', e-mail '.$txt($res['email']).'.');
    }

    public function testScanner(): RedirectResponse
    {
        $uid = (int) auth()->guard('user')->id();
        if (! $this->allow('test-scan:'.$uid, 5)) {
            return redirect()->route('admin.cored.security.index')->withErrors(['test' => 'Too many scanner tests. Try again in a few minutes.']);
        }
        $r = app(MalwareScanner::class)->selfTest($uid);
        $msg = match ($r['result']) {
            'infected' => 'Scanner test passed: '.$r['engine'].' detected the EICAR test file ('.($r['signature'] ?? 'unknown').') in '.$r['ms'].' ms.',
            'clean' => 'Scanner test FAILED: '.$r['engine'].' did not detect the EICAR test file.',
            'none' => 'No scanning engine is configured, so there is nothing to test. Uploaded files stay blocked until reviewed.',
            default => 'Scanner test FAILED: '.$r['engine'].' returned an error ('.($r['error'] ?? 'unknown').').',
        };

        return $r['result'] === 'infected'
            ? redirect()->route('admin.cored.security.index')->with('success', $msg)
            : redirect()->route('admin.cored.security.index')->withErrors(['test' => $msg]);
    }

    public function rescan(): RedirectResponse
    {
        $uid = (int) auth()->guard('user')->id();
        if (! $this->allow('rescan:'.$uid, 6)) {
            return redirect()->route('admin.cored.security.index')->withErrors(['test' => 'Too many re-scan requests. Try again in a few minutes.']);
        }
        if (MalwareScanner::engine() === 'none') {
            return redirect()->route('admin.cored.security.index')->withErrors(['test' => 'No scanning engine is configured.']);
        }
        $s = app(RequirementUploads::class)->rescanPending(10);

        return redirect()->route('admin.cored.security.index')->with('success',
            "Re-scan: {$s['scanned']} file(s) scanned, {$s['clean']} clean, {$s['infected']} blocked as malware, {$s['still_blocked']} still waiting.");
    }

    private function allow(string $key, int $perTenMinutes): bool
    {
        $key = 'cored:security:'.$key;
        if (RateLimiter::tooManyAttempts($key, $perTenMinutes)) {
            return false;
        }
        RateLimiter::hit($key, 600);

        return true;
    }
}
