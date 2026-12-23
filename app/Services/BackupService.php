<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Backs up and restores the whole database, activity log included, as one compressed file.
 * It needs no database tools on the machine, so it works the same on any install.
 */
class BackupService
{
    public const FORMAT = 'bijak-backup-1';

    /** Tables in an order that satisfies their foreign keys. */
    private const TABLES = ['businesses', 'users', 'parties', 'items', 'document_sequences', 'documents', 'document_lines', 'purchases', 'payments', 'tds_certificates', 'challans', 'challan_lines', 'stock_movements', 'audit_logs', 'anchors'];

    public function directory(): string
    {
        return storage_path('app/backups');
    }

    /** @return string the name of the new backup file */
    public function create(): string
    {
        File::ensureDirectoryExists($this->directory());
        $name = 'bijak-'.now()->format('Ymd-His').'-'.substr(bin2hex(random_bytes(4)), 0, 6).'.json.gz';
        $temporary = $this->directory().'/'.$name.'.part';

        $file = gzopen($temporary, 'wb6');
        // One snapshot for every table, so the backup is consistent even while bills are being issued.
        DB::transaction(function () use ($file): void {
            if (DB::transactionLevel() === 1) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            }
            gzwrite($file, json_encode(['format' => self::FORMAT, 'created_at' => now()->toIso8601String(), 'tables' => self::TABLES])."\n");
            foreach (self::TABLES as $table) {
                foreach (DB::table($table)->orderBy('id')->cursor() as $row) {
                    gzwrite($file, json_encode(['t' => $table, 'r' => (array) $row], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");
                }
            }
        });
        gzclose($file);
        File::move($temporary, $this->directory().'/'.$name);

        return $name;
    }

    /** @return list<array{name: string, size: int, created_at: int}> newest first */
    public function all(): array
    {
        if (! File::isDirectory($this->directory())) {
            return [];
        }

        return collect(File::files($this->directory()))
            ->filter(fn (\SplFileInfo $file): bool => str_ends_with($file->getFilename(), '.json.gz'))
            ->map(fn (\SplFileInfo $file): array => ['name' => $file->getFilename(), 'size' => $file->getSize(), 'created_at' => $file->getMTime()])
            ->sortByDesc('name')->values()->all();
    }

    /** The full path of a backup, or null when the name is not one of ours. */
    public function path(string $name): ?string
    {
        if (! preg_match('/^bijak-\d{8}-\d{6}-[0-9a-f]{6}\.json\.gz$/', $name)) {
            return null;
        }
        $path = $this->directory().'/'.$name;

        return File::isFile($path) ? $path : null;
    }

    /** Keep the newest backups and delete the rest. */
    public function prune(int $keep): void
    {
        foreach (array_slice($this->all(), $keep) as $old) {
            File::delete($this->directory().'/'.$old['name']);
        }
    }

    /**
     * Load a backup into an empty, freshly migrated database.
     *
     * @return array<string, int> rows restored per table
     */
    public function restore(string $path): array
    {
        if (DB::table('businesses')->exists() || DB::table('users')->exists()) {
            throw new RuntimeException('This database already has data. A backup can only be restored into an empty one.');
        }
        $file = @gzopen($path, 'rb');
        if ($file === false) {
            throw new RuntimeException('The backup file could not be opened.');
        }
        $header = json_decode((string) gzgets($file), true);
        if (($header['format'] ?? null) !== self::FORMAT) {
            gzclose($file);
            throw new RuntimeException('This is not a Bijak backup file.');
        }

        $counts = array_fill_keys(self::TABLES, 0);
        DB::transaction(function () use ($file, &$counts): void {
            while (($line = gzgets($file)) !== false) {
                $entry = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
                if (! array_key_exists($entry['t'], $counts)) {
                    throw new RuntimeException("Unknown table '{$entry['t']}' in the backup.");
                }
                DB::table($entry['t'])->insert($entry['r']);
                $counts[$entry['t']]++;
            }
            foreach (self::TABLES as $table) {
                DB::statement("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE((SELECT MAX(id) FROM {$table}), 1), (SELECT COUNT(*) > 0 FROM {$table}))");
            }
        });
        gzclose($file);

        return $counts;
    }
}
