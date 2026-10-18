@if ($assessmentHistory->count() > 1)
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Assessment History</h2>
                <p class="mt-1 text-sm text-slate-500">Previous AI analyses performed for this User Story.</p>
            </div>
            <a href="{{ route('risk-assessments.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-indigo-600 transition hover:text-indigo-700">
                View All Assessments
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m8 5 5 5-5 5" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Assessment</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Prompt Template / Version</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">AI Provider</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Initiated By</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Date</th>
                        <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($assessmentHistory as $assessment)
                        <tr class="transition hover:bg-slate-50/80 {{ $displayAssessment?->id === $assessment->id ? 'bg-indigo-50/50' : '' }}">
                            <td class="whitespace-nowrap px-6 py-4 text-sm font-bold text-slate-900">
                                #{{ $assessment->id }}
                                @if ($latestAssessment && $assessment->id === $latestAssessment->id)
                                    <span class="ml-2 rounded-full bg-indigo-50 px-2 py-1 text-[10px] font-bold uppercase tracking-wide text-indigo-700">Latest</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                @if ($assessment->status === 'completed')
                                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">Completed</span>
                                @elseif ($assessment->status === 'failed')
                                    <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Failed</span>
                                @elseif ($assessment->status === 'processing')
                                    <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">Processing</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ ucfirst($assessment->status) }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600">
                                <span class="block font-semibold text-slate-800">{{ $assessment->promptTemplateVersion?->promptTemplate?->name ?? 'Unavailable' }}</span>
                                <span class="text-xs text-slate-500">Version {{ $assessment->prompt_version ?? 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600">{{ match($assessment->aiModelConfig?->provider) {
    'gemini' => 'Gemini',
    'openai' => 'OpenAI',
    default => $assessment->aiModelConfig?->provider
        ? ucfirst($assessment->aiModelConfig->provider)
        : '—',
} }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">{{ $assessment->creator?->name ?? 'System' }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">{{ ($assessment->analyzed_at ?? $assessment->created_at)?->format('M d, Y H:i') }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                @if ($displayAssessment?->id === $assessment->id)
                                    <span class="text-xs font-semibold text-indigo-700">Viewing</span>
                                @else
                                    <a href="{{ route('user-stories.show', ['userStory' => $userStory, 'assessment' => $assessment->id]) }}" class="inline-flex rounded-lg border border-indigo-200 px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50">View Results</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
