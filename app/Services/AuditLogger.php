<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Append-only activity log. Each row's hash covers the previous row's hash, so tampering is detectable. */
class AuditLogger
{
    public function record(string $action, ?Model $subject = null, array $data = [], ?int $businessId = null, ?int $userId = null): AuditLog
    {
        return DB::transaction(function () use ($action, $subject, $data, $businessId, $userId) {
            // Serialise writers so the chain has a single well-defined order.
            DB::select('SELECT pg_advisory_xact_lock(?)', [crc32('bijak_audit_chain')]);

            $prev = AuditLog::query()->orderByDesc('id')->value('hash');
            $row = [
                'business_id' => $businessId,
                'user_id' => $userId,
                'action' => $action,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'data' => $data ?: null,
                'created_at' => now()->utc()->format('Y-m-d H:i:sP'),
            ];
            $row['prev_hash'] = $prev;
            $row['hash'] = self::hash($prev, $row);

            return AuditLog::create($row);
        });
    }

    /** @return int|null id of the first broken row, or null when the chain is intact */
    public function firstBrokenRow(): ?int
    {
        $prev = null;
        foreach (AuditLog::query()->orderBy('id')->cursor() as $log) {
            $row = [
                'business_id' => $log->business_id,
                'user_id' => $log->user_id,
                'action' => $log->action,
                'subject_type' => $log->subject_type,
                'subject_id' => $log->subject_id,
                'data' => $log->data,
                'created_at' => $log->created_at->utc()->format('Y-m-d H:i:sP'),
            ];
            if ($log->prev_hash !== $prev || $log->hash !== self::hash($prev, $row)) {
                return $log->id;
            }
            $prev = $log->hash;
        }

        return null;
    }

    private static function hash(?string $prev, array $row): string
    {
        unset($row['prev_hash'], $row['hash']);
        $row['data'] = self::sortKeys($row['data']);

        return hash('sha256', ($prev ?? '').json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /** jsonb does not preserve key order, so hash a canonical (sorted) form. */
    private static function sortKeys(mixed $value): mixed
    {
        if (is_array($value)) {
            if (! array_is_list($value)) {
                ksort($value);
            }

            return array_map(self::sortKeys(...), $value);
        }

        return $value;
    }
}
