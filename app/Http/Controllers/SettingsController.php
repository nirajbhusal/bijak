<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('settings', ['business' => $request->user()->business, 'layouts' => Business::PRINT_LAYOUTS]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'print_layout' => ['required', Rule::in(array_keys(Business::PRINT_LAYOUTS))],
        ]);
        $business = $request->user()->business;
        $business->update($data);
        $audit->record('business.settings_changed', $business, $data, $business->id, $request->user()->id);

        return redirect()->route('settings.edit')->with('status', __('Settings saved.'));
    }
}
