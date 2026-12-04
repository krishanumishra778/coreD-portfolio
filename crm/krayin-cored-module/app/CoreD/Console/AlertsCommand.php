<?php

namespace App\CoreD\Console;

use App\CoreD\Services\AlertService;
use Illuminate\Console\Command;

/** Due/overdue follow-up alerts + retry of failed alert channels. Scheduled every 5 minutes; also safe to run by hand. */
class AlertsCommand extends Command
{
    protected $signature = 'cored:alerts';

    protected $description = 'Send due/overdue follow-up alerts and retry failed alert channels (bell + email).';

    public function handle(AlertService $alerts): int
    {
        $s = $alerts->runDue();
        $this->info(sprintf('due=%d overdue=%d retried=%d stage_moves=%d', $s['due'], $s['overdue'], $s['retried'], $s['stage_moves']));

        return self::SUCCESS;
    }
}
