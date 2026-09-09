<x-app-layout>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">
                User Stories
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Explore and manage synchronized user stories from all connected platforms.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            {{-- ========================================================= --}}
            {{-- Filters                                                   --}}
            {{-- ========================================================= --}}

            <form
                method="GET"
                action="{{ route('user-stories.index') }}"
                class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
            >

                <div class="grid gap-4 lg:grid-cols-4">

                    {{-- Search --}}
                    <div class="lg:col-span-2">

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
                            placeholder="Search subject, description or reference..."
                            class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500"
                        >

                    </div>


                    {{-- Source --}}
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
                                        (string) request('integration')
                                        === (string) $integration->id
                                    )
                                >
                                    {{ $integration->name }}
                                </option>

                            @endforeach

                        </select>

                    </div>


                    {{-- Project --}}
                    <div>

                        <label
                            for="project"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Project
                        </label>

                        <select
                            id="project"
                            name="project"
                            class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500"
                        >

                            <option value="">
                                All Projects
                            </option>

                            @foreach ($projects as $project)

                                <option
                                    value="{{ $project->id }}"
                                    @selected(
                                        (string) request('project')
                                        === (string) $project->id
                                    )
                                >
                                    {{ $project->name }}
                                </option>

                            @endforeach

                        </select>

                    </div>

                </div>


                <div class="mt-4 flex flex-wrap items-end gap-4">

                    {{-- Status --}}
                    <div class="w-full sm:w-64">

                        <label
                            for="status"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Status
                        </label>

                        <select
                            id="status"
                            name="status"
                            class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500"
                        >

                            <option value="">
                                All Statuses
                            </option>

                            @foreach ($statuses as $status)

                                <option
                                    value="{{ $status }}"
                                    @selected(request('status') === $status)
                                >
                                    {{ $status }}
                                </option>

                            @endforeach

                        </select>

                    </div>


                    {{-- Apply --}}
                    <button
                        type="submit"
                        class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
                    >
                        Apply Filters
                    </button>


                    {{-- Reset --}}
                    <a
                        href="{{ route('user-stories.index') }}"
                        class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                    >
                        Reset
                    </a>

                </div>

            </form>


            {{-- ========================================================= --}}
            {{-- Summary                                                   --}}
            {{-- ========================================================= --}}

            <div class="mb-5 flex flex-wrap items-center justify-between gap-4">

                <div>

                    <h2 class="text-lg font-bold text-slate-900">
                        User Stories
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        {{ $stories->total() }}
                        {{ Str::plural('story', $stories->total()) }}
                        found
                    </p>

                </div>

            </div>


            {{-- ========================================================= --}}
            {{-- User Stories Table                                        --}}
            {{-- ========================================================= --}}

            <div
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
            >

                @if ($stories->count())

                    <div class="overflow-x-auto">

                        <table class="min-w-full divide-y divide-slate-200">

                            {{-- Table Head --}}
                            <thead class="bg-slate-50">

                                <tr>

                                    <th
                                        class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"
                                    >
                                        Ref
                                    </th>

                                    <th
                                        class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"
                                    >
                                        User Story
                                    </th>

                                    <th
                                        class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"
                                    >
                                        Project
                                    </th>

                                    <th
                                        class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"
                                    >
                                        Source
                                    </th>

                                    <th
                                        class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"
                                    >
                                        Status
                                    </th>

                                    <th
                                        class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"
                                    >
                                        Sprint
                                    </th>

                                    <th
                                        class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"
                                    >
                                        Updated
                                    </th>

                                    <th
                                        class="px-5 py-4 text-right text-xs font-semibold uppercase tracking-wide text-slate-500"
                                    >
                                        Actions
                                    </th>

                                </tr>

                            </thead>


                            {{-- Table Body --}}
                            <tbody class="divide-y divide-slate-100">

                                @foreach ($stories as $story)

                                    <tr class="transition hover:bg-slate-50">


                                        {{-- Reference --}}
                                        <td class="whitespace-nowrap px-5 py-4">

                                            <span class="font-semibold text-indigo-600">
                                                #{{ $story->external_ref ?? $story->external_id }}
                                            </span>

                                        </td>


                                        {{-- User Story --}}
                                        <td class="px-5 py-4">

                                            <a
                                                href="{{ route('user-stories.show', $story) }}"
                                                class="font-semibold text-slate-900 transition hover:text-indigo-600"
                                            >
                                                {{ $story->subject }}
                                            </a>

                                            @if ($story->description)

                                                <p
                                                    class="mt-1 max-w-xl truncate text-sm text-slate-500"
                                                    title="{{ $story->description }}"
                                                >
                                                    {{ $story->description }}
                                                </p>

                                            @else

                                                <p class="mt-1 text-sm text-slate-400">
                                                    No description
                                                </p>

                                            @endif

                                        </td>


                                        {{-- Project --}}
                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">

                                            @if ($story->project)

                                                <a
                                                    href="{{ route('projects.show', $story->project) }}"
                                                    class="font-medium transition hover:text-indigo-600"
                                                >
                                                    {{ $story->project->name }}
                                                </a>

                                            @else

                                                <span class="text-slate-400">
                                                    Unknown
                                                </span>

                                            @endif

                                        </td>


                                        {{-- Source --}}
                                        <td class="whitespace-nowrap px-5 py-4">

                                            <span
                                                class="rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold uppercase text-violet-700"
                                            >
                                                {{ $story->integration?->provider ?? 'Unknown' }}
                                            </span>

                                        </td>


                                        {{-- Status --}}
                                        <td class="whitespace-nowrap px-5 py-4">

                                            <span
                                                class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700"
                                            >
                                                {{ $story->status ?? 'Unknown' }}
                                            </span>

                                        </td>


                                        {{-- Sprint --}}
                                        <td class="whitespace-nowrap px-5 py-4">

                                            @if ($story->sprint)

                                                <span
                                                    class="inline-flex rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700"
                                                >
                                                    {{ $story->sprint }}
                                                </span>

                                            @else

                                                <span class="text-sm text-slate-400">
                                                    No Sprint
                                                </span>

                                            @endif

                                        </td>


                                        {{-- Updated --}}
                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">

                                            {{ $story->updated_at?->diffForHumans() }}

                                        </td>


                                        {{-- Actions --}}
                                        <td class="whitespace-nowrap px-5 py-4 text-right">

                                            <a
                                                href="{{ route('user-stories.show', $story) }}"
                                                class="inline-flex items-center justify-center rounded-lg bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100"
                                            >
                                                View
                                            </a>

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @else

                    {{-- Empty State --}}
                    <div class="px-6 py-16 text-center">

                        <div class="text-lg font-bold text-slate-800">
                            No User Stories found
                        </div>

                        <p class="mt-2 text-sm text-slate-500">
                            Try changing your search or filters.
                        </p>

                    </div>

                @endif

            </div>


            {{-- ========================================================= --}}
            {{-- Pagination                                                --}}
            {{-- ========================================================= --}}

            @if ($stories->hasPages())

                <div class="mt-6">
                    {{ $stories->links() }}
                </div>

            @endif

        </div>
    </div>

</x-app-layout>