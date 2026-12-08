<?php
// Usage: php tests/booking_flow_test.php <krayin-root>      (module installed at <krayin-root>/app/CoreD, local/test database)
// End-to-end check of POST /cored/api/booking through the real controller, validation, Turnstile verifier, BookingService and the
// Krayin tables: save, retry/replay, double submit (incl. a true parallel race), slot clash, recoverable failures and Turnstile retry.
// Synthetic data only (@example.com addresses); every record it creates is removed again. Never run against production.
if (($argv[1] ?? '') === '' || ! is_dir($argv[1])) { fwrite(STDERR, "usage: php tests/booking_flow_test.php <krayin-root>\n"); exit(2); }
require $argv[1].'/vendor/autoload.php';
$app = require $argv[1].'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\CoreD\Models\Appointment;
use App\CoreD\Models\FollowUp;
use App\CoreD\Services\AlertService;
use App\CoreD\Services\AvailabilityService;
use App\CoreD\Services\FollowUpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

if ($app->environment('production')) { fwrite(STDERR, "refusing to run in production\n"); exit(2); }

config(['cored.rate_limits.booking_per_minute_ip' => 10000, 'cored.turnstile.mode' => 'required', 'cored.turnstile.secret' => 'test-secret',
    'cored.turnstile.allowed_hostnames' => ['coredhristi.com'], 'cored.alerts.email' => false, 'cored.notify_to' => null]);

$GLOBALS['ip'] = ($argv[2] ?? '') === '--worker' ? $argv[4] : '198.51.'.random_int(1, 254).'.'.random_int(1, 254);
function call(string $method, string $uri, array $json = []): array
{
    global $app;
    $req = Request::create($uri, $method, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'REMOTE_ADDR' => $GLOBALS['ip']], $json ? json_encode($json) : null);
    $res = $app->handle($req);

    return [$res->getStatusCode(), json_decode($res->getContent(), true) ?? ['raw' => substr($res->getContent(), 0, 120)]];
}
function turnstileOk(): void { Http::swap(new Illuminate\Http\Client\Factory()); Http::fake(['*' => Http::response(['success' => true, 'hostname' => 'coredhristi.com'], 200)]); }
function openSlot(): string
{
    $svc = app(AvailabilityService::class);
    for ($i = 1; $i <= 40; $i++) {
        $day = Carbon\CarbonImmutable::now('Asia/Kolkata')->addDays($i)->format('Y-m-d');
        $slots = $svc->slotsForDate($day);
        if (count($slots) >= 3) { return $day; }
    }
    fwrite(STDERR, "no open availability found in the next 40 days - seed availability rules first\n"); exit(2);
}
function payload(string $email, string $slot, string $rid, array $over = []): array
{
    return array_merge(['request_id' => $rid, 'name' => 'SYNTHETIC Booking Test', 'email' => $email, 'phone' => '+919999900001', 'company' => 'SYNTHETIC TEST CO',
        'service' => config('cored.booking.services')[0], 'channel' => 'phone', 'message' => 'Synthetic booking-flow test. Not a real enquiry.',
        'starts_at' => $slot, 'timezone' => 'Asia/Kolkata', 'website' => '', 'consent' => ['terms' => true, 'privacy' => true], 'turnstile_token' => 'tok-'.bin2hex(random_bytes(6))], $over);
}
$pass = 0; $fail = 0;
function t(string $n, bool $c): void { global $pass, $fail; $c ? $pass++ : $fail++; echo ($c ? 'PASS ' : 'FAIL ').$n."\n"; }

// ---- parallel worker mode: php tests/booking_flow_test.php <root> --worker <json-file>
if (($argv[2] ?? '') === '--worker') {
    turnstileOk(); RateLimiter::clear('cored:booking:ip:'.$GLOBALS['ip']);
    [$s, $b] = call('POST', '/cored/api/booking', json_decode(file_get_contents($argv[3]), true));
    echo json_encode(['status' => $s, 'ok' => $b['ok'] ?? null]); exit(0);
}

$run = bin2hex(random_bytes(4)); $mail = "booking-test-$run@example.com"; $day = openSlot();
$slots = app(AvailabilityService::class)->slotsForDate($day);
$count = fn () => Appointment::where('request_id', 'like', "bft{$run}%")->count();
$cleanup = function () use ($run, $mail) {
    $ids = Appointment::where('request_id', 'like', "bft{$run}%")->get();
    foreach ($ids as $a) {
        $fu = FollowUp::where('lead_id', $a->lead_id)->get();
        foreach ($fu as $f) { DB::table('lead_activities')->where('activity_id', $f->activity_id)->delete(); DB::table('person_activities')->where('activity_id', $f->activity_id)->delete(); DB::table('activities')->where('id', $f->activity_id)->delete(); $f->delete(); }
        if ($a->activity_id) { DB::table('lead_activities')->where('activity_id', $a->activity_id)->delete(); DB::table('person_activities')->where('activity_id', $a->activity_id)->delete(); DB::table('activities')->where('id', $a->activity_id)->delete(); }
        if ($a->lead_id) { DB::table('leads')->where('id', $a->lead_id)->delete(); }
        $a->delete();
    }
    DB::table('persons')->whereRaw('LOWER(CAST(emails AS CHAR)) LIKE ?', ['%'.$mail.'%'])->delete();
};
register_shutdown_function($cleanup);

