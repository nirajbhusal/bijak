<?php

namespace App\Http\Controllers;

use App\Enums\TaxCategory;
use App\Models\Item;
use App\Models\StockMovement;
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
            'items' => Item::query()->where('business_id', $business->id)->where('active', true)->withSum('stockMovements as on_hand', 'quantity')->orderBy('name')->get(),
            'editing' => Item::query()->where('business_id', $business->id)->where('active', true)->find($request->query('edit')),
            'vatRegistered' => $business->vat_registered,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Item::create($this->validated($request) + ['business_id' => $request->user()->business_id]);

        return redirect()->route('items.index')->with('status', __('Item saved.'));
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        abort_unless($item->business_id === $request->user()->business_id, 404);
        $item->update($this->validated($request, $item));

        return redirect()->route('items.index')->with('status', __('Item updated.'));
    }

    public function destroy(Request $request, Item $item): RedirectResponse
    {
        abort_unless($item->business_id === $request->user()->business_id, 404);
        // Bills already issued point at the item, so it is hidden rather than deleted.
        $item->update(['active' => false]);

        return redirect()->route('items.index')->with('status', __('Item removed. Bills already issued are not affected.'));
    }

    /** Stock received, or a correction after counting: a positive or negative quantity with a note. */
    public function stock(Request $request, Item $item): RedirectResponse
    {
        abort_unless($item->business_id === $request->user()->business_id && $item->active, 404);
        $data = $request->validateWithBag('stock', [
            'quantity' => ['required', 'regex:/^-?\d{1,8}(\.\d{1,3})?$/', 'not_regex:/^-?0+(\.0+)?$/'],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['quantity.*' => 'Enter how many came in, or a minus number to take stock out.']);

        StockMovement::create([
            'business_id' => $item->business_id, 'item_id' => $item->id, 'quantity' => $data['quantity'], 'note' => $data['note'] ?? null,
            'kind' => str_starts_with($data['quantity'], '-') ? 'adjustment' : 'received', 'created_by' => $request->user()->id, 'created_at' => now(),
        ]);

        return redirect()->route('items.index')->with('status', __('Stock of :name updated.', ['name' => $item->name]));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Item $item = null): array
    {
        $unique = fn (string $column) => Rule::unique('items', $column)->where('business_id', $request->user()->business_id)->where('active', true)->ignore($item?->id);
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
