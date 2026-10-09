<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>AI Risk Intelligence</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link
        href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap"
        rel="stylesheet"
    >

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full bg-slate-50 font-sans text-slate-900 antialiased">
    <main class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10 sm:px-6 lg:px-8">

        {{-- Decorative background --}}
        <div
            class="pointer-events-none absolute inset-0 overflow-hidden"
            aria-hidden="true"
        >
            <div class="absolute -left-32 -top-32 h-96 w-96 rounded-full bg-indigo-200/40 blur-3xl"></div>
            <div class="absolute -bottom-32 -right-32 h-96 w-96 rounded-full bg-violet-200/40 blur-3xl"></div>
        </div>

        <div class="relative w-full max-w-5xl overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-2xl shadow-slate-900/10">

            <div class="grid min-h-[620px] lg:grid-cols-[0.9fr_1.1fr]">

                {{-- Brand panel --}}
                <section
                    class="relative hidden overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 p-10 text-white lg:flex lg:flex-col lg:justify-between"
                    aria-label="AI Risk Intelligence"
                >
                    <div
                        class="pointer-events-none absolute inset-0 opacity-30"
                        aria-hidden="true"
                    >
                        <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full bg-indigo-500/30 blur-3xl"></div>
                        <div class="absolute -bottom-20 -left-20 h-64 w-64 rounded-full bg-violet-500/20 blur-3xl"></div>
                    </div>

                    <div class="relative">
                        <div class="flex items-center gap-3">
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white shadow-lg shadow-black/10">
                                <x-application-logo class="h-9 w-9 text-indigo-600" />
                            </div>

                            <div>
                                <p class="text-base font-semibold tracking-tight text-white">
                                    AI Risk Intelligence
                                </p>

                                <p class="mt-0.5 text-xs font-medium text-slate-400">
                                    User Story Risk Assessment
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="relative max-w-sm">
                        <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl border border-white/10 bg-white/5">
                            <svg
                                class="h-6 w-6 text-indigo-300"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M9 12.75 11.25 15 15 9.75M21 12c0 4.97-4.03 9-9 9s-9-4.03-9-9 4.03-9 9-9 9 4.03 9 9Z"
                                />
                            </svg>
                        </div>

                        <h1 class="text-3xl font-semibold leading-tight tracking-tight">
                            Smarter insight into
                            <span class="text-indigo-300">User Story risks.</span>
                        </h1>

                        <p class="mt-4 text-sm leading-7 text-slate-400">
                            Analyze User Stories with AI-assisted risk assessment
                            and structured multi-dimensional analysis.
                        </p>
                    </div>

                    <div class="relative border-t border-white/10 pt-6">
                        <p class="text-xs leading-5 text-slate-500">
                            Secure access to your project risk assessment workspace.
                        </p>
                    </div>
                </section>

                {{-- Authentication area --}}
                <section class="flex items-center justify-center px-6 py-10 sm:px-10 lg:px-14">
                    <div class="w-full max-w-md">

                        {{-- Mobile brand --}}
                        <div class="mb-10 flex items-center gap-3 lg:hidden">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50">
                                <x-application-logo class="h-9 w-9 text-indigo-600" />
                            </div>

                            <div>
                                <p class="font-semibold tracking-tight text-slate-900">
                                    AI Risk Intelligence
                                </p>

                                <p class="text-xs text-slate-500">
                                    User Story Risk Assessment
                                </p>
                            </div>
                        </div>

                        {{ $slot }}
                    </div>
                </section>

            </div>
        </div>
    </main>
</body>
</html>