// 1. a valid request saves exactly one appointment, one lead, one follow-up, and records consent
turnstileOk(); RateLimiter::clear('cored:booking:ip:'.$GLOBALS['ip']);
[$s, $b] = call('POST', '/cored/api/booking', payload($mail, $slots[0], "bft{$run}A".str_repeat('a', 12)));
t('valid request -> 200 ok requested', $s === 200 && ($b['ok'] ?? false) === true && ($b['status'] ?? '') === 'requested');
$a = Appointment::where('request_id', "bft{$run}A".str_repeat('a', 12))->first();
t('one appointment saved', $a !== null && $count() === 1);
t('lead, activity and follow-up linked', $a && $a->lead_id && $a->activity_id && FollowUp::where('lead_id', $a->lead_id)->count() === 1);
t('consent recorded on the appointment', $a && $a->consent_at !== null && $a->consent_scope === 'terms,privacy' && $a->consent_version === config('cored.consent_version'));
$desc = (string) DB::table('leads')->where('id', $a->lead_id ?? 0)->value('description');
t('lead description has company, time, service, channel and consent', str_contains($desc, 'SYNTHETIC TEST CO') && str_contains($desc, 'Requested time:') && str_contains($desc, 'Preferred channel: phone') && str_contains($desc, 'Terms and Privacy Notice accepted'));
t('no duplicate person for the email', DB::table('persons')->whereRaw('LOWER(CAST(emails AS CHAR)) LIKE ?', ['%'.$mail.'%'])->count() === 1);

// 2. replay: the same request_id again (double tap / retry after a lost response) saves nothing more and still confirms
turnstileOk();
[$s, $b] = call('POST', '/cored/api/booking', payload($mail, $slots[0], "bft{$run}A".str_repeat('a', 12)));
t('replay of the same request_id -> 200 ok', $s === 200 && ($b['ok'] ?? false) === true);
t('replay creates no second record', $count() === 1 && FollowUp::where('lead_id', $a->lead_id)->count() === 1 && DB::table('leads')->where('title', 'like', 'Appointment: SYNTHETIC Booking Test')->where('id', $a->lead_id)->count() === 1);

// 3. a different request for a taken slot is refused without writing
turnstileOk();
[$s, $b] = call('POST', '/cored/api/booking', payload("other-$run@example.com", $slots[0], "bft{$run}B".str_repeat('b', 12)));
t('slot already taken -> 409', $s === 409 && ($b['ok'] ?? true) === false);
t('slot clash leaves nothing behind', $count() === 1 && DB::table('persons')->whereRaw('LOWER(CAST(emails AS CHAR)) LIKE ?', ["%other-$run@example.com%"])->count() === 0);

// 4. recoverable failure inside the save: nothing persists, the visitor is told it is safe to retry, and the retry then succeeds once
$boom = new class(app(Webkul\Activity\Repositories\ActivityRepository::class)) extends FollowUpService { public static int $left = 1;
    public function create($lead, $person, string $kind, string $sourceName, array $d): ?App\CoreD\Models\FollowUp { if (self::$left-- > 0) { throw new RuntimeException('simulated downstream failure'); } return parent::create($lead, $person, $kind, $sourceName, $d); } };
app()->instance(FollowUpService::class, $boom);
$rid = "bft{$run}C".str_repeat('c', 12); $before = DB::table('leads')->count();
turnstileOk();
[$s, $b] = call('POST', '/cored/api/booking', payload($mail, $slots[1], $rid));
t('failure while saving -> 503 retry_safe, no success claimed', $s === 503 && ($b['ok'] ?? true) === false && ($b['retry_safe'] ?? false) === true);
t('failed save rolled back completely', Appointment::where('request_id', $rid)->count() === 0 && DB::table('leads')->count() === $before);
turnstileOk();
[$s, $b] = call('POST', '/cored/api/booking', payload($mail, $slots[1], $rid));
t('retry with the same request_id -> 200 ok', $s === 200 && ($b['ok'] ?? false) === true);
t('retry produced exactly one record', Appointment::where('request_id', $rid)->count() === 1);
app()->forgetInstance(FollowUpService::class); app()->offsetUnset(FollowUpService::class);

