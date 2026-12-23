<?php

namespace App\Http\Controllers;

use App\Enums\BusinessCategory;
use App\Enums\DocumentType;
use App\Models\Document;
use App\Support\FiscalYear;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $business = $request->user()->business;
        $today = Document::query()
            ->where('business_id', $business->id)
            ->where('type', DocumentType::Invoice)
            ->whereDate('issued_on', now()->toDateString());

        return view('dashboard', [
            'business' => $business,
            'fiscalYear' => FiscalYear::for(now()),
            'todayBs' => FiscalYear::toBs(now()),
            'invoicesToday' => (clone $today)->count(),
            'salesToday' => (string) ((clone $today)->sum('total_amount') ?: '0.00'),
            'pendingSync' => Document::query()->where('business_id', $business->id)->where('sync_status', '!=', 'synced')->count(),
            'recentBills' => (clone $today)->latest('id')->limit(5)->get(),
            'features' => array_map(BusinessCategory::featureLabel(...), $business->category->features()),
        ]);
    }
}
