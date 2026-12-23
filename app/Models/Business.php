<?php

namespace App\Models;

use App\Enums\BusinessCategory;
use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    protected $guarded = [];

    protected $attributes = ['vat_registered' => true, 'category' => 'retail'];

    protected $casts = ['category' => BusinessCategory::class, 'vat_registered' => 'boolean'];
}
