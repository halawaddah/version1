{{-- Mitigation drafts are deliberately separate from risk score approval. --}}
<section class="mt-4 rounded-xl border border-indigo-100 bg-indigo-50/40 p-4" aria-label="Risk mitigation recommendations">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h4 class="text-sm font-bold text-slate-900">Mitigation Recommendations</h4>
            <p class="mt-1 text-xs text-slate-500">AI suggestions require independent human review; none are automatically approved.</p>
        </div>
        @if ($finding->mitigations->isNotEmpty())
            <span class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                {{ $finding->mitigations->count() }} {{ $finding->mitigations->count() === 1 ? 'draft' : 'drafts' }}
            </span>
        @endif
    </div>

    @if ($finding->mitigations->isNotEmpty())
        <ol class="mt-3 space-y-3">
            @foreach ($finding->mitigations as $mitigation)
                <li class="rounded-lg border border-slate-200 bg-white p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-500">Recommendation {{ $loop->iteration }}</span>
                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">{{ ucfirst($mitigation->status) }}</span>
                    </div>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-800">{{ $mitigation->recommendation }}</p>
                    @if ($mitigation->rationale)
                        <p class="mt-2 whitespace-pre-line text-xs leading-5 text-slate-600"><strong>Rationale:</strong> {{ $mitigation->rationale }}</p>
                    @endif
                    <p class="mt-2 text-xs text-slate-500">Source: {{ strtoupper($mitigation->source) }}</p>
                </li>
            @endforeach
        </ol>
    @else
        <p class="mt-3 text-xs text-slate-500">No mitigation recommendations generated for this risk yet.</p>
        @if (auth()->user()->hasPermission('mitigations.manage') && $displayAssessment->status === 'completed' && $displayAssessment->ai_model_config_id)
            <form method="POST" action="{{ route('risk-mitigations.store', [$userStory, $finding]) }}" class="mt-3" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                <button type="submit" :disabled="submitting" class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                    <span x-show="!submitting">Generate Mitigations</span>
                    <span x-show="submitting">Generating...</span>
                </button>
            </form>
        @endif
    @endif
</section>
