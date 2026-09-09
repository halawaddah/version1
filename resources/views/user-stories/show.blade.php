<x-app-layout>

    <x-slot name="header">

        <div class="flex flex-wrap items-start justify-between gap-4">

            <div>

                <a
                    href="{{ route('user-stories.index') }}"
                    class="text-sm font-semibold text-indigo-600 transition hover:text-indigo-700"
                >
                    ← User Stories
                </a>


                <div class="mt-3 flex flex-wrap items-center gap-3">

                    {{-- Reference --}}
                    <span
                        class="rounded-lg bg-indigo-50 px-3 py-1 text-sm font-bold text-indigo-700"
                    >
                        #{{ $userStory->external_ref ?? $userStory->external_id }}
                    </span>


                    {{-- Status --}}
                    <span
                        class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700"
                    >
                        {{ $userStory->status ?? 'Unknown Status' }}
                    </span>


                    {{-- Sprint --}}
                    @if ($userStory->sprint)

                        <span
                            class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700"
                        >
                            {{ $userStory->sprint }}
                        </span>

                    @endif


                    {{-- Source --}}
                    <span
                        class="rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold uppercase text-violet-700"
                    >
                        {{ $userStory->integration?->provider ?? 'Unknown Source' }}
                    </span>

                </div>


                <h1 class="mt-3 text-2xl font-bold text-slate-900">
                    {{ $userStory->subject }}
                </h1>


                @if ($userStory->project)

                    <a
                        href="{{ route('projects.show', $userStory->project) }}"
                        class="mt-2 inline-block text-sm font-medium text-slate-500 transition hover:text-indigo-600"
                    >
                        {{ $userStory->project->name }}
                    </a>

                @endif

            </div>


            @if ($userStory->external_url)

                <a
                    href="{{ $userStory->external_url }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-indigo-200 hover:text-indigo-600"
                >
                    Open in Source ↗
                </a>

            @endif

        </div>

    </x-slot>


    <div class="py-8">

        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            <div class="grid gap-6 xl:grid-cols-[1fr_360px]">


                {{-- ===================================================== --}}
                {{-- Main Content                                          --}}
                {{-- ===================================================== --}}

                <div class="space-y-6">


                    {{-- ================================================= --}}
                    {{-- Sprint 1 - User Story Information                 --}}
                    {{-- ================================================= --}}

                    <section
                        class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
                    >

                        <div>

                            <h2 class="text-lg font-bold text-slate-900">
                                User Story
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                Requirement synchronized from the connected Agile platform.
                            </p>

                        </div>


                        {{-- Basic Information --}}
                        <div class="mt-6 grid gap-4 sm:grid-cols-3">

                            {{-- Status --}}
                            <div
                                class="rounded-xl border border-slate-100 bg-slate-50 p-4"
                            >

                                <div
                                    class="text-xs font-semibold uppercase tracking-wide text-slate-400"
                                >
                                    Status
                                </div>

                                <div class="mt-2 font-semibold text-slate-800">
                                    {{ $userStory->status ?? 'Unknown' }}
                                </div>

                            </div>


                            {{-- Sprint --}}
                            <div
                                class="rounded-xl border border-slate-100 bg-slate-50 p-4"
                            >

                                <div
                                    class="text-xs font-semibold uppercase tracking-wide text-slate-400"
                                >
                                    Sprint
                                </div>

                                <div class="mt-2 font-semibold text-slate-800">
                                    {{ $userStory->sprint ?? 'No Sprint' }}
                                </div>

                            </div>


                            {{-- Project --}}
                            <div
                                class="rounded-xl border border-slate-100 bg-slate-50 p-4"
                            >

                                <div
                                    class="text-xs font-semibold uppercase tracking-wide text-slate-400"
                                >
                                    Project
                                </div>

                                <div class="mt-2 font-semibold text-slate-800">
                                    {{ $userStory->project?->name ?? 'Unknown' }}
                                </div>

                            </div>

                        </div>


                        {{-- Description --}}
                        <div class="mt-6">

                            <h3 class="mb-2 text-sm font-semibold text-slate-700">
                                Description
                            </h3>


                            @if ($userStory->description)

                                <div
                                    class="rounded-xl border border-slate-100 bg-slate-50 p-5 text-sm leading-7 text-slate-700"
                                >
                                    {!! nl2br(e($userStory->description)) !!}
                                </div>

                            @else

                                <div
                                    class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500"
                                >
                                    No description is available for this User Story.
                                </div>

                            @endif

                        </div>

                    </section>


                    {{-- ================================================= --}}
                    {{-- Sprint 2 - AI Risk Assessment                     --}}
                    {{-- ================================================= --}}

                    <section
                        class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
                    >

                        <div
                            class="border-b border-slate-100 px-6 py-5"
                        >

                            <div
                                class="flex flex-wrap items-center justify-between gap-4"
                            >

                                <div>

                                    <h2 class="text-lg font-bold text-slate-900">
                                        AI Risk Assessment
                                    </h2>

                                    <p class="mt-1 text-sm text-slate-500">
                                        Analyze this User Story using the AI Risk Assessment Engine.
                                    </p>

                                </div>


                                {{-- Sprint 2 placeholder --}}
                                <button
                                    type="button"
                                    disabled
                                    title="AI Risk Assessment will be enabled during Sprint 2 implementation."
                                    class="cursor-not-allowed rounded-xl bg-slate-300 px-5 py-2.5 text-sm font-semibold text-white"
                                >
                                    Analyze Risk
                                </button>

                            </div>

                        </div>


                        <div class="p-6">

                            <div
                                class="rounded-2xl border border-dashed border-indigo-200 bg-indigo-50/50 px-6 py-10 text-center"
                            >

                                <div
                                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-100 text-2xl"
                                >
                                    ◈
                                </div>

                                <h3 class="mt-4 font-bold text-slate-900">
                                    Not assessed yet
                                </h3>

                                <p
                                    class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500"
                                >
                                    AI-generated risk findings and explanations will appear here after the Sprint 2 Risk Assessment Engine is implemented.
                                </p>

                            </div>

                        </div>

                    </section>


                    {{-- ================================================= --}}
                    {{-- Sprint 2 - Risk Dimensions                        --}}
                    {{-- ================================================= --}}

                    <section
                        class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
                    >

                        <h2 class="text-lg font-bold text-slate-900">
                            Risk Dimensions
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            The AI engine evaluates each User Story across six predefined risk dimensions.
                        </p>


                        <div class="mt-6 space-y-5">

                            @foreach ([
                                'Technical Complexity',
                                'Requirement Clarity',
                                'Dependency Risk',
                                'Security Risk',
                                'Performance Risk',
                                'Business Impact',
                            ] as $dimension)

                                <div>

                                    <div
                                        class="mb-2 flex items-center justify-between text-sm"
                                    >

                                        <span class="font-semibold text-slate-700">
                                            {{ $dimension }}
                                        </span>

                                        <span class="text-slate-400">
                                            —
                                        </span>

                                    </div>


                                    <div
                                        class="h-2.5 overflow-hidden rounded-full bg-slate-100"
                                    >

                                        <div
                                            class="h-full w-0 rounded-full bg-indigo-500"
                                        ></div>

                                    </div>

                                </div>

                            @endforeach

                        </div>

                    </section>


                    {{--
                    ========================================================
                    Sprint 3 - Hidden Until EPC-03 Implementation
                    ========================================================

                    Do not display these components before Sprint 3:

                    - Risk Score
                    - Probability × Impact
                    - Risk Level
                    - Low / Medium / High / Critical
                    - Mitigation Recommendations
                    - Mitigation Status
                    - Risk Dashboard
                    - Risk Matrix
                    - Reports
                    - Export
                    ========================================================
                    --}}


                    {{--
                    ========================================================
                    Sprint 4 - Hidden Until EPC-04 Implementation
                    ========================================================

                    - Human Validation
                    - Approve / Reject Assessment
                    - Human-in-the-Loop Workflow
                    - Audit Trail
                    - AI vs Human Comparison
                    ========================================================
                    --}}


                    {{--
                    ========================================================
                    Sprint 5 - Hidden Until EPC-05 Implementation
                    ========================================================

                    - System Monitoring
                    - API Error Logs
                    - Operational Monitoring
                    - Maintenance Logs
                    ========================================================
                    --}}

                </div>


                {{-- ===================================================== --}}
                {{-- Sidebar                                               --}}
                {{-- ===================================================== --}}

                <aside class="space-y-6">


                    {{-- ================================================= --}}
                    {{-- Sprint 1 - Source Information                     --}}
                    {{-- ================================================= --}}

                    <section
                        class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
                    >

                        <h3 class="font-bold text-slate-900">
                            Source Information
                        </h3>


                        <dl class="mt-5 space-y-5">


                            {{-- Platform --}}
                            <div>

                                <dt
                                    class="text-xs font-semibold uppercase tracking-wide text-slate-400"
                                >
                                    Platform
                                </dt>

                                <dd
                                    class="mt-1 font-semibold capitalize text-slate-800"
                                >
                                    {{ $userStory->integration?->provider ?? 'Unknown' }}
                                </dd>

                            </div>


                            {{-- Integration --}}
                            <div>

                                <dt
                                    class="text-xs font-semibold uppercase tracking-wide text-slate-400"
                                >
                                    Integration
                                </dt>

                                <dd
                                    class="mt-1 font-semibold text-slate-800"
                                >
                                    {{ $userStory->integration?->name ?? 'Unknown' }}
                                </dd>

                            </div>


                            {{-- Project --}}
                            <div>

                                <dt
                                    class="text-xs font-semibold uppercase tracking-wide text-slate-400"
                                >
                                    Project
                                </dt>

                                <dd
                                    class="mt-1 font-semibold text-slate-800"
                                >
                                    {{ $userStory->project?->name ?? 'Unknown' }}
                                </dd>

                            </div>


                            {{-- Sprint --}}
                            <div>

                                <dt
                                    class="text-xs font-semibold uppercase tracking-wide text-slate-400"
                                >
                                    Sprint
                                </dt>

                                <dd
                                    class="mt-1 font-semibold text-slate-800"
                                >
                                    {{ $userStory->sprint ?? 'No Sprint' }}
                                </dd>

                            </div>


                            {{-- External ID --}}
                            <div>

                                <dt
                                    class="text-xs font-semibold uppercase tracking-wide text-slate-400"
                                >
                                    External ID
                                </dt>

                                <dd
                                    class="mt-1 font-mono text-sm font-semibold text-slate-800"
                                >
                                    {{ $userStory->external_id }}
                                </dd>

                            </div>


                            {{-- External Reference --}}
                            <div>

                                <dt
                                    class="text-xs font-semibold uppercase tracking-wide text-slate-400"
                                >
                                    External Reference
                                </dt>

                                <dd
                                    class="mt-1 font-semibold text-slate-800"
                                >
                                    #{{ $userStory->external_ref ?? 'N/A' }}
                                </dd>

                            </div>


                            {{-- Status --}}
                            <div>

                                <dt
                                    class="text-xs font-semibold uppercase tracking-wide text-slate-400"
                                >
                                    Status
                                </dt>

                                <dd class="mt-2">

                                    <span
                                        class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700"
                                    >
                                        {{ $userStory->status ?? 'Unknown' }}
                                    </span>

                                </dd>

                            </div>

                        </dl>

                    </section>


                    {{-- ================================================= --}}
                    {{-- Sprint 1 - Synchronization                        --}}
                    {{-- ================================================= --}}

                    <section
                        class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
                    >

                        <h3 class="font-bold text-slate-900">
                            Synchronization
                        </h3>


                        <dl class="mt-5 space-y-5">


                            {{-- Updated --}}
                            <div>

                                <dt
                                    class="text-xs font-semibold uppercase tracking-wide text-slate-400"
                                >
                                    Last Updated
                                </dt>

                                <dd
                                    class="mt-1 font-semibold text-slate-800"
                                >
                                    {{ $userStory->updated_at?->diffForHumans() }}
                                </dd>

                            </div>


                            {{-- Received --}}
                            @if ($userStory->received_at)

                                <div>

                                    <dt
                                        class="text-xs font-semibold uppercase tracking-wide text-slate-400"
                                    >
                                        Last Received
                                    </dt>

                                    <dd
                                        class="mt-1 font-semibold text-slate-800"
                                    >
                                        {{ $userStory->received_at->diffForHumans() }}
                                    </dd>

                                </div>

                            @endif

                        </dl>

                    </section>

                </aside>

            </div>

        </div>

    </div>

</x-app-layout>