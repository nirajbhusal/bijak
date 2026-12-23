<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A certificate given to a payee for tax withheld from a payment. Never edited; a mistake is voided (see DB triggers). */
class TdsCertificate extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['paid_on' => 'date', 'created_at' => 'datetime', 'voided_at' => 'datetime'];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function typeLabel(): string
    {
        return config("bijak.tds_payment_types.{$this->payment_type}.label", $this->payment_type);
    }
}
