<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <x-back-link href="{{ route('user-stories.index') }}" label="User Stories" />

                <div class="mt-3 flex items-start gap-3">
                    <div class="mt-0.5 hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 sm:flex">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M7 4h10a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z" />
                            <path d="M9 9h6M9 13h6M9 17h4" stroke-linecap="round" />
                        </svg>
                    </div>

                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">User Story</p>
                        <h1 class="mt-1 break-words text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                            {{ $userStory->subject }}
                        </h1>
                    </div>
                </div>
            </div>

            @if ($userStory->external_url)
                <a
                    href="{{ $userStory->external_url }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50/40 hover:text-indigo-700"
                >
                    Open in Source
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M11 4h5v5M9 11l7-7" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M16 11v4a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h4" stroke-linecap="round" />
                    </svg>
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    class="mb-6 flex items-start justify-between gap-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 shadow-sm"
                >
                    <div class="flex items-start gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="m5 10 3 3 7-7" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-emerald-900">Operation completed</h3>
                            <p class="mt-1 text-sm text-emerald-700">{{ session('success') }}</p>
                        </div>
                    </div>
                    <button type="button" @click="show = false" class="rounded-lg p-1.5 text-emerald-600 transition hover:bg-emerald-100" aria-label="Dismiss message">✕</button>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-semibold">Review could not be saved</p>
                    <ul class="mt-2 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (session('error'))
                <div
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    class="mb-6 flex items-start justify-between gap-4 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 shadow-sm"
                >
                    <div class="flex items-start gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 font-bold text-red-700">!</div>
                        <div>
                            <h3 class="text-sm font-bold text-red-900">Risk Assessment Failed</h3>
                            <p class="mt-1 text-sm text-red-700">{{ session('error') }}</p>
                        </div>
                    </div>
                    <button type="button" @click="show = false" class="rounded-lg p-1.5 text-red-600 transition hover:bg-red-100" aria-label="Dismiss message">✕</button>
                </div>
            @endif

            <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
                @include('user-stories.partials.story-overview')
                @include('user-stories.partials.sidebar')
            </div>

            <div class="mt-6 space-y-6">
                @include('user-stories.partials.ai-assessment')
                @include('user-stories.partials.risk-dimensions')
                @include('user-stories.partials.assessment-history')
            </div>
        </div>
    </div>
</x-app-layout>
