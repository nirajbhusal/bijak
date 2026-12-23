<?php

use App\Services\AuditLogger;
use App\Services\BackupService;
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

Artisan::command('bijak:backup {--keep=30 : How many backups to keep}', function (BackupService $backups, AuditLogger $audit) {
    $name = $backups->create();
    $audit->record('backup.created', null, ['file' => $name, 'automatic' => true]);
    $backups->prune(max(1, (int) $this->option('keep')));
    $this->info("Backup written to {$backups->directory()}/{$name}");
})->purpose('Back up the database and activity log to storage/app/backups');

Schedule::command('bijak:backup')->dailyAt('23:30')->withoutOverlapping();
Schedule::command('bijak:sync')->everyFiveMinutes()->withoutOverlapping();

// A public demo install starts clean every night (Nepal time).
if (config('app.demo')) {
    Schedule::command('bijak:demo --reset')->dailyAt('00:00')->withoutOverlapping();
}
