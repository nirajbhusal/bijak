<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A seal over a run of bills and the activity log, written to Solana in one transaction. */
class Anchor extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime'];

    /** The text written into the transaction's memo. */
    public function memo(): string
    {
        return 'bijak:1:'.($this->merkle_root ?? '-').':'.$this->audit_hash;
    }

    /** Where anyone can look the transaction up. */
    public function explorerUrl(): string
    {
        return "https://explorer.solana.com/tx/{$this->signature}".($this->cluster === 'mainnet-beta' ? '' : "?cluster={$this->cluster}");
    }
}
