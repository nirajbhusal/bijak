<?php

namespace App\Http\Controllers;

use App\Enums\BusinessCategory;
use App\Enums\DocumentType;
use App\Models\Document;
use App\Support\FiscalYear;
use App\Support\Money;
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

        $notesToday = fn (DocumentType $type): int => Money::toPaisa((string) (Document::query()
            ->where('business_id', $business->id)
            ->where('type', $type)
            ->whereDate('issued_on', now()->toDateString())
            ->sum('total_amount') ?: '0'));

        return view('dashboard', [
            'business' => $business,
            'fiscalYear' => FiscalYear::for(now()),
            'todayBs' => FiscalYear::toBs(now()),
            'invoicesToday' => (clone $today)->count(),
            'salesToday' => Money::format(
                Money::toPaisa((string) ((clone $today)->sum('total_amount') ?: '0'))
                + $notesToday(DocumentType::DebitNote) - $notesToday(DocumentType::CreditNote)
            ),
            'pendingSync' => Document::query()->where('business_id', $business->id)->whereNotIn('sync_status', ['synced', 'unsupported'])->count(),
            'recentBills' => (clone $today)->latest('id')->limit(5)->get(),
            'features' => array_map(BusinessCategory::featureLabel(...), $business->category->features()),
        ]);
    }
}
