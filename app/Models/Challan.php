<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A delivery challan: goods sent out, listed without prices. Never edited; a mistake is voided (see DB triggers). */
class Challan extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['dispatched_on' => 'date', 'created_at' => 'datetime', 'voided_at' => 'datetime'];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ChallanLine::class)->orderBy('position');
    }
}
