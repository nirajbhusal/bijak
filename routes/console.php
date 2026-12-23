<?php

use App\Services\AuditLogger;
use App\Services\Cbms\CbmsSyncer;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bijak:sync {--resend-uncertain : Also resend credit notes whose earlier outcome is unknown, after checking CBMS by hand}', function (CbmsSyncer $syncer) {
    $this->info($syncer->syncPending(resendUncertain: (bool) $this->option('resend-uncertain')).' document(s) delivered to CBMS.');
})->purpose('Push pending documents to IRD CBMS');

Artisan::command('bijak:verify-audit', function (AuditLogger $audit) {
    $broken = $audit->firstBrokenRow();
    $broken ? $this->error("Audit log tampered at row {$broken}.") : $this->info('Audit log intact.');

    return $broken ? 1 : 0;
})->purpose('Verify the audit log hash chain');

Schedule::command('bijak:sync')->everyFiveMinutes()->withoutOverlapping();

// A public demo install starts clean every night (Nepal time).
if (config('app.demo')) {
    Schedule::command('bijak:demo --reset')->dailyAt('00:00')->withoutOverlapping();
}
