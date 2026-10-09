<aside class="rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 px-6 py-5">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M12 3v18M3 12h18" opacity=".35" />
                    <circle cx="12" cy="12" r="8" />
                </svg>
            </div>
            <div>
                <h2 class="font-bold text-slate-900">Story Details</h2>
                <p class="mt-0.5 text-xs text-slate-500">Agile source and story metadata</p>
            </div>
        </div>
    </div>

    <dl class="divide-y divide-slate-100 px-6">
        <div class="flex items-center justify-between gap-4 py-4">
            <dt class="text-sm font-medium text-slate-500">Status</dt>
            <dd>
                <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">
                    {{ $userStory->status ?? 'Unknown' }}
                </span>
            </dd>
        </div>

        <div class="py-4">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Project</dt>
            <dd class="mt-1.5 break-words text-sm font-semibold leading-6 text-slate-800">
                {{ $userStory->project?->name ?? 'Unknown' }}
            </dd>
        </div>

        <div class="flex items-start justify-between gap-4 py-4">
            <dt class="text-sm font-medium text-slate-500">Sprint</dt>
            <dd class="max-w-[190px] text-right text-sm font-semibold leading-5 text-slate-800">
                {{ $userStory->sprint ?? 'No Sprint' }}
            </dd>
        </div>

        <div class="flex items-center justify-between gap-4 py-4">
            <dt class="text-sm font-medium text-slate-500">Platform</dt>
            <dd class="text-sm font-semibold capitalize text-slate-800">
                {{ $userStory->integration?->provider ?? 'Unknown' }}
            </dd>
        </div>

        <div class="flex items-start justify-between gap-4 py-4">
            <dt class="text-sm font-medium text-slate-500">Integration</dt>
            <dd class="max-w-[190px] text-right text-sm font-semibold leading-5 text-slate-800">
                {{ $userStory->integration?->name ?? 'Unknown' }}
            </dd>
        </div>

        <div class="grid grid-cols-2 gap-4 py-4">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">External ID</dt>
                <dd class="mt-1 font-mono text-sm font-semibold text-slate-800">{{ $userStory->external_id ?? 'N/A' }}</dd>
            </div>
            <div class="border-l border-slate-100 pl-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Reference</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800">#{{ $userStory->external_ref ?? 'N/A' }}</dd>
            </div>
        </div>
    </dl>

    <div class="border-t border-slate-100 bg-slate-50/70 px-6 py-4">
        <div class="flex items-center gap-2 text-xs text-slate-500">
            <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <path d="M15.5 7A6 6 0 1 0 16 11" stroke-linecap="round" />
                <path d="M13 4.5h3v3" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span>
                Synced {{ ($userStory->received_at ?? $userStory->updated_at)?->diffForHumans() ?? 'recently' }}
            </span>
        </div>
    </div>
</aside>
