<?php

namespace App\Services\Cbms;

use RuntimeException;
use Throwable;

class CbmsException extends RuntimeException
{
    /**
     * @param  bool  $outcomeUnknown  true when CBMS may have saved the document even though no clear answer came back
     */
    public function __construct(string $message, public readonly bool $outcomeUnknown = false, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
