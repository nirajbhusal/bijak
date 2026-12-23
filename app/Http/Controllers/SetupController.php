<?php

namespace App\Http\Controllers;

use App\Enums\BusinessCategory;
use App\Http\Requests\SetupRequest;
use App\Models\Business;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\FiscalYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SetupController extends Controller
{
    public function show(): View
    {
        return view('setup', [
            'categories' => BusinessCategory::cases(),
            'fiscalYear' => FiscalYear::for(now()),
            'todayBs' => FiscalYear::toBs(now()),
        ]);
    }

    public function store(SetupRequest $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data, $audit): ?User {
            // Two people submitting the wizard at once must not create two businesses.
            DB::select('SELECT pg_advisory_xact_lock(?)', [crc32('bijak_setup')]);
            if (Business::query()->exists()) {
                return null;
            }

            $business = Business::create([
                'name' => $data['business_name'],
                'pan' => $data['pan'],
                'vat_registered' => $data['vat_registered'],
                'address' => $data['address'],
                'category' => $data['category'],
            ]);
            $user = new User(['name' => $data['owner_name'], 'email' => $data['email'], 'password' => $data['password']]);
            $user->business_id = $business->id;
            $user->save();

            $audit->record('business.created', $business, ['pan' => $business->pan, 'category' => $data['category']], $business->id, $user->id);

            return $user;
        });

        if ($user) {
            Auth::login($user);
            $request->session()->regenerate();
        }

        return redirect()->route('dashboard');
    }
}
