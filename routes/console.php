<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every 5 minutes: warn about tickets at risk and escalate the ones that breached their SLA.
Schedule::command('tickets:check-sla')->everyFiveMinutes()->withoutOverlapping();
