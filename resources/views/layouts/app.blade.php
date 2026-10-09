<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    class="h-full"
>
<head>
    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    <title>
        {{ config('app.name', 'AI User Story Risk Assessment') }}
    </title>

    <link
        rel="preconnect"
        href="https://fonts.bunny.net"
    >

    <link
        href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap"
        rel="stylesheet"
    >

    @vite([
        'resources/css/app.css',
        'resources/js/app.js',
    ])

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body
    class="h-full bg-slate-50 font-sans text-slate-900 antialiased"
>
    {{-- Accessibility: skip repetitive navigation --}}
    <a
        href="#main-content"
        class="sr-only z-[100] rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-lg focus:not-sr-only focus:fixed focus:left-4 focus:top-4"
    >
        Skip to main content
    </a>

    <div
        x-data="{
            sidebarOpen: window.innerWidth >= 1024,
            showScrollTop: false,

            scrollToTop() {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            }
        }"
        @scroll.window="showScrollTop = window.scrollY > 500"
        class="min-h-screen"
    >
        {{-- Mobile Sidebar Overlay --}}
        <div
            x-cloak
            x-show="sidebarOpen"
            x-transition:enter="transition-opacity duration-200 ease-out"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity duration-150 ease-in"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm lg:hidden"
            aria-hidden="true"
        ></div>

        <div class="flex min-h-screen">
            {{-- Global Sidebar --}}
            <x-sidebar />

            {{-- Application Content --}}
            <div
                class="flex min-w-0 flex-1 flex-col"
            >
                {{-- Global Topbar --}}
                <x-topbar />

                {{-- Sticky Page Header --}}
                @isset($header)
                    <header
    class="sticky top-20 z-30 border-b border-slate-200/80 bg-white/90 shadow-sm shadow-slate-950/[0.02] backdrop-blur-xl"
>
                        <div class="px-4 py-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                {{-- Main Page Content --}}
                <main
                    id="main-content"
                    class="min-w-0 flex-1 bg-gradient-to-b from-slate-50 to-white"
                    tabindex="-1"
                >
                    {{ $slot }}
                </main>
            </div>
        </div>

        {{-- Global Scroll-to-Top Control --}}
        <button
            x-cloak
            x-show="showScrollTop"
            x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="translate-y-3 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition duration-150 ease-in"
            x-transition:leave-start="translate-y-0 opacity-100"
            x-transition:leave-end="translate-y-3 opacity-0"
            @click="scrollToTop"
            type="button"
            class="fixed bottom-6 right-6 z-30 inline-flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-lg shadow-slate-900/10 transition duration-200 hover:-translate-y-0.5 hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
            aria-label="Scroll to top"
            title="Scroll to top"
        >
            <svg
                class="h-5 w-5"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="m18 15-6-6-6 6" />
            </svg>
        </button>
    </div>
</body>
</html>