<?php

namespace App\Models;

use App\Enums\DocumentType;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An issued invoice, credit note or debit note. Immutable once created (see DB triggers). */
class Document extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'type' => DocumentType::class,
        'issued_on' => 'date',
        'issued_at' => 'datetime',
        'synced_at' => 'datetime',
        'printed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'synced_realtime' => 'boolean',
        'abbreviated' => 'boolean',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(DocumentLine::class);
    }

    public function reference(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reference_document_id');
    }

    /** Exempt plus zero-rated sales, as a decimal string. */
    public function nonTaxableAmount(): string
    {
        return Money::format(Money::toPaisa($this->exempt_amount) + Money::toPaisa($this->zero_rated_amount));
    }

    /** Credit notes issued against this invoice. */
    public function creditNotes(): HasMany
    {
        return $this->hasMany(self::class, 'reference_document_id')->where('type', DocumentType::CreditNote);
    }

    /** The user who issued the document. */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /** The user who last printed the document. */
    public function printer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by');
    }

    /** The user who cancelled the bill. */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
