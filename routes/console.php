<?php

use App\Services\Anchorer;
use App\Services\AuditLogger;
use App\Services\BackupService;
use App\Services\Cbms\CbmsSyncer;
use App\Services\Solana\SolanaClient;
use App\Support\Base58;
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

Artisan::command('bijak:solana-key', function () {
    $pair = sodium_crypto_sign_keypair();
    $this->line('Wallet address (send it a little SOL for fees): '.Base58::encode(sodium_crypto_sign_publickey($pair)));
    $this->line('SOLANA_SECRET_KEY='.Base58::encode(sodium_crypto_sign_secretkey($pair)));
    $this->warn('Put the second line in your .env or bijak.env. Anyone who has it can spend from this wallet; it is not stored anywhere else.');
})->purpose('Make a new Solana wallet key for sealing bills');

Artisan::command('bijak:anchor {--verify : Check every seal against the records and the blockchain, and write nothing}', function (Anchorer $anchorer, SolanaClient $solana, AuditLogger $audit) {
    if (! $solana->configured()) {
        $this->line('Solana sealing is switched off. Set SOLANA_ANCHOR=true and SOLANA_SECRET_KEY to use it.');

        return 0;
    }
    if ($this->option('verify')) {
        $problems = $anchorer->verify(onChain: true);
        $problems ? array_map($this->error(...), $problems) : $this->info('Every seal matches the records and the blockchain.');

        return $problems ? 1 : 0;
    }
    try {
        $anchor = $anchorer->anchorPending();
    } catch (Throwable $e) {
        $this->error('Could not seal: '.$e->getMessage().' Nothing was stored; the next run will try again.');

        return 1;
    }
    if ($anchor) {
        $audit->record('solana.sealed', null, ['bills' => $anchor->document_count, 'transaction' => $anchor->signature, 'cluster' => $anchor->cluster]);
    }
    $this->info($anchor ? "Sealed {$anchor->document_count} bill(s) in Solana transaction {$anchor->signature}" : 'Nothing new to seal.');

    return 0;
})->purpose('Seal new bills and the activity log on the Solana blockchain');

Schedule::command('bijak:anchor')->hourly()->withoutOverlapping();
Schedule::command('bijak:backup')->dailyAt('23:30')->withoutOverlapping();
Schedule::command('bijak:sync')->everyFiveMinutes()->withoutOverlapping();

// A public demo install starts clean every night (Nepal time).
if (config('app.demo')) {
    Schedule::command('bijak:demo --reset')->dailyAt('00:00')->withoutOverlapping();
}
