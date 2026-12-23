@php($input = 'mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-base')
<x-layouts.app :title="__('Users').' — Bijak'">
    <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline">{{ __('← Dashboard') }}</a>
    <h1 class="mt-2 text-2xl font-semibold">{{ __('Users') }} <span class="text-base font-normal text-slate-500">· प्रयोगकर्ता</span></h1>
    <p class="mt-1 max-w-2xl text-sm text-slate-600">{{ __('Give each person their own login, so the records show who did what. A cashier can issue bills, returns, receipts, purchases and challans. Only an owner can cancel bills, void records, make backups, see the activity log, and change users or settings.') }}</p>
    @if (session('status'))
        <p role="status" class="mt-4 rounded-md bg-teal-50 px-4 py-3 text-sm text-teal-800">{{ session('status') }}</p>
    @endif
    @error('users')
        <p role="alert" class="mt-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</p>
    @enderror

    <div class="mt-6 flex flex-col gap-3">
        @foreach ($users as $user)
            <form method="POST" action="{{ route('users.update', $user) }}" class="grid items-end gap-3 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-[1.4fr_1fr_1fr_1.2fr_auto]">
                @csrf @method('PUT')
                <div><p class="font-medium">{{ $user->name }} @if ($user->is(auth()->user()))<span class="font-normal text-slate-500">{{ __('(you)') }}</span>@endif</p><p class="text-sm text-slate-600">{{ $user->email }}</p></div>
                <div>
                    <label for="role-{{ $user->id }}" class="block text-sm text-slate-700">{{ __('Role') }}</label>
                    <select id="role-{{ $user->id }}" name="role" class="{{ $input }}">
                        @foreach (\App\Models\User::ROLES as $value => $label)<option value="{{ $value }}" @selected($user->role === $value)>{{ __($label) }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="active-{{ $user->id }}" class="block text-sm text-slate-700">{{ __('Login') }}</label>
                    <select id="active-{{ $user->id }}" name="active" class="{{ $input }}">
                        <option value="1" @selected($user->active)>{{ __('Allowed') }}</option><option value="0" @selected(! $user->active)>{{ __('Switched off') }}</option>
                    </select>
                </div>
                <div>
                    <label for="password-{{ $user->id }}" class="block text-sm text-slate-700">{{ __('New password (optional)') }}</label>
                    <input id="password-{{ $user->id }}" name="password" type="password" autocomplete="new-password" class="{{ $input }}">
                </div>
                <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-base font-medium hover:bg-slate-100">{{ __('Save') }}<span class="sr-only"> {{ $user->name }}</span></button>
            </form>
        @endforeach
        @error('password')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
    </div>

    <form method="POST" action="{{ route('users.store') }}" class="mt-8 grid max-w-2xl gap-4 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-2">
        @csrf
        <h2 class="font-semibold sm:col-span-2">{{ __('Add a person') }}</h2>
        <x-field name="name" :label="__('Name')" required autocomplete="off" />
        <x-field name="email" :label="__('Email (used to log in)')" type="email" required autocomplete="off" />
        <div>
            <label for="new-password" class="block text-sm font-medium text-slate-700">{{ __('Password') }}</label>
            <input id="new-password" name="password" type="password" required minlength="8" autocomplete="new-password" class="{{ $input }}">
            <p class="mt-1 text-xs text-slate-500">{{ __('At least 8 characters.') }}</p>
        </div>
        <div>
            <label for="new-role" class="block text-sm font-medium text-slate-700">{{ __('Role') }}</label>
            <select id="new-role" name="role" class="{{ $input }}">
                @foreach (array_reverse(\App\Models\User::ROLES, true) as $value => $label)<option value="{{ $value }}">{{ __($label) }}</option>@endforeach
            </select>
        </div>
        <div class="sm:col-span-2"><button class="rounded-md bg-teal-700 px-5 py-2.5 text-base font-semibold text-white hover:bg-teal-800">{{ __('Add person') }}</button></div>
    </form>
</x-layouts.app>
