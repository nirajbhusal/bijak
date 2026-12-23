<x-layouts.app :title="__('Log in').' — Bijak'">
    <div class="mx-auto max-w-sm rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="text-xl font-semibold">{{ __('Log in') }}</h1>
        @if (config('app.demo'))
            <p class="mt-3 rounded-md bg-amber-50 px-3 py-2 text-sm">
                This is a demo. Log in with <strong>{{ \App\Console\Commands\SeedDemo::EMAIL }}</strong> and password <strong>{{ \App\Console\Commands\SeedDemo::PASSWORD }}</strong>. Data here is not real and may be reset.
            </p>
        @endif
        <form method="POST" action="{{ route('login') }}" class="mt-4 space-y-4">
            @csrf
            <x-field name="email" :label="__('Email')" type="email" required autofocus />
            <x-field name="password" :label="__('Password')" type="password" required autocomplete="current-password" />
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="accent-teal-700"> {{ __('Keep me logged in') }}</label>
            <button class="w-full rounded-md bg-teal-700 px-4 py-2.5 font-semibold text-white hover:bg-teal-800">{{ __('Log in') }}</button>
        </form>
    </div>
</x-layouts.app>
