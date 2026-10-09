<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 px-6 py-5 sm:px-7">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M8 6h8M8 10h8M8 14h5" stroke-linecap="round" />
                    <path d="M6 3h12a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-slate-900">Story Description</h2>
                <p class="mt-0.5 text-sm text-slate-500">Requirement synchronized from the connected Agile platform.</p>
            </div>
        </div>
    </div>

    <div class="px-6 py-6 sm:px-7">
        @if ($userStory->description)
            <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-5 text-sm leading-7 text-slate-700 sm:p-6">
                {!! nl2br(e($userStory->description)) !!}
            </div>
        @else
            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center">
                <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-white text-slate-400 shadow-sm">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M8 7h8M8 11h5" stroke-linecap="round" />
                        <path d="M6 3h12a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                    </svg>
                </div>
                <p class="mt-3 text-sm font-medium text-slate-600">No description is available for this User Story.</p>
            </div>
        @endif
    </div>
</section>
