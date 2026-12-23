<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One change to an item's stock. Append-only (see DB triggers). */
class StockMovement extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime'];
}
