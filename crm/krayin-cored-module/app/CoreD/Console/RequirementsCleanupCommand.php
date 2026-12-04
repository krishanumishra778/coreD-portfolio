<?php

namespace App\CoreD\Console;

use App\CoreD\Requirements\RequirementUploads;
use Illuminate\Console\Command;

class RequirementsCleanupCommand extends Command
{
    protected $signature = 'cored:requirements-cleanup';

    protected $description = 'Delete expired draft uploads and stale upload sessions, and sent briefs past the retention period';

    public function handle(RequirementUploads $uploads): int
    {
        $r = $uploads->cleanup();
        $this->info("expired uploads: {$r['expired_uploads']}, sessions deleted: {$r['sessions_deleted']}, briefs past retention deleted: {$r['briefs_deleted']}");

        return self::SUCCESS;
    }
}
