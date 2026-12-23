<?php

namespace App\Console\Commands;

use App\Services\AuditLogger;
use App\Services\BackupService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('bijak:restore {file : Path to a Bijak backup file (.json.gz)}')]
#[Description('Restore a backup into an empty, freshly migrated database')]
class RestoreBackup extends Command
{
    public function handle(BackupService $backups, AuditLogger $audit): int
    {
        try {
            $counts = $backups->restore($this->argument('file'));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        foreach ($counts as $table => $count) {
            $this->line("{$table}: {$count}");
        }
        $broken = $audit->firstBrokenRow();
        if ($broken !== null) {
            $this->error("Restored, but the activity log does not verify from row {$broken}. The backup file may have been altered.");

            return self::FAILURE;
        }
        $this->info('Backup restored and the activity log verified.');

        return self::SUCCESS;
    }
}
