<?php

namespace App\Http\Controllers;

use App\Models\Party;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Saved customers that the New bill screen fills the name, PAN and address from. */
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $customers = Party::query()->where('business_id', $request->user()->business_id)->where('is_customer', true);

        return view('customers.index', [
            'customers' => (clone $customers)->orderBy('name')->get(),
            'editing' => (clone $customers)->find($request->query('edit')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Party::create($this->validated($request) + ['business_id' => $request->user()->business_id, 'is_customer' => true]);

        return redirect()->route('customers.index')->with('status', __('Customer saved.'));
    }

    public function update(Request $request, Party $customer): RedirectResponse
    {
        abort_unless($customer->business_id === $request->user()->business_id, 404);
        $customer->update($this->validated($request, $customer));

        return redirect()->route('customers.index')->with('status', __('Customer updated.'));
    }

    public function destroy(Request $request, Party $customer): RedirectResponse
    {
        abort_unless($customer->business_id === $request->user()->business_id, 404);
        // Old bills keep the name printed on them; only the saved shortcut goes away.
        $customer->update(['is_customer' => false]);

        return redirect()->route('customers.index')->with('status', __('Customer removed. Bills already issued are not affected.'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Party $customer = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('parties', 'name')->where('business_id', $request->user()->business_id)->where('is_customer', true)->ignore($customer?->id)],
            'pan' => ['nullable', 'digits:9'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ], ['name.unique' => 'A customer with this name is already saved.', 'pan.digits' => 'PAN must be exactly 9 digits.']);
    }
}
