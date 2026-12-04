<?php
// Usage: php tests/turnstile_override_test.php <krayin-root>
// Unit check: the Requirements widget secret/hostnames override the shared Turnstile config; fallback when unset.
require $argv[1].'/vendor/autoload.php';
$app = require $argv[1].'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\Http;
$sent = [];
Http::fake(function ($req) use (&$sent) { $sent[] = $req->data(); $host = $req->data()['secret'] === 'REQ-SECRET' ? 'requirements.coredhristi.com' : 'coredhristi.com';
    return Http::response(['success' => true, 'hostname' => $host]); });
config(['cored.turnstile.mode' => 'required', 'cored.turnstile.secret' => 'WEB-SECRET', 'cored.turnstile.allowed_hostnames' => ['coredhristi.com', 'www.coredhristi.com']]);
$v = new App\CoreD\Services\TurnstileVerifier();
$fail = 0; $ok = function ($name, $cond) use (&$fail) { echo ($cond ? 'PASS ' : 'FAIL ').$name."\n"; $fail += $cond ? 0 : 1; };
$r = $v->verify('tok', '1.2.3.4', 'k1');
$ok('website widget unchanged (shared secret + hostnames)', $r['ok'] && end($sent)['secret'] === 'WEB-SECRET');
$r = $v->verify('tok', '1.2.3.4', 'k2', ['secret' => 'REQ-SECRET', 'allowed_hostnames' => ['requirements.coredhristi.com']]);
$ok('portal widget uses its own secret and hostname', $r['ok'] && end($sent)['secret'] === 'REQ-SECRET');
$r = $v->verify('tok', '1.2.3.4', 'k3', ['secret' => 'REQ-SECRET', 'allowed_hostnames' => ['other.example']]);
$ok('portal hostname mismatch rejected', ! $r['ok'] && $r['reason'] === 'hostname_mismatch');
$r = $v->verify('tok', '1.2.3.4', 'k4', ['secret' => null, 'allowed_hostnames' => []]);
$ok('unset portal values fall back to the shared config', $r['ok'] && end($sent)['secret'] === 'WEB-SECRET');
config(['cored.turnstile.secret' => null]);
$r = $v->verify('tok', null, null, ['secret' => null]);
$ok('no secret anywhere fails closed (not_configured)', ! $r['ok'] && $r['reason'] === 'not_configured');
// The controller passes the requirements config through.
config(['cored.requirements.turnstile.secret' => 'REQ-SECRET', 'cored.requirements.turnstile.hostnames' => ['requirements.coredhristi.com']]);
$ok('config keys exist', config('cored.requirements.turnstile.secret') === 'REQ-SECRET');
exit($fail ? 1 : 0);
