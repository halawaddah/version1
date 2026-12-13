{{-- Mitigation drafts are deliberately separate from risk score approval. --}}
<section class="mt-4 rounded-xl border border-indigo-100 bg-indigo-50/40 p-4" aria-label="Risk mitigation recommendations">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h4 class="text-sm font-bold text-slate-900">Mitigation Recommendations</h4>
            <p class="mt-1 text-xs text-slate-500">AI suggestions require independent human review; none are automatically approved.</p>
        </div>
        @if ($finding->mitigations->isNotEmpty())
            <span class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                {{ $finding->mitigations->count() }} {{ $finding->mitigations->count() === 1 ? 'recommendation' : 'recommendations' }}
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
                    @if ($mitigation->reviewed_at)
                        <p class="mt-1 text-xs text-emerald-700">Approved {{ $mitigation->reviewed_at->format('Y-m-d H:i') }}</p>
                    @endif
                    @if (auth()->user()->hasPermission('mitigations.manage'))
                        <details class="mt-3 border-t border-slate-100 pt-3">
                            <summary class="cursor-pointer text-xs font-semibold text-indigo-700">Edit recommendation</summary>
                            <form method="POST" action="{{ route('risk-mitigations.review.update', [$userStory, $finding, $mitigation]) }}" class="mt-2 space-y-2">
                                @csrf
                                @method('PATCH')
                                <label class="block text-xs font-medium text-slate-700">Recommendation
                                    <textarea name="recommendation" rows="3" minlength="10" maxlength="5000" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm">{{ $mitigation->recommendation }}</textarea>
                                </label>
                                <label class="block text-xs font-medium text-slate-700">Rationale
                                    <textarea name="rationale" rows="2" maxlength="5000" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">{{ $mitigation->rationale }}</textarea>
                                </label>
                                <label class="block text-xs font-medium text-slate-700">Reason for revision
                                    <textarea name="reason" rows="2" minlength="10" maxlength="2000" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea>
                                </label>
                                <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white">Save revision</button>
                            </form>
                        </details>
                    @endif
                    @if (auth()->user()->hasPermission('mitigations.approve') && $mitigation->status === 'pending')
                        @if ($mitigation->audits->contains(fn ($audit) => $audit->action === 'updated' && $audit->user_id === auth()->id()))
                            <p class="mt-2 text-xs text-amber-700">You edited this recommendation and cannot approve it.</p>
                        @else
                            <form method="POST" action="{{ route('risk-mitigations.review.approve', [$userStory, $finding, $mitigation]) }}" class="mt-3 space-y-2">
                                @csrf
                                <label class="block text-xs font-medium text-slate-700">Approval reason
                                    <textarea name="reason" rows="2" minlength="10" maxlength="2000" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea>
                                </label>
                                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white">Approve recommendation</button>
                            </form>
                        @endif
                    @endif
                    {{-- Execution progress is separate from the recommendation's review status. --}}
                    @if ($mitigation->execution)
                        <div class="mt-3 rounded-lg border border-sky-200 bg-sky-50 p-3">
                            <p class="text-xs font-semibold text-sky-900">Execution: {{ ucwords(str_replace('_', ' ', $mitigation->execution->status)) }}</p>
                            @if ($mitigation->status !== 'approved')
                                <p class="mt-1 text-xs text-amber-700">Tracking is on hold: this recommendation is no longer approved.</p>
                            @endif
                            @if (auth()->user()->hasPermission('mitigations.execute') && $mitigation->status === 'approved')
                                <form method="POST" action="{{ route('risk-mitigations.execution.update', [$userStory, $finding, $mitigation]) }}" class="mt-2 space-y-2">
                                    @csrf
                                    @method('PATCH')
                                    <label class="block text-xs font-medium text-slate-700">Execution status
                                        <select name="status" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                                            @foreach (['not_started' => 'Not Started', 'in_progress' => 'In Progress', 'blocked' => 'Blocked', 'completed' => 'Completed'] as $value => $label)
                                                <option value="{{ $value }}" @selected($mitigation->execution->status === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="block text-xs font-medium text-slate-700">Reason for status change
                                        <textarea name="reason" minlength="10" maxlength="2000" rows="2" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea>
                                    </label>
                                    <button type="submit" class="rounded-lg bg-sky-700 px-3 py-2 text-xs font-semibold text-white">Update execution</button>
                                </form>
                            @endif
                            @if ($mitigation->execution->audits->isNotEmpty())
                                <details class="mt-2 border-t border-sky-200 pt-2">
                                    <summary class="cursor-pointer text-xs font-semibold text-sky-800">Execution history ({{ $mitigation->execution->audits->count() }})</summary>
                                    <ol class="mt-2 space-y-1 text-xs text-slate-600">
                                        @foreach ($mitigation->execution->audits as $executionAudit)
                                            <li>{{ $executionAudit->old_status ? ucwords(str_replace('_', ' ', $executionAudit->old_status)) : 'Activated' }} → {{ ucwords(str_replace('_', ' ', $executionAudit->new_status)) }} by {{ $executionAudit->actor?->name ?? 'Former user' }} · {{ $executionAudit->created_at->format('Y-m-d H:i') }} — {{ $executionAudit->reason }}</li>
                                        @endforeach
                                    </ol>
                                </details>
                            @endif
                        </div>
                    @elseif ($mitigation->status === 'approved' && auth()->user()->hasPermission('mitigations.execute'))
                        <form method="POST" action="{{ route('risk-mitigations.execution.activate', [$userStory, $finding, $mitigation]) }}" class="mt-3 space-y-2 rounded-lg border border-sky-200 bg-sky-50 p-3">
                            @csrf
                            <label class="block text-xs font-medium text-slate-700">Reason for starting execution tracking
                                <textarea name="reason" minlength="10" maxlength="2000" rows="2" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea>
                            </label>
                            <button type="submit" class="rounded-lg bg-sky-700 px-3 py-2 text-xs font-semibold text-white">Activate Execution Tracking</button>
                        </form>
                    @endif
                    @if ($mitigation->audits->isNotEmpty())
                        <details class="mt-3 border-t border-slate-100 pt-2">
                            <summary class="cursor-pointer text-xs font-semibold text-slate-600">Review history ({{ $mitigation->audits->count() }})</summary>
                            <ol class="mt-2 space-y-1 text-xs text-slate-600">
                                @foreach ($mitigation->audits as $audit)
                                    <li>{{ ucfirst($audit->action) }} by {{ $audit->actor?->name ?? 'Former user' }} · {{ $audit->created_at->format('Y-m-d H:i') }} — {{ $audit->reason }}</li>
                                @endforeach
                            </ol>
                        </details>
                    @endif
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
