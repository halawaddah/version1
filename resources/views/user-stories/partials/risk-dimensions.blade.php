@if ($latestAssessment && $latestAssessment->status === 'completed')
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Risk Dimensions</h2>
                <p class="mt-1 text-sm text-slate-500">AI analysis across the six predefined Sprint 2 risk dimensions.</p>
            </div>
            <span class="inline-flex w-fit rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700">6 dimensions</span>
        </div>

        <div class="grid gap-4 p-6 md:grid-cols-2 sm:p-7">
            @foreach ($dimensionLabels as $key => $label)
                @php($dimensionResult = $dimensionResults->get($key))

                <article class="group rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-200 hover:shadow-sm">
                    <div class="flex items-start gap-4">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-sm font-bold text-indigo-700 transition group-hover:bg-indigo-100">
                            {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-slate-900">{{ $label }}</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">
                                {{ $dimensionResult?->analysis ?? 'The AI response did not provide an analysis for this dimension.' }}
                            </p>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif
