<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Money received from a customer or paid to a supplier. Never edited; a mistake is voided (see DB triggers). */
class Payment extends Model
{
    public const RECEIVED = 'received';

    public const MADE = 'made';

    public const MODES = ['cash' => 'Cash', 'bank' => 'Bank transfer', 'cheque' => 'Cheque', 'wallet' => 'Digital wallet', 'card' => 'Card'];

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['paid_on' => 'date', 'created_at' => 'datetime', 'voided_at' => 'datetime'];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isReceived(): bool
    {
        return $this->direction === self::RECEIVED;
    }
}
