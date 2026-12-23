<?php

namespace App\Services\Cbms;

use App\Enums\DocumentType;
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
        // The CBMS interface has nowhere to send a debit note, so it is never queued.
        if ($document->type === DocumentType::DebitNote) {
            if ($document->sync_status !== 'unsupported') {
                $document->fill(['sync_status' => 'unsupported'])->save();
            }

            return false;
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
            // CBMS does not reject a repeated credit note, so one with an unknown outcome is never resent automatically.
            $uncertain = $e->outcomeUnknown && $document->type === DocumentType::CreditNote;
            $document->fill(['sync_status' => $uncertain ? 'uncertain' : 'failed', 'sync_error' => $e->getMessage()]);
        }
        $document->save();
        $this->audit->record("cbms.{$document->sync_status}", $document, ['attempt' => $document->sync_attempts], $document->business_id);

        return $document->sync_status === 'synced';
    }

    /** Retry everything not yet delivered, oldest first so CBMS sees numbers in order. */
    public function syncPending(int $limit = 200, bool $resendUncertain = false): int
    {
        $done = 0;
        Document::query()->whereIn('sync_status', $resendUncertain ? ['pending', 'failed', 'uncertain'] : ['pending', 'failed'])->orderBy('id')->limit($limit)->get()
            ->each(function (Document $d) use (&$done) {
                $done += (int) $this->sync($d);
            });

        return $done;
    }
}
