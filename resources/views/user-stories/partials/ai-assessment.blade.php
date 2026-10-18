<section x-data="{ modelPickerOpen: false, selectedModelId: null, selectedPromptId: null, submitting: false }" @keydown.escape.window="if (!submitting) modelPickerOpen = false" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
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
                        @if ($displayAssessment)
                            @if ($displayAssessment->status === 'completed')
                                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-bold text-emerald-700">Completed</span>
                            @elseif ($displayAssessment->status === 'processing')
                                <span class="rounded-full bg-blue-100 px-2.5 py-1 text-[11px] font-bold text-blue-700">Processing</span>
                            @elseif ($displayAssessment->status === 'failed')
                                <span class="rounded-full bg-red-100 px-2.5 py-1 text-[11px] font-bold text-red-700">Failed</span>
                            @endif
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-slate-500">Identify potential risks and evaluate the six predefined Sprint 2 dimensions.</p>
                </div>
            </div>
            @if (auth()->user()->hasPermission('risk-assessments.run'))
                <button type="button"
                        @click="selectedModelId = null; selectedPromptId = null; modelPickerOpen = true"
                        class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 sm:w-auto">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M10 3v14M3 10h14" stroke-linecap="round" />
                    </svg>
                    {{ $latestAssessment ? 'Run New Analysis' : 'Analyze Risk' }}
                </button>
            @endif
        </div>
    </div>
    @if ($isHistoricalView)
        <div class="mx-6 mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm sm:mx-7">
            <div class="text-indigo-900">
                <span class="font-bold">Viewing saved assessment #{{ $displayAssessment->id }}</span>
                <span class="ml-2 text-indigo-700">This is not the latest assessment.</span>
            </div>
            <x-back-link href="{{ route('user-stories.show', $userStory) }}" label="Latest Assessment" />
        </div>
    @endif
    <div class="p-6 sm:p-7">
        @if (! $displayAssessment)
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
        @elseif ($displayAssessment->status === 'processing')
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
        @elseif ($displayAssessment->status === 'failed')
            <div class="flex items-start gap-4 rounded-2xl border border-red-200 bg-red-50 p-5 sm:p-6">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-100 font-bold text-red-700">!</div>
                <div>
                    <h3 class="font-bold text-red-900">Selected analysis failed</h3>
                    <p class="mt-1 text-sm leading-6 text-red-700">This AI analysis could not be completed. Check the AI model configuration and try again.</p>
                </div>
            </div>
        @elseif ($displayAssessment->status === 'completed')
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
                        {!! nl2br(e($displayAssessment->ai_explanation ?: 'No AI explanation was provided.')) !!}
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Displayed Assessment</p>
                    <div class="mt-3 flex items-end gap-2">
                        <span class="text-3xl font-bold tracking-tight text-slate-900">{{ $displayAssessment->findings->count() }}</span>
                        <span class="pb-1 text-sm font-medium text-slate-500">{{ $displayAssessment->findings->count() === 1 ? 'finding' : 'findings' }}</span>
                    </div>
                    <dl class="mt-5 space-y-3 border-t border-slate-200 pt-4 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Assessment</dt>
                            <dd class="font-semibold text-slate-800">#{{ $displayAssessment->id }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Prompt</dt>
                            <dd class="text-right font-semibold text-slate-800">{{ $displayAssessment->promptTemplateVersion?->promptTemplate?->name ?? 'Unavailable' }} · v{{ $displayAssessment->prompt_version ?? 'N/A' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">AI Model</dt>
                            <dd class="text-right font-semibold text-slate-800">{{ $displayAssessment->aiModelConfig?->name ?? 'Unavailable' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">By</dt>
                            <dd class="max-w-[120px] truncate font-semibold text-slate-800" title="{{ $displayAssessment->creator?->name ?? 'System' }}">{{ $displayAssessment->creator?->name ?? 'System' }}</dd>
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
                        {{ $displayAssessment->findings->count() }} {{ $displayAssessment->findings->count() === 1 ? 'finding' : 'findings' }}
                    </span>
                </div>
                @if ($displayAssessment->findings->isEmpty())
                    <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-5 text-sm text-slate-600">
                        The AI analysis did not identify any specific risk findings.
                    </div>
                @else
                    <div class="mt-4 grid gap-4 lg:grid-cols-2">
                        @foreach ($displayAssessment->findings as $finding)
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

    @if (auth()->user()->hasPermission('risk-assessments.run'))
        {{-- Model selection before starting a new assessment --}}
        <div x-cloak x-show="modelPickerOpen" x-transition.opacity
             role="dialog" aria-modal="true" aria-labelledby="ai-model-picker-title"
             class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/60" @click="if (!submitting) modelPickerOpen = false"></div>
            <div class="relative z-10 w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl"
                 @click.stop>
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-5">
                    <div>
                        <h3 id="ai-model-picker-title" class="text-lg font-bold text-slate-900">Select AI Model &amp; Prompt Template</h3>
                        <p class="mt-1 text-sm text-slate-500">Choose an active AI model and prompt template. The latest version of the selected template will be used.</p>
                    </div>
                    <button type="button" aria-label="Close" @click="modelPickerOpen = false" :disabled="submitting"
                            class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 disabled:opacity-50">✕</button>
                </div>
                <form method="POST" action="{{ route('risk-assessments.store', $userStory) }}"
                      @submit="if (submitting || !selectedModelId || !selectedPromptId) { $event.preventDefault(); return; } submitting = true">
                    @csrf
                    <div class="max-h-[60vh] space-y-3 overflow-y-auto px-6 py-5">
                        @forelse ($aiModels as $aiModel)
                            <label class="flex items-center gap-3 rounded-xl border p-4 transition
                                          {{ $aiModel->is_active ? 'cursor-pointer border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/50' : 'cursor-not-allowed border-slate-100 bg-slate-50 opacity-45' }}">
                                <input type="radio" name="ai_model_config_id" value="{{ $aiModel->id }}"
                                       x-model="selectedModelId" {{ $aiModel->is_active ? 'required' : 'disabled' }}
                                       class="h-4 w-4 border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold text-slate-900">{{ $aiModel->name }}</span>
                                    <span class="block break-words text-xs text-slate-500">{{ $aiModel->provider }} · {{ $aiModel->model }}</span>
                                </span>
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $aiModel->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">
                                    {{ $aiModel->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </label>
                        @empty
                            <p class="rounded-xl bg-slate-50 p-5 text-sm text-slate-600">No AI models are configured yet. Contact an administrator.</p>
                        @endforelse
                        <div class="mt-5 border-t border-slate-200 pt-5">
                            <h4 class="mb-3 text-sm font-bold text-slate-900">Prompt Template</h4>
                            @forelse ($promptTemplates as $promptTemplate)
                                @php $available = $promptTemplate->is_active && $promptTemplate->latestVersion !== null; @endphp
                                <label class="mb-3 flex items-center gap-3 rounded-xl border p-4 transition {{ $available ? 'cursor-pointer border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/50' : 'cursor-not-allowed border-slate-100 bg-slate-50 opacity-45' }}">
                                    <input type="radio" name="prompt_template_id" value="{{ $promptTemplate->id }}"
                                           x-model="selectedPromptId" {{ $available ? 'required' : 'disabled' }}
                                           class="h-4 w-4 border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-semibold text-slate-900">{{ $promptTemplate->name }}</span>
                                        <span class="block text-xs text-slate-500">{{ $promptTemplate->latestVersion ? 'Version '.$promptTemplate->latestVersion->version : 'No versions available' }}</span>
                                    </span>
                                    <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $available ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">{{ $available ? 'Available' : 'Unavailable' }}</span>
                                </label>
                            @empty
                                <p class="rounded-xl bg-slate-50 p-5 text-sm text-slate-600">No prompt templates are configured yet. Contact an administrator.</p>
                            @endforelse
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-slate-100 px-6 py-4">
                        <button type="button" @click="modelPickerOpen = false" :disabled="submitting"
                                class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50">Cancel</button>
                        <button type="submit" :disabled="!selectedModelId || !selectedPromptId || submitting"
                                class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                            <span x-show="!submitting">Analyze Risk</span>
                            <span x-show="submitting">Analyzing...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</section>
