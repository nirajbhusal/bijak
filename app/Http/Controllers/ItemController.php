<?php

namespace App\Http\Controllers;

use App\Enums\TaxCategory;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The saved price list that the New bill screen fills rows from. */
class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $business = $request->user()->business;

        return view('items.index', [
            'items' => Item::query()->where('business_id', $business->id)->orderBy('name')->get(),
            'editing' => Item::query()->where('business_id', $business->id)->find($request->query('edit')),
            'vatRegistered' => $business->vat_registered,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Item::create($this->validated($request) + ['business_id' => $request->user()->business_id]);

        return redirect()->route('items.index')->with('status', 'Item saved.');
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        abort_unless($item->business_id === $request->user()->business_id, 404);
        $item->update($this->validated($request, $item));

        return redirect()->route('items.index')->with('status', 'Item updated.');
    }

    public function destroy(Request $request, Item $item): RedirectResponse
    {
        abort_unless($item->business_id === $request->user()->business_id, 404);
        $item->delete();

        return redirect()->route('items.index')->with('status', 'Item removed. Bills already issued are not affected.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Item $item = null): array
    {
        $unique = fn (string $column) => Rule::unique('items', $column)->where('business_id', $request->user()->business_id)->ignore($item?->id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', $unique('name')],
            'code' => ['nullable', 'string', 'max:60', $unique('code')],
            'unit' => ['nullable', 'string', 'max:20'],
            'price' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'tax_category' => ['required', Rule::enum(TaxCategory::class)],
        ], [
            'name.unique' => 'An item with this name is already saved.',
            'code.unique' => 'Another item already uses this code or barcode.',
            'price.regex' => 'Enter a price with at most 2 decimals.',
        ]);
        $data['unit'] = $data['unit'] ?? 'pcs' ?: 'pcs';

        return $data;
    }
}
