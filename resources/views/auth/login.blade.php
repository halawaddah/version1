<x-guest-layout>
    <div class="mb-8">
        <p class="text-sm font-semibold text-indigo-600">
            Welcome back
        </p>

        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
            Sign in to your account
        </h1>

        <p class="mt-2 text-sm leading-6 text-slate-500">
            Access your User Story risk assessment workspace.
        </p>
    </div>

    <x-auth-session-status
        class="mb-6"
        :status="session('status')"
    />

    <form
        method="POST"
        action="{{ route('login') }}"
        class="space-y-5"
    >
        @csrf

        {{-- Username --}}
        <div>
            <x-input-label
                for="username"
                :value="__('Username')"
            />

            <x-text-input
                id="username"
                class="mt-2 block w-full"
                type="text"
                name="username"
                :value="old('username')"
                required
                autofocus
                autocomplete="username"
            />

            <x-input-error
                :messages="$errors->get('username')"
                class="mt-2"
            />
        </div>

        {{-- Password --}}
        <div>
            <x-input-label
                for="password"
                :value="__('Password')"
            />

            <x-text-input
                id="password"
                class="mt-2 block w-full"
                type="password"
                name="password"
                required
                autocomplete="current-password"
            />

            <x-input-error
                :messages="$errors->get('password')"
                class="mt-2"
            />

            @if (Route::has('password.request'))
                <div class="mt-2 flex justify-end">
                    <a
                        href="{{ route('password.request') }}"
                        class="rounded-md text-sm font-medium text-indigo-600 transition duration-200 hover:text-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        {{ __('Forgot your password?') }}
                    </a>
                </div>
            @endif
        </div>

        {{-- Remember Me --}}
        <div class="flex items-center">
            <label
                for="remember_me"
                class="inline-flex cursor-pointer items-center gap-2.5"
            >
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 shadow-sm transition focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                >

                <span class="text-sm text-slate-600">
                    {{ __('Remember me') }}
                </span>
            </label>
        </div>

        {{-- Submit --}}
        <div class="pt-1">
            <x-primary-button class="w-full">
                <svg
                    class="h-4 w-4"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6A2.25 2.25 0 0 0 5.25 5.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M18 15l3-3m0 0-3-3m3 3H9"
                    />
                </svg>

                {{ __('Sign in') }}
            </x-primary-button>
        </div>
    </form>

    <div class="mt-8 border-t border-slate-200 pt-5">
        <div class="flex items-center justify-center gap-2 text-xs text-slate-400">
            <svg
                class="h-4 w-4"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                aria-hidden="true"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M16.5 10.5V6.75a4.5 4.5 0 0 0-9 0v3.75m-.75 0h10.5A2.25 2.25 0 0 1 19.5 12.75v6A2.25 2.25 0 0 1 17.25 21H6.75a2.25 2.25 0 0 1-2.25-2.25v-6a2.25 2.25 0 0 1 2.25-2.25Z"
                />
            </svg>

            <span>
                Secure access to AI Risk Intelligence
            </span>
        </div>
    </div>
</x-guest-layout>