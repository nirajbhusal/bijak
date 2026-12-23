<?php

namespace App\Services\Cbms;

use App\Models\Document;

/** Port to the IRD Central Billing Monitoring System. Swap the implementation when the new procedure's API is published. */
interface CbmsGateway
{
    /** @throws CbmsException when the document was not accepted */
    public function submit(Document $document, bool $realtime): void;
}
