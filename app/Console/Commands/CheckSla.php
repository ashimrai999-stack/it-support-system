<?php

namespace App\Console\Commands;

use App\Services\SlaService;
use Illuminate\Console\Command;

class CheckSla extends Command
{
    protected $signature = 'tickets:check-sla {--backfill : First give unfinished tickets without SLA dates their due dates}';

    protected $description = 'Warn about tickets close to their SLA deadline and escalate the overdue ones';

    public function handle(SlaService $sla): int
    {
        if ($this->option('backfill')) {
            $this->info('Due dates added to ' . $sla->backfill() . ' ticket(s).');
        }

        $result = $sla->check();

        $this->info("At risk (warned): {$result['at_risk']}. Breached (escalated): {$result['breached']}.");

        return self::SUCCESS;
    }
}