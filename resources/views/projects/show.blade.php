<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">

            <div>
                <a
                    href="{{ route('projects.index') }}"
                    class="text-sm font-semibold text-indigo-600 hover:text-indigo-700"
                >
                    ← Projects
                </a>

                <h1 class="mt-2 text-2xl font-bold text-slate-900">
                    {{ $project->name }}
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    {{ $project->integration?->name ?? 'Unknown Source' }}
                </p>
            </div>

            @if ($project->external_url)
                <a
                    href="{{ $project->external_url }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-indigo-200 hover:text-indigo-600"
                >
                    Open in Source ↗
                </a>
            @endif

        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            <div class="grid gap-6 lg:grid-cols-[1fr_320px]">

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

                    <h2 class="text-lg font-bold text-slate-900">
                        User Stories
                    </h2>

                    <div class="mt-5 divide-y divide-slate-100">

                        @forelse ($project->userStories as $story)

                            <a
                                href="{{ route('user-stories.show', $story) }}"
                                class="flex items-center justify-between gap-4 py-4 transition hover:bg-slate-50"
                            >
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-indigo-600">
                                        #{{ $story->external_ref ?? $story->external_id }}
                                    </div>

                                    <div class="mt-1 truncate font-semibold text-slate-800">
                                        {{ $story->subject }}
                                    </div>
                                </div>

                                <span
                                    class="shrink-0 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600"
                                >
                                    {{ $story->status ?? 'Unknown' }}
                                </span>
                            </a>

                        @empty

                            <div class="py-10 text-center text-sm text-slate-500">
                                No User Stories synchronized for this project.
                            </div>

                        @endforelse

                    </div>

                </div>

                <div class="space-y-5">

                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

                        <div class="text-sm text-slate-500">
                            User Stories
                        </div>

                        <div class="mt-2 text-4xl font-bold text-slate-900">
                            {{ $project->userStories->count() }}
                        </div>

                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

                        <h3 class="font-bold text-slate-900">
                            Project Information
                        </h3>

                        <dl class="mt-5 space-y-4 text-sm">

                            <div>
                                <dt class="text-slate-500">
                                    Source
                                </dt>

                                <dd class="mt-1 font-semibold capitalize text-slate-800">
                                    {{ $project->integration?->provider ?? 'Unknown' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-slate-500">
                                    External ID
                                </dt>

                                <dd class="mt-1 font-semibold text-slate-800">
                                    {{ $project->external_id }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-slate-500">
                                    Last Updated
                                </dt>

                                <dd class="mt-1 font-semibold text-slate-800">
                                    {{ $project->updated_at?->diffForHumans() }}
                                </dd>
                            </div>

                        </dl>

                    </div>

                </div>

            </div>

        </div>
    </div>
</x-app-layout>