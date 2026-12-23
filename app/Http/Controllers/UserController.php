<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** The owner adds cashiers, changes their role, resets passwords and switches logins off. */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        return view('users.index', ['users' => User::query()->where('business_id', $request->user()->business_id)->orderBy('id')->get()]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ], ['email.unique' => 'Someone already logs in with this email.']);

        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->forceFill(['business_id' => $request->user()->business_id, 'role' => $data['role']])->save();
        $audit->record('user.added', $user, ['email' => $user->email, 'role' => $user->role], $user->business_id, $request->user()->id);

        return redirect()->route('users.index')->with('status', __(':name can now log in.', ['name' => $user->name]));
    }

    public function update(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        abort_unless($user->business_id === $request->user()->business_id, 404);
        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'active' => ['required', 'boolean'],
            'password' => ['nullable', Password::min(8)],
        ]);

        $stillAnOwner = $data['role'] === User::OWNER && $data['active'];
        $otherOwners = User::query()->where('business_id', $user->business_id)->where('role', User::OWNER)->where('active', true)->whereKeyNot($user->id)->exists();
        if (! $stillAnOwner && ! $otherOwners) {
            return back()->withErrors(['users' => 'At least one owner must be able to log in.']);
        }

        $user->forceFill(['role' => $data['role'], 'active' => $data['active']] + (filled($data['password'] ?? null) ? ['password' => $data['password']] : []))->save();
        $audit->record('user.changed', $user, ['role' => $user->role, 'active' => $user->active, 'password_reset' => filled($data['password'] ?? null)], $user->business_id, $request->user()->id);

        return redirect()->route('users.index')->with('status', __(':name updated.', ['name' => $user->name]));
    }
}
