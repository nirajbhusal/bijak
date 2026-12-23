<?php

namespace App\Services\Cbms;

use App\Models\Document;
use App\Services\AuditLogger;

/** Billing never waits for the internet: documents are issued locally and pushed here, with retries. */
class CbmsSyncer
{
    public function __construct(private CbmsGateway $gateway, private AuditLogger $audit) {}

    public function sync(Document $document): bool
    {
        if ($document->sync_status === 'synced') {
            return true;
        }
        if ($this->gateway instanceof NullCbmsGateway) {
            return false;
        }
        $realtime = $document->sync_attempts === 0 && $document->issued_at->diffInMinutes(now()) < 5;
        $document->sync_attempts++;

        try {
            $this->gateway->submit($document, $realtime);
            $document->fill(['sync_status' => 'synced', 'synced_realtime' => $realtime, 'synced_at' => now(), 'sync_error' => null]);
        } catch (CbmsException $e) {
            $document->fill(['sync_status' => 'failed', 'sync_error' => $e->getMessage()]);
        }
        $document->save();
        $this->audit->record("cbms.{$document->sync_status}", $document, ['attempt' => $document->sync_attempts], $document->business_id);

        return $document->sync_status === 'synced';
    }

    /** Retry everything not yet delivered, oldest first so CBMS sees numbers in order. */
    public function syncPending(int $limit = 200): int
    {
        $done = 0;
        Document::query()->whereIn('sync_status', ['pending', 'failed'])->orderBy('id')->limit($limit)->get()
            ->each(function (Document $d) use (&$done) {
                $done += (int) $this->sync($d);
            });

        return $done;
    }
}
