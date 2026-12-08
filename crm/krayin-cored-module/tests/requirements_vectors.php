<?php
/**
 * Runs the shared questionnaire vectors against App\CoreD\Requirements\RequirementSchema.
 *   php tests/requirements_vectors.php /path/to/krayin            # check fixtures/requirements-vectors.json
 *   php tests/requirements_vectors.php /path/to/krayin --write    # regenerate expectations from *.input.json (review the diff!)
 * The portal runs the same file (requirements-portal/tests/engine.test.ts), so PHP and TypeScript cannot drift.
 */
$root = $argv[1] ?? getenv('KRAYIN_ROOT') ?: '';
if (! is_file($root.'/vendor/autoload.php')) {
    fwrite(STDERR, "usage: php tests/requirements_vectors.php /path/to/krayin [--write]\n");
    exit(2);
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\CoreD\Requirements\RequirementSchema;

$dir = __DIR__.'/fixtures';
$write = in_array('--write', $argv, true);
$cases = json_decode(file_get_contents($dir.($write ? '/requirements-vectors.input.json' : '/requirements-vectors.json')), true, 64, JSON_THROW_ON_ERROR);
// expectations keep {} vs [] apart, so read them as objects
$expects = $write ? [] : json_decode(file_get_contents($dir.'/requirements-vectors.json'), false, 64, JSON_THROW_ON_ERROR);
$fail = 0;
foreach ($cases as $i => $c) {
    [$walk, $primary, $err] = RequirementSchema::normaliseServices($c['services'], $c['primary'] ?? null);
    $got = ['walk' => $walk, 'primary' => $primary, 'servicesError' => $err];
    if (! $err) {
        $v = RequirementSchema::validate($walk, $c['answers']);
        $got += ['answers' => (object) $v['answers'], 'errors' => (object) $v['errors'], 'sections' => $v['sections'], 'dropped' => $v['dropped']];
    }
    if ($write) {
        $cases[$i]['expect'] = $got;
        continue;
    }
    $a = json_encode($got, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    $b = json_encode($expects[$i]->expect ?? null, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    if ($a !== $b) {
        $fail++;
        echo "FAIL {$c['name']}\n  got:  $a\n  want: $b\n";
    } else {
        echo "PASS {$c['name']}\n";
    }
}
if ($write) {
    file_put_contents($dir.'/requirements-vectors.json', json_encode($cases, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION)."\n");
    echo 'wrote '.count($cases)." vectors\n";
    exit(0);
}
echo ($fail ? "$fail failed" : 'all '.count($cases).' passed')."\n";
exit($fail ? 1 : 0);
