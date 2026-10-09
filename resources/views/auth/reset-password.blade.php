<x-guest-layout>
    <div class="mb-8">
        <p class="text-sm font-semibold text-indigo-600">
            Password recovery
        </p>

        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
            Create a new password
        </h1>

        <p class="mt-2 text-sm leading-6 text-slate-500">
            Enter your new password below to regain access to your account.
        </p>
    </div>

    <form
        method="POST"
        action="{{ route('password.store') }}"
        class="space-y-5"
    >
        @csrf

        {{-- Password Reset Token --}}
        <input
            type="hidden"
            name="token"
            value="{{ $request->route('token') }}"
        >

        {{-- Email Address --}}
        <div>
            <x-input-label
                for="email"
                :value="__('Email address')"
            />

            <x-text-input
                id="email"
                class="mt-2 block w-full"
                type="email"
                name="email"
                :value="old('email', $request->email)"
                required
                autofocus
                autocomplete="email"
            />

            <x-input-error
                :messages="$errors->get('email')"
                class="mt-2"
            />
        </div>

        {{-- New Password --}}
        <div>
            <x-input-label
                for="password"
                :value="__('New password')"
            />

            <x-text-input
                id="password"
                class="mt-2 block w-full"
                type="password"
                name="password"
                required
                autocomplete="new-password"
            />

            <x-input-error
                :messages="$errors->get('password')"
                class="mt-2"
            />
        </div>

        {{-- Confirm Password --}}
        <div>
            <x-input-label
                for="password_confirmation"
                :value="__('Confirm new password')"
            />

            <x-text-input
                id="password_confirmation"
                class="mt-2 block w-full"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
            />

            <x-input-error
                :messages="$errors->get('password_confirmation')"
                class="mt-2"
            />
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
                        d="M16.5 10.5V6.75a4.5 4.5 0 0 0-9 0v3.75m-.75 0h10.5A2.25 2.25 0 0 1 19.5 12.75v6A2.25 2.25 0 0 1 17.25 21H6.75a2.25 2.25 0 0 1-2.25-2.25v-6a2.25 2.25 0 0 1 2.25-2.25Z"
                    />
                </svg>

                {{ __('Reset password') }}
            </x-primary-button>
        </div>
    </form>

    <div class="mt-8 border-t border-slate-200 pt-5">
        <div class="flex justify-center">
            <a
                href="{{ route('login') }}"
                class="inline-flex items-center gap-2 rounded-md text-sm font-medium text-slate-600 transition duration-200 hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
            >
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
                        d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"
                    />
                </svg>

                {{ __('Back to sign in') }}
            </a>
        </div>
    </div>
</x-guest-layout>