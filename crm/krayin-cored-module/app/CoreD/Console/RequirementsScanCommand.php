<?php

namespace App\CoreD\Console;

use App\CoreD\Requirements\RequirementUploads;
use App\CoreD\Security\MalwareScanner;
use Illuminate\Console\Command;

class RequirementsScanCommand extends Command
{
    protected $signature = 'cored:requirements-scan {--limit=20 : files per run} {--self-test : scan the EICAR test string with the configured engine}';

    protected $description = 'Re-scan requirements uploads that are still blocked (no engine earlier, or the engine failed)';

    public function handle(RequirementUploads $uploads, MalwareScanner $scanner): int
    {
        if ($this->option('self-test')) {
            $r = $scanner->selfTest(null);
            $this->line("engine={$r['engine']} result={$r['result']} signature=".($r['signature'] ?? '-').' error='.($r['error'] ?? '-')." ms={$r['ms']}");

            return $r['result'] === 'infected' ? self::SUCCESS : self::FAILURE;
        }
        $s = $uploads->rescanPending(max(1, min(100, (int) $this->option('limit'))));
        $this->info('engine='.MalwareScanner::engine()." scanned={$s['scanned']} clean={$s['clean']} infected={$s['infected']} still_blocked={$s['still_blocked']}");

        return self::SUCCESS;
    }
}
