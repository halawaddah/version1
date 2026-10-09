<x-guest-layout>
    <div class="mb-8">
        <p class="text-sm font-semibold text-indigo-600">
            Security verification
        </p>

        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
            Confirm your password
        </h1>

        <p class="mt-2 text-sm leading-6 text-slate-500">
            This is a secure area of the application.
            Please confirm your password before continuing.
        </p>
    </div>

    <div class="mb-6 flex items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 px-4 py-3">
        <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600">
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
        </div>

        <p class="text-sm leading-6 text-indigo-900">
            Password confirmation helps protect sensitive account actions.
        </p>
    </div>

    <form
        method="POST"
        action="{{ route('password.confirm') }}"
        class="space-y-5"
    >
        @csrf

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
                autofocus
                autocomplete="current-password"
            />

            <x-input-error
                :messages="$errors->get('password')"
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
                        d="m9 12.75 2.25 2.25L15 9.75M21 12c0 4.97-4.03 9-9 9s-9-4.03-9-9 4.03-9 9-9 9 4.03 9 9Z"
                    />
                </svg>

                {{ __('Confirm password') }}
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
                    d="M12 3 4.5 6v5.25c0 4.63 3.13 8.93 7.5 10.25 4.37-1.32 7.5-5.62 7.5-10.25V6L12 3Z"
                />
            </svg>

            <span>
                Your password is securely verified before continuing
            </span>
        </div>
    </div>
</x-guest-layout>