<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Risk Assessments
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                View AI risk assessment history for synchronized User Stories.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            {{-- ===================================================== --}}
            {{-- Information Card                                      --}}
            {{-- ===================================================== --}}

            <div
                class="
                    mb-6 rounded-xl border border-gray-200
                    bg-white p-5 shadow-sm
                "
            >
                <div class="flex items-start gap-4">

                    <div
                        class="
                            flex h-11 w-11 shrink-0
                            items-center justify-center
                            rounded-xl bg-indigo-100
                            font-bold text-indigo-700
                        "
                    >
                        AI
                    </div>

                    <div>
                        <h3 class="font-semibold text-gray-900">
                            AI Risk Assessment History
                        </h3>

                        <p class="mt-1 max-w-3xl text-sm leading-6 text-gray-600">
                            This page displays AI analyses performed for User Stories,
                            including the assessment status, prompt version, user who
                            initiated the analysis, and analysis date.
                        </p>
                    </div>

                </div>
            </div>

            {{-- Filters --}}
            <form method="GET" action="{{ route('risk-assessments.index') }}"
                  class="mb-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-semibold text-gray-900">Filter Assessments</h3>
                    <a href="{{ route('risk-assessments.index') }}"
                       class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                        Reset Filters
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="search" class="mb-1 block text-sm font-medium text-gray-700">Search User Story</label>
                        <input id="search" name="search" type="search"
                               value="{{ $filters['search'] ?? '' }}" placeholder="Enter story title"
                               class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label for="project" class="mb-1 block text-sm font-medium text-gray-700">Project</label>
                        <select id="project" name="project"
                                class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All Projects</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected((string) ($filters['project'] ?? '') === (string) $project->id)>
                                    {{ $project->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="status" class="mb-1 block text-sm font-medium text-gray-700">Status</label>
                        <select id="status" name="status"
                                class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All Statuses</option>
                            @foreach (['completed' => 'Completed', 'failed' => 'Failed', 'processing' => 'Processing'] as $statusValue => $statusLabel)
                                <option value="{{ $statusValue }}" @selected(($filters['status'] ?? '') === $statusValue)>
                                    {{ $statusLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ai_model" class="mb-1 block text-sm font-medium text-gray-700">AI Model</label>
                        <select id="ai_model" name="ai_model"
                                class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All Models</option>
                            @foreach ($aiModels as $aiModel)
                                <option value="{{ $aiModel->id }}" @selected((string) ($filters['ai_model'] ?? '') === (string) $aiModel->id)>
                                    {{ $aiModel->name }} ({{ $aiModel->model }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="date_from" class="mb-1 block text-sm font-medium text-gray-700">Date From</label>
                        <input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}"
                               class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label for="date_to" class="mb-1 block text-sm font-medium text-gray-700">Date To</label>
                        <input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}"
                               class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                </div>

                <div class="mt-4 flex items-center justify-between gap-3">
                    <p class="text-xs text-gray-500">Date range uses the assessment creation date.</p>
                    <button type="submit"
                            class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700">
                        Apply Filters
                    </button>
                </div>

                @if ($errors->any())
                    <div class="mt-3 text-sm text-red-600">Please check the filter values and date range.</div>
                @endif
            </form>

            {{-- ===================================================== --}}
            {{-- Assessments Table                                     --}}
            {{-- ===================================================== --}}

            <div
                class="
                    overflow-hidden rounded-xl
                    border border-gray-200
                    bg-white shadow-sm
                "
            >

                <div
                    class="
                        flex items-center justify-between
                        border-b border-gray-200
                        px-6 py-4
                    "
                >
                    <div>
                        <h3 class="font-semibold text-gray-900">
                            Assessment History
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            {{ $assessments->total() }}
                            {{ $assessments->total() === 1
                                ? 'assessment'
                                : 'assessments'
                            }}
                        </p>
                    </div>
                </div>

                @if ($assessments->isEmpty())

                    <div class="px-6 py-16 text-center">

                        <div
                            class="
                                mx-auto flex h-14 w-14
                                items-center justify-center
                                rounded-full bg-gray-100
                                font-bold text-gray-500
                            "
                        >
                            AI
                        </div>

                        <h3 class="mt-4 text-base font-semibold text-gray-900">
                            No Matching Assessments
                        </h3>

                        <p class="mx-auto mt-2 max-w-md text-sm text-gray-500">
                            No assessments match the selected filters. Try adjusting or resetting them.
                        </p>

                        @if (auth()->user()->hasPermission('user-stories.view'))
                            <a
                                href="{{ route('user-stories.index') }}"
                                class="
                                    mt-5 inline-flex items-center
                                    rounded-lg bg-indigo-600
                                    px-4 py-2
                                    text-sm font-semibold text-white
                                    transition hover:bg-indigo-700
                                "
                            >
                                Browse User Stories
                            </a>
                        @endif

                    </div>

                @else

                    <div class="overflow-x-auto">

                        <table class="min-w-full divide-y divide-gray-200">

                            <thead class="bg-gray-50">
                                <tr>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold uppercase
                                            tracking-wider text-gray-500
                                        "
                                    >
                                        Assessment
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold uppercase
                                            tracking-wider text-gray-500
                                        "
                                    >
                                        User Story
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold uppercase
                                            tracking-wider text-gray-500
                                        "
                                    >
                                        Project
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold uppercase
                                            tracking-wider text-gray-500
                                        "
                                    >
                                        Status
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold uppercase
                                            tracking-wider text-gray-500
                                        "
                                    >
                                        AI Provider
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold uppercase
                                            tracking-wider text-gray-500
                                        "
                                    >
                                        Prompt
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold uppercase
                                            tracking-wider text-gray-500
                                        "
                                    >
                                        Initiated By
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold uppercase
                                            tracking-wider text-gray-500
                                        "
                                    >
                                        Date
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-right
                                            text-xs font-semibold uppercase
                                            tracking-wider text-gray-500
                                        "
                                    >
                                        Action
                                    </th>

                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100 bg-white">

                                @foreach ($assessments as $assessment)

                                    <tr class="transition hover:bg-gray-50">

                                        {{-- Assessment --}}
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <span class="font-semibold text-gray-900">
                                                #{{ $assessment->id }}
                                            </span>
                                        </td>

                                        {{-- User Story --}}
                                        <td class="px-6 py-4">

                                            <div class="max-w-xs">

                                                <div class="font-semibold text-gray-900">
                                                    {{ $assessment->userStory?->subject
                                                        ?? 'User Story unavailable'
                                                    }}
                                                </div>

                                                @if ($assessment->userStory?->external_ref)
                                                    <div class="mt-1 text-xs text-gray-500">
                                                        Ref:
                                                        {{ $assessment->userStory->external_ref }}
                                                    </div>
                                                @endif

                                            </div>

                                        </td>

                                        {{-- Project --}}
                                        <td class="px-6 py-4 text-sm text-gray-600">
                                            {{ $assessment->userStory?->project?->name
                                                ?? 'Not available'
                                            }}
                                        </td>

                                        {{-- Status --}}
                                        <td class="whitespace-nowrap px-6 py-4">

                                            @if ($assessment->status === 'completed')

                                                <span
                                                    class="
                                                        inline-flex items-center gap-2
                                                        rounded-full bg-green-100
                                                        px-3 py-1
                                                        text-xs font-semibold
                                                        text-green-700
                                                    "
                                                >
                                                    <span
                                                        class="
                                                            h-2 w-2 rounded-full
                                                            bg-green-500
                                                        "
                                                    ></span>

                                                    Completed
                                                </span>

                                            @elseif ($assessment->status === 'processing')

                                                <span
                                                    class="
                                                        inline-flex items-center gap-2
                                                        rounded-full bg-blue-100
                                                        px-3 py-1
                                                        text-xs font-semibold
                                                        text-blue-700
                                                    "
                                                >
                                                    <span
                                                        class="
                                                            h-2 w-2 rounded-full
                                                            bg-blue-500
                                                        "
                                                    ></span>

                                                    Processing
                                                </span>

                                            @elseif ($assessment->status === 'failed')

                                                <span
                                                    class="
                                                        inline-flex items-center gap-2
                                                        rounded-full bg-red-100
                                                        px-3 py-1
                                                        text-xs font-semibold
                                                        text-red-700
                                                    "
                                                >
                                                    <span
                                                        class="
                                                            h-2 w-2 rounded-full
                                                            bg-red-500
                                                        "
                                                    ></span>

                                                    Failed
                                                </span>

                                            @else

                                                <span
                                                    class="
                                                        inline-flex items-center gap-2
                                                        rounded-full bg-gray-100
                                                        px-3 py-1
                                                        text-xs font-semibold
                                                        text-gray-600
                                                    "
                                                >
                                                    {{ ucfirst($assessment->status) }}
                                                </span>

                                            @endif

                                        </td>

                                        {{-- AI Provider --}}
                                        <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-700">
                                            {{ match ($assessment->aiModelConfig?->provider) {
                                                'gemini' => 'Gemini',
                                                'openai' => 'OpenAI',
                                                default => $assessment->aiModelConfig?->provider
                                                    ? ucfirst($assessment->aiModelConfig->provider)
                                                    : '—',
                                            } }}
                                        </td>

                                        {{-- Prompt Version --}}
                                        <td class="whitespace-nowrap px-6 py-4">

                                            @if ($assessment->prompt_version)

                                                <span
                                                    class="
                                                        inline-flex rounded-full
                                                        bg-indigo-50 px-3 py-1
                                                        text-xs font-semibold
                                                        text-indigo-700
                                                    "
                                                >
                                                    Version
                                                    {{ $assessment->prompt_version }}
                                                </span>

                                            @else

                                                <span class="text-sm text-gray-400">
                                                    —
                                                </span>

                                            @endif

                                        </td>

                                        {{-- Initiated By --}}
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">
                                            {{ $assessment->creator?->name ?? 'System' }}
                                        </td>

                                        {{-- Date --}}
                                        <td class="whitespace-nowrap px-6 py-4">

                                            @if ($assessment->analyzed_at)

                                                <div class="text-sm text-gray-700">
                                                    {{ $assessment->analyzed_at->format('M d, Y') }}
                                                </div>

                                                <div class="mt-1 text-xs text-gray-500">
                                                    {{ $assessment->analyzed_at->format('H:i') }}
                                                </div>

                                            @else

                                                <div class="text-sm text-gray-700">
                                                    {{ $assessment->created_at->format('M d, Y') }}
                                                </div>

                                                <div class="mt-1 text-xs text-gray-500">
                                                    {{ $assessment->created_at->format('H:i') }}
                                                </div>

                                            @endif

                                        </td>

                                        {{-- Action --}}
                                        <td class="whitespace-nowrap px-6 py-4 text-right">

                                            @if ($assessment->userStory)

                                                <a
                                                    href="{{ route(
                                                        'user-stories.show',
                                                        ['userStory' => $assessment->userStory, 'assessment' => $assessment->id]
                                                    ) }}"
                                                    class="
                                                        inline-flex rounded-lg
                                                        border border-gray-300
                                                        px-3 py-2
                                                        text-xs font-semibold
                                                        text-gray-700
                                                        transition hover:bg-gray-50
                                                    "
                                                >
                                                    Open User Story
                                                </a>

                                            @else

                                                <span class="text-xs text-gray-400">
                                                    Unavailable
                                                </span>

                                            @endif

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                    {{-- Pagination --}}
                    @if ($assessments->hasPages())
                        <div class="border-t border-gray-200 px-6 py-4">
                            {{ $assessments->links() }}
                        </div>
                    @endif

                @endif

            </div>

        </div>
    </div>
</x-app-layout>