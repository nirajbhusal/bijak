<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['data' => 'array', 'created_at' => 'datetime'];

    /** The user who did the action, when there was one. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The recorded details as one readable line. */
    public function details(): string
    {
        return collect($this->data)
            ->map(fn (mixed $value, string $key): string => $key.': '.(is_scalar($value) ? $value : json_encode($value)))
            ->implode(', ');
    }
}