// 5. failure AFTER the save (alerts): still confirmed, nothing undone, no invitation to submit again
app()->instance(AlertService::class, new class extends AlertService { public function __construct() {} public function appointment(int $appointmentId, int $leadId, array $d, array $a, ?int $ownerId = null): array { throw new RuntimeException('mail down'); } });
$rid = "bft{$run}D".str_repeat('d', 12); turnstileOk();
[$s, $b] = call('POST', '/cored/api/booking', payload($mail, $slots[2], $rid));
t('alert failure after save -> still 200 ok', $s === 200 && ($b['ok'] ?? false) === true);
t('appointment stays saved when the alert fails', Appointment::where('request_id', $rid)->count() === 1);
app()->forgetInstance(AlertService::class); app()->offsetUnset(AlertService::class);

// 6. Turnstile: a failed verification writes nothing; the retry (same request_id, fresh token) is verified on its own
$rid = "bft{$run}E".str_repeat('e', 12); $sentKeys = [];
Http::swap(new Illuminate\Http\Client\Factory());
Http::fake(function ($req) use (&$sentKeys) { $d = $req->data(); $sentKeys[] = $d['idempotency_key'] ?? null;
    return Http::response(['success' => count($sentKeys) > 1, 'hostname' => 'coredhristi.com', 'error-codes' => count($sentKeys) > 1 ? [] : ['timeout-or-duplicate']], 200); });
$slot3 = $slots[3] ?? $slots[0];
[$s1] = call('POST', '/cored/api/booking', payload($mail, $slot3, $rid, ['turnstile_token' => 'first-token-'.$run]));
t('rejected Turnstile token -> 422 and nothing saved', $s1 === 422 && Appointment::where('request_id', $rid)->count() === 0);
[$s2] = call('POST', '/cored/api/booking', payload($mail, $slot3, $rid, ['turnstile_token' => 'second-token-'.$run]));
t('retry with a fresh token and the same request_id -> 200', $s2 === 200 && Appointment::where('request_id', $rid)->count() === 1);
t('Turnstile idempotency key differs per token (a retry is never answered from the first result)', count($sentKeys) === 2 && $sentKeys[0] !== $sentKeys[1] && preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/', (string) $sentKeys[0]) === 1);
t('Turnstile key is not the token', ! str_contains((string) $sentKeys[0], 'first-token'));
turnstileOk();
[$s] = call('POST', '/cored/api/booking', payload($mail, $slot3, "bft{$run}F".str_repeat('f', 12), ['turnstile_token' => null]));
t('missing token fails closed -> 422', $s === 422);

// 7. validation stays strict
turnstileOk();
[$s] = call('POST', '/cored/api/booking', payload($mail, $slots[0], "bft{$run}G".str_repeat('g', 12), ['consent' => ['terms' => true, 'privacy' => false]]));
t('Terms/Privacy not accepted -> 422', $s === 422);
[$s] = call('POST', '/cored/api/booking', payload($mail, $slots[0], "bft{$run}H".str_repeat('h', 12), ['phone' => null, 'channel' => 'whatsapp']));
t('phone required for phone/WhatsApp -> 422', $s === 422);
[$s] = call('POST', '/cored/api/booking', payload($mail, $slots[0], "bft{$run}I".str_repeat('i', 12), ['service' => 'Not a service']));
t('unknown service -> 422', $s === 422);
[$s, $b] = call('POST', '/cored/api/booking', payload($mail, $slots[0], "bft{$run}J".str_repeat('j', 12), ['website' => 'http://spam.example']));
t('honeypot filled -> pretends success, saves nothing', $s === 200 && Appointment::where('request_id', "bft{$run}J".str_repeat('j', 12))->count() === 0);
[$s] = call('POST', '/cored/api/booking', payload($mail, $slots[0], 'short'));
t('malformed request_id -> 422', $s === 422);

// 8. true parallel double submit of one request_id: exactly one record, both callers get a confirmation
$rid = "bft{$run}K".str_repeat('k', 12); $slotP = $slots[4] ?? $slots[1];
$file = tempnam(sys_get_temp_dir(), 'bft'); file_put_contents($file, json_encode(payload($mail, $slotP, $rid)));
$procs = [];
foreach ([1, 2] as $i) { $procs[$i] = proc_open([PHP_BINARY, __FILE__, $argv[1], '--worker', $file, $GLOBALS['ip']], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]); }
$out = []; foreach ($procs as $i => $p) { $out[$i] = json_decode(stream_get_contents($pipes[$i][1]), true); proc_close($p); }
@unlink($file);
t('parallel double submit: both answered 200 ok', ($out[1]['status'] ?? 0) === 200 && ($out[2]['status'] ?? 0) === 200);
if (($out[1]['status'] ?? 0) !== 200 || ($out[2]['status'] ?? 0) !== 200) { echo '   workers: '.json_encode($out)."\n"; }
t('parallel double submit: exactly one record', Appointment::where('request_id', $rid)->count() === 1);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
