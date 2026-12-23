<?php

namespace App\Http\Controllers;

use App\Models\Challan;
use App\Services\ChallanIssuer;
use App\Support\FiscalYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class ChallanController extends Controller
{
    public function index(Request $request): View
    {
        return view('challans.index', [
            'challans' => Challan::query()->where('business_id', $request->user()->business_id)->withCount('lines')->latest('id')->simplePaginate(50),
        ]);
    }

    public function create(): View
    {
        return view('challans.create', ['todayBs' => FiscalYear::toBs(now())]);
    }

    public function store(Request $request, ChallanIssuer $issuer): RedirectResponse
    {
        $data = $request->validate([
            'party_name' => ['required', 'string', 'max:255'],
            'party_pan' => ['nullable', 'digits:9'],
            'destination' => ['required', 'string', 'max:255'],
            'vehicle_number' => ['nullable', 'string', 'max:40'],
            'carrier' => ['nullable', 'string', 'max:255'],
            'dispatched_on_bs' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'max:50'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.quantity' => ['nullable', 'regex:/^\d{1,8}(\.\d{1,3})?$/'],
            'lines.*.unit' => ['nullable', 'string', 'max:20'],
        ], ['party_pan.digits' => 'PAN must be exactly 9 digits.', 'lines.*.quantity.regex' => 'Quantity must be a number with at most 3 decimals.']);

        $data['lines'] = collect($data['lines'])
            ->filter(fn (array $line): bool => filled($line['description'] ?? null) && filled($line['quantity'] ?? null))
            ->values()->all();

        try {
            $challan = $issuer->issue($request->user()->business, $data, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['lines' => $e->getMessage()]);
        }

        return redirect()->route('challans.show', $challan)->with('status', __('Challan issued.'));
    }

    public function show(Request $request, Challan $challan): View
    {
        abort_unless($challan->business_id === $request->user()->business_id, 404);

        return view('challans.show', ['challan' => $challan->load('business', 'lines')]);
    }

    public function void(Request $request, Challan $challan, ChallanIssuer $issuer): RedirectResponse
    {
        abort_unless($challan->business_id === $request->user()->business_id, 404);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:200']])['reason'];

        try {
            $issuer->void($challan, $reason, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return redirect()->route('challans.show', $challan)->with('status', __('Challan voided.'));
    }
}
