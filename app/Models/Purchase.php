<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A supplier's bill entered into the purchase book. Never edited; a mistake is voided (see DB triggers). */
class Purchase extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['bill_date' => 'date', 'created_at' => 'datetime', 'voided_at' => 'datetime'];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
