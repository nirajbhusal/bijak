<?php

namespace App\Services\Cbms;

use App\Models\Document;

/** Used until CBMS credentials are configured: documents simply stay queued. */
class NullCbmsGateway implements CbmsGateway
{
    public function submit(Document $document, bool $realtime): void
    {
        throw new CbmsException('CBMS is not configured (set CBMS_URL, CBMS_USERNAME, CBMS_PASSWORD).');
    }
}
