<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function show(): View
    {
        return view('login');
    }

    public function login(Request $request, AuditLogger $audit): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        if (! Auth::attempt($credentials + ['active' => true], $request->boolean('remember'))) {
            $audit->record('login.failed', null, ['email' => $credentials['email'], 'ip' => $request->ip()]);

            return back()->withErrors(['email' => 'These details do not match our records.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        $audit->record('login', null, ['ip' => $request->ip()], $request->user()->business_id, $request->user()->id);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request, AuditLogger $audit): RedirectResponse
    {
        $audit->record('logout', null, [], $request->user()->business_id, $request->user()->id);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
