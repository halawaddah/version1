<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">
                Projects
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Browse projects synchronized from your connected Agile platforms.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            {{-- Search and Filters --}}
            <form
                method="GET"
                action="{{ route('projects.index') }}"
                class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
            >
                <div class="grid gap-4 md:grid-cols-[1fr_240px_auto]">

                    <div>
                        <label
                            for="search"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Search
                        </label>

                        <input
                            id="search"
                            name="search"
                            type="text"
                            value="{{ request('search') }}"
                            placeholder="Search projects..."
                            class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                    </div>

                    <div>
                        <label
                            for="integration"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Source
                        </label>

                        <select
                            id="integration"
                            name="integration"
                            class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">
                                All Sources
                            </option>

                            @foreach ($integrations as $integration)
                                <option
                                    value="{{ $integration->id }}"
                                    @selected(
                                        (string) request('integration') ===
                                        (string) $integration->id
                                    )
                                >
                                    {{ $integration->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <button
                            type="submit"
                            class="rounded-xl bg-indigo-600 px-5 py-2.5 font-semibold text-white transition hover:bg-indigo-700"
                        >
                            Filter
                        </button>

                        <a
                            href="{{ route('projects.index') }}"
                            class="rounded-xl border border-slate-200 px-5 py-2.5 font-semibold text-slate-600 transition hover:bg-slate-50"
                        >
                            Reset
                        </a>
                    </div>

                </div>
            </form>

            {{-- Results Header --}}
            <div class="mb-5 flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">
                        All Projects
                    </h2>

                    <p class="text-sm text-slate-500">
                        {{ $projects->total() }}
                        {{ Str::plural('project', $projects->total()) }}
                    </p>
                </div>
            </div>

            @if ($projects->count())

                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">

                    @foreach ($projects as $project)

                        <a
                            href="{{ route('projects.show', $project) }}"
                            class="group rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md"
                        >
                            <div class="flex items-start justify-between gap-4">

                                <div
                                    class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-lg font-bold text-indigo-600"
                                >
                                    {{ strtoupper(substr($project->name, 0, 1)) }}
                                </div>

                                <span
                                    class="rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold uppercase text-violet-700"
                                >
                                    {{ $project->integration?->provider ?? 'Unknown' }}
                                </span>

                            </div>

                            <h3
                                class="mt-5 text-lg font-bold text-slate-900 transition group-hover:text-indigo-600"
                            >
                                {{ $project->name }}
                            </h3>

                            <p class="mt-2 line-clamp-2 min-h-10 text-sm leading-6 text-slate-500">
                                {{ $project->description ?: 'No project description available.' }}
                            </p>

                            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4">

                                <div>
                                    <div class="text-xl font-bold text-slate-900">
                                        {{ $project->user_stories_count }}
                                    </div>

                                    <div class="text-xs text-slate-500">
                                        User Stories
                                    </div>
                                </div>

                                <span class="text-sm font-semibold text-indigo-600">
                                    View Project →
                                </span>

                            </div>
                        </a>

                    @endforeach

                </div>

                <div class="mt-8">
                    {{ $projects->links() }}
                </div>

            @else

                <div
                    class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center"
                >
                    <div class="text-lg font-bold text-slate-800">
                        No projects found
                    </div>

                    <p class="mt-2 text-sm text-slate-500">
                        Try changing your search or source filter.
                    </p>
                </div>

            @endif

        </div>
    </div>
</x-app-layout>