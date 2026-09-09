<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">
                    Integrations
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Connect and manage your Agile project management platforms.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            {{-- Success Message --}}
            @if (session('success'))
                <div
                    class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800"
                >
                    {{ session('success') }}
                </div>
            @endif

            {{-- Error Message --}}
            @if (session('error'))
                <div
                    class="mb-6 rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800"
                >
                    {{ session('error') }}
                </div>
            @endif

            {{-- Page Intro --}}
            <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-2xl font-bold text-slate-900">
                        Connected Platforms
                    </h3>

                    <p class="mt-2 text-sm text-slate-500">
                        Data from every connected platform is normalized
                        before being processed by the risk assessment tool.
                    </p>
                </div>

                <button
                    type="button"
                    disabled
                    title="Additional providers will be added later"
                    class="inline-flex cursor-not-allowed items-center justify-center rounded-xl bg-slate-200 px-5 py-3 text-sm font-semibold text-slate-500"
                >
                    + Connect Integration
                </button>
            </div>

            @if ($integrations->isEmpty())

                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                    <div class="text-lg font-semibold text-slate-800">
                        No integrations connected
                    </div>

                    <p class="mt-2 text-sm text-slate-500">
                        Connect an Agile platform to start importing projects
                        and user stories.
                    </p>
                </div>

            @else

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

                    @foreach ($integrations as $integration)

                        <div
                            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md"
                        >

                            <div class="p-6">

                                {{-- Header --}}
                                <div class="flex items-start justify-between gap-4">

                                    <div class="flex items-center gap-4">

                                        <div
                                            class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-lg font-bold uppercase text-indigo-600"
                                        >
                                            {{ strtoupper(substr($integration->provider, 0, 1)) }}
                                        </div>

                                        <div>
                                            <h4 class="text-lg font-bold text-slate-900">
                                                {{ $integration->name }}
                                            </h4>

                                            <div class="mt-1 flex flex-wrap items-center gap-2">

                                                <span
                                                    class="rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold uppercase text-violet-700"
                                                >
                                                    {{ $integration->provider }}
                                                </span>

                                                @if ($integration->is_active)
                                                    <span
                                                        class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700"
                                                    >
                                                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                                        Active
                                                    </span>
                                                @else
                                                    <span
                                                        class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600"
                                                    >
                                                        <span class="h-2 w-2 rounded-full bg-slate-400"></span>
                                                        Inactive
                                                    </span>
                                                @endif

                                            </div>
                                        </div>

                                    </div>

                                </div>

                                {{-- URL --}}
                                <div class="mt-6 rounded-xl bg-slate-50 p-4">
                                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                        Server
                                    </div>

                                    <div class="mt-1 break-all text-sm font-medium text-slate-700">
                                        {{ $integration->base_url ?? 'Not configured' }}
                                    </div>
                                </div>

                                {{-- Statistics --}}
                                <div class="mt-6 grid grid-cols-2 gap-4">

                                    <div class="rounded-xl border border-slate-100 p-4">
                                        <div class="text-2xl font-bold text-slate-900">
                                            {{ $integration->projects_count }}
                                        </div>

                                        <div class="mt-1 text-sm text-slate-500">
                                            Projects
                                        </div>
                                    </div>

                                    <div class="rounded-xl border border-slate-100 p-4">
                                        <div class="text-2xl font-bold text-slate-900">
                                            {{ $integration->user_stories_count }}
                                        </div>

                                        <div class="mt-1 text-sm text-slate-500">
                                            User Stories
                                        </div>
                                    </div>

                                </div>

                                {{-- Last Sync --}}
                                <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-5">

                                    <div>
                                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                            Last synchronization
                                        </div>

                                        <div class="mt-1 text-sm font-medium text-slate-700">
                                            @if ($integration->last_synced_at)
                                                {{ $integration->last_synced_at->diffForHumans() }}
                                            @else
                                                Never synchronized
                                            @endif
                                        </div>
                                    </div>

                                    <form
                                        method="POST"
                                        action="{{ route('integrations.sync', $integration) }}"
                                    >
                                        @csrf

                                        <button
                                            type="submit"
                                            @disabled(! $integration->is_active)
                                            class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                                        >
                                            Sync Now
                                        </button>
                                    </form>

                                </div>

                            </div>

                        </div>

                    @endforeach

                </div>

            @endif

        </div>
    </div>
</x-app-layout>