<?php

namespace App\Models;

use App\Enums\BusinessCategory;
use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    public const PRINT_LAYOUTS = ['a4' => 'A4 or A5 sheet (office printer)', '80mm' => '80 mm roll (thermal receipt printer)'];

    protected $guarded = [];

    protected $attributes = ['vat_registered' => true, 'category' => 'retail'];

    protected $casts = ['category' => BusinessCategory::class, 'vat_registered' => 'boolean'];
}
