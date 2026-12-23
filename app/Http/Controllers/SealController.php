<?php

namespace App\Http\Controllers;

use App\Models\Anchor;
use App\Services\Anchorer;
use App\Services\Solana\SolanaClient;
use Illuminate\View\View;

/** The list of seals written to the Solana blockchain, and whether today's records still match them. */
class SealController extends Controller
{
    public function __invoke(Anchorer $anchorer, SolanaClient $solana): View
    {
        return view('reports.seals', [
            'seals' => Anchor::query()->orderByDesc('id')->simplePaginate(50),
            'problems' => $anchorer->verify(),
            'configured' => $solana->configured(),
            'cluster' => $solana->cluster(),
            'address' => $solana->configured() ? $solana->address() : null,
        ]);
    }
}
