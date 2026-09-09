<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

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
        'resources/js/app.js'
    ])

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body class="font-sans antialiased">

    <div
        x-data="{
            sidebarOpen: window.innerWidth >= 1024
        }"
        class="min-h-screen bg-slate-50"
    >

        {{-- Mobile Overlay --}}
        <div
            x-cloak
            x-show="sidebarOpen"
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-950/60 lg:hidden"
        ></div>

        <div class="flex min-h-screen">

            {{-- Sidebar --}}
            <x-sidebar />

            {{-- Main Area --}}
            <div
                class="flex min-w-0 flex-1 flex-col transition-all duration-300"
            >

                <x-topbar />

                @isset($header)

                    <div class="border-b border-slate-200 bg-white">
                        <div class="px-4 py-6 sm:px-6 lg:px-8">

                            {{ $header }}

                        </div>
                    </div>

                @endisset

                <main class="min-w-0 flex-1">

                    {{ $slot }}

                </main>

            </div>

        </div>

    </div>

</body>

</html>