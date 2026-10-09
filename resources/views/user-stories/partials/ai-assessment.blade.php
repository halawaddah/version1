<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 bg-gradient-to-r from-indigo-50/80 via-white to-white px-6 py-5 sm:px-7">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm shadow-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1" stroke-linecap="round" />
                        <circle cx="12" cy="12" r="4" />
                    </svg>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-bold text-slate-900">AI Risk Assessment</h2>
                        @if ($latestAssessment)
                            @if ($latestAssessment->status === 'completed')
                                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-bold text-emerald-700">Completed</span>
                            @elseif ($latestAssessment->status === 'processing')
                                <span class="rounded-full bg-blue-100 px-2.5 py-1 text-[11px] font-bold text-blue-700">Processing</span>
                            @elseif ($latestAssessment->status === 'failed')
                                <span class="rounded-full bg-red-100 px-2.5 py-1 text-[11px] font-bold text-red-700">Failed</span>
                            @endif
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-slate-500">Identify potential risks and evaluate the six predefined Sprint 2 dimensions.</p>
                </div>
            </div>

            @if (auth()->user()->hasPermission('risk-assessments.run'))
                <form
                    method="POST"
                    action="{{ route('risk-assessments.store', $userStory) }}"
                    x-data="{ submitting: false }"
                    @submit="submitting = true"
                    class="shrink-0"
                >
                    @csrf
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-indigo-400 sm:w-auto"
                    >
                        <svg x-show="submitting" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <svg x-show="!submitting" class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M10 3v14M3 10h14" stroke-linecap="round" />
                        </svg>
                        <span x-show="!submitting">{{ $latestAssessment ? 'Run New Analysis' : 'Analyze Risk' }}</span>
                        <span x-show="submitting">Analyzing...</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="p-6 sm:p-7">
        @if (! $latestAssessment)
            <div class="rounded-2xl border border-dashed border-indigo-200 bg-indigo-50/40 px-6 py-12 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-indigo-600 shadow-sm ring-1 ring-indigo-100">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path d="m12 3 1.5 4.5L18 9l-4.5 1.5L12 15l-1.5-4.5L6 9l4.5-1.5L12 3Z" stroke-linejoin="round" />
                        <path d="m18.5 15 .7 2.3 2.3.7-2.3.7-.7 2.3-.7-2.3-2.3-.7 2.3-.7.7-2.3Z" stroke-linejoin="round" />
                    </svg>
                </div>
                <h3 class="mt-4 text-base font-bold text-slate-900">Ready for AI analysis</h3>
                <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">
                    Run an assessment to identify risk findings, technical details, an AI explanation, and analysis across all six risk dimensions.
                </p>
            </div>
        @elseif ($latestAssessment->status === 'processing')
            <div class="flex items-start gap-4 rounded-2xl border border-blue-200 bg-blue-50 p-5 sm:p-6">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                    <svg class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-80" fill="currentColor" d="M12 3a9 9 0 0 1 9 9h-3a6 6 0 0 0-6-6V3Z"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="font-bold text-blue-900">Analysis in progress</h3>
                    <p class="mt-1 text-sm leading-6 text-blue-700">The AI Risk Assessment is currently being processed.</p>
                </div>
            </div>
        @elseif ($latestAssessment->status === 'failed')
            <div class="flex items-start gap-4 rounded-2xl border border-red-200 bg-red-50 p-5 sm:p-6">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-100 font-bold text-red-700">!</div>
                <div>
                    <h3 class="font-bold text-red-900">Latest analysis failed</h3>
                    <p class="mt-1 text-sm leading-6 text-red-700">The latest AI analysis could not be completed. Check the AI model configuration and try again.</p>
                </div>
            </div>
        @elseif ($latestAssessment->status === 'completed')
            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_220px]">
                <div>
                    <div class="flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M5 5h10v8H9l-4 3v-3H5V5Z" stroke-linejoin="round" />
                            </svg>
                        </div>
                        <h3 class="font-bold text-slate-900">AI Explanation</h3>
                    </div>
                    <div class="mt-3 rounded-2xl border border-indigo-100 bg-indigo-50/40 p-5 text-sm leading-7 text-slate-700">
                        {!! nl2br(e($latestAssessment->ai_explanation ?: 'No AI explanation was provided.')) !!}
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Latest Assessment</p>
                    <div class="mt-3 flex items-end gap-2">
                        <span class="text-3xl font-bold tracking-tight text-slate-900">{{ $latestAssessment->findings->count() }}</span>
                        <span class="pb-1 text-sm font-medium text-slate-500">{{ $latestAssessment->findings->count() === 1 ? 'finding' : 'findings' }}</span>
                    </div>
                    <dl class="mt-5 space-y-3 border-t border-slate-200 pt-4 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Assessment</dt>
                            <dd class="font-semibold text-slate-800">#{{ $latestAssessment->id }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Prompt</dt>
                            <dd class="font-semibold text-slate-800">v{{ $latestAssessment->prompt_version ?? 'N/A' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">By</dt>
                            <dd class="max-w-[120px] truncate font-semibold text-slate-800" title="{{ $latestAssessment->creator?->name ?? 'System' }}">{{ $latestAssessment->creator?->name ?? 'System' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="mt-8 border-t border-slate-100 pt-7">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h3 class="font-bold text-slate-900">Identified Risks</h3>
                        <p class="mt-1 text-sm text-slate-500">Potential risks extracted directly from the User Story.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                        {{ $latestAssessment->findings->count() }} {{ $latestAssessment->findings->count() === 1 ? 'finding' : 'findings' }}
                    </span>
                </div>

                @if ($latestAssessment->findings->isEmpty())
                    <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-5 text-sm text-slate-600">
                        The AI analysis did not identify any specific risk findings.
                    </div>
                @else
                    <div class="mt-4 grid gap-4 lg:grid-cols-2">
                        @foreach ($latestAssessment->findings as $finding)
                            <article class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-slate-300 hover:shadow-sm">
                                <span class="inline-flex rounded-lg bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700">{{ $finding->type }}</span>

                                <div class="mt-4">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Risk Description</p>
                                    <p class="mt-2 text-sm leading-7 text-slate-700">{{ $finding->description }}</p>
                                </div>

                                @if ($finding->technical_details)
                                    <div class="mt-4 rounded-xl bg-slate-50 p-4">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Technical Details</p>
                                        <p class="mt-2 text-sm leading-6 text-slate-600">{{ $finding->technical_details }}</p>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
</section>
