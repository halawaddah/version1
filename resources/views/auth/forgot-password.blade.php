<x-guest-layout>
    <div class="mb-8">
        <p class="text-sm font-semibold text-indigo-600">
            Password recovery
        </p>

        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
            Forgot your password?
        </h1>

        <p class="mt-2 text-sm leading-6 text-slate-500">
            Enter the email address associated with your account.
            We will send you a secure link to reset your password.
        </p>
    </div>

    <x-auth-session-status
        class="mb-6"
        :status="session('status')"
    />

    <form
        method="POST"
        action="{{ route('password.email') }}"
        class="space-y-5"
    >
        @csrf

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
                :value="old('email')"
                required
                autofocus
                autocomplete="email"
                placeholder="you@example.com"
            />

            <x-input-error
                :messages="$errors->get('email')"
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
                        d="M21.75 6.75v10.5A2.25 2.25 0 0 1 19.5 19.5h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0-8.69 5.517a2.25 2.25 0 0 1-2.12 0L2.25 6.75"
                    />
                </svg>

                {{ __('Send reset link') }}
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