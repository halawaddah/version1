<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold text-gray-800">Risk Dashboard &amp; Matrix</h2>
            <p class="mt-1 text-sm text-gray-500">Latest completed assessment per user story. Historic versions are not counted twice.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <form method="GET" action="{{ route('risk-dashboard.index') }}" class="rounded-xl border bg-white p-5 shadow-sm">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="project" class="block text-sm font-medium">Project</label>
                        <select id="project" name="project" class="mt-1 w-full rounded-md border-gray-300">
                            <option value="">All projects</option>
                            @foreach($projects as $project)
                                <option value="{{ $project->id }}" @selected((string)($filters['project'] ?? '') === (string)$project->id)>{{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="severity" class="block text-sm font-medium">Severity</label>
                        <select id="severity" name="severity" class="mt-1 w-full rounded-md border-gray-300">
                            <option value="">All severities</option>
                            @foreach(['Low','Medium','High','Critical','Unscored'] as $value)
                                <option value="{{ $value }}" @selected(($filters['severity'] ?? '') === $value)>{{ $value }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="review_status" class="block text-sm font-medium">Finding review</label>
                        <select id="review_status" name="review_status" class="mt-1 w-full rounded-md border-gray-300">
                            <option value="">All review statuses</option>
                            @foreach(['pending' => 'Pending', 'approved' => 'Approved'] as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['review_status'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-4">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Apply filters</button>
                    <a href="{{ route('risk-dashboard.index') }}" class="text-sm text-indigo-700 underline">Reset</a>
                </div>
            </form>

            <section aria-label="Risk summary" class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
                <div class="rounded-lg bg-white p-4 shadow-sm"><p class="text-sm text-gray-600">Total findings</p><p class="text-2xl font-bold">{{ $totalFindings }}</p></div>
                @foreach($severityCounts as $severity => $count)
                    <div class="rounded-lg bg-white p-4 shadow-sm"><p class="text-sm text-gray-600">{{ $severity }}</p><p class="text-2xl font-bold">{{ $count }}</p></div>
                @endforeach
            </section>

            <section class="rounded-xl border bg-white p-5 shadow-sm">
                <h3 class="text-lg font-semibold">Probability × Impact Risk Matrix (5×5)</h3>
                <p class="mt-1 text-sm text-gray-600">Each cell shows the count of scored findings. Unscored findings are excluded from the matrix and shown separately above.</p>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[520px] border-collapse text-center text-sm">
                        <caption class="sr-only">Risk finding counts by probability and impact</caption>
                        <thead><tr><th scope="col" class="border p-3">Probability / Impact</th>
                            @for($impact = 1; $impact <= 5; $impact++)
                                <th scope="col" class="border p-3">{{ $impact }}</th>
                            @endfor
                        </tr></thead>
                        <tbody>
                            @for($probability = 5; $probability >= 1; $probability--)
                                <tr><th scope="row" class="border bg-gray-50 p-3">{{ $probability }}</th>
                                @for($impact = 1; $impact <= 5; $impact++)
                                    @php
                                        $score = $probability * $impact;
                                        $shade = $score <= 4 ? 'bg-green-100' : ($score <= 9 ? 'bg-yellow-100' : ($score <= 16 ? 'bg-orange-100' : 'bg-red-100'));
                                    @endphp
                                    <td class="border p-3 font-semibold {{ $shade }}" title="Score {{ $score }}">
                                        <a href="{{ route('risk-dashboard.index', array_merge(collect($filters)->except(['matrix_probability', 'matrix_impact'])->all(), ['matrix_probability' => $probability, 'matrix_impact' => $impact])) }}"
                                           class="inline-flex min-h-9 min-w-9 items-center justify-center rounded underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-700 {{ ($selectedMatrixCell['probability'] ?? null) === $probability && ($selectedMatrixCell['impact'] ?? null) === $impact ? 'ring-2 ring-indigo-700' : '' }}"
                                           aria-label="View risks with probability {{ $probability }} and impact {{ $impact }}">
                                            {{ $matrix[$probability][$impact] }}
                                        </a>
                                    </td>
                                @endfor
                                </tr>
                            @endfor
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-xs text-gray-600">Severity bands: Low 1–4 · Medium 5–9 · High 10–16 · Critical 17–25.</p>
            </section>

            @if($selectedMatrixCell !== null)
                <section id="matrix-details" aria-label="Selected matrix cell risk details" class="rounded-xl border border-indigo-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold">Matrix Risk Details</h3>
                            <p class="mt-1 text-sm text-gray-600">
                                Probability {{ $selectedMatrixCell['probability'] }} × Impact {{ $selectedMatrixCell['impact'] }}
                                = {{ $selectedMatrixCell['probability'] * $selectedMatrixCell['impact'] }}
                                — {{ $selectedCellFindings->count() }} matching risk(s)
                            </p>
                        </div>
                        <a class="text-sm text-indigo-700 underline" href="{{ route('risk-dashboard.index', collect($filters)->except(['matrix_probability', 'matrix_impact'])->all()) }}">Clear cell selection</a>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y text-left text-sm">
                            <thead class="bg-gray-50"><tr>
                                <th scope="col" class="px-3 py-2">Project</th>
                                <th scope="col" class="px-3 py-2">User Story</th>
                                <th scope="col" class="px-3 py-2">Risk Finding</th>
                                <th scope="col" class="px-3 py-2">Description</th>
                                <th scope="col" class="px-3 py-2">P</th>
                                <th scope="col" class="px-3 py-2">I</th>
                                <th scope="col" class="px-3 py-2">Score</th>
                                <th scope="col" class="px-3 py-2">Severity</th>
                                <th scope="col" class="px-3 py-2">Review</th>
                                <th scope="col" class="px-3 py-2">Story Priority</th>
                            </tr></thead>
                            <tbody class="divide-y">
                                @forelse($selectedCellFindings as $finding)
                                    <tr>
                                        <td class="px-3 py-2">{{ $finding['project']?->name ?? '—' }}</td>
                                        <td class="px-3 py-2">
                                            @if($finding['story'])
                                                <a class="text-indigo-700 underline" href="{{ route('user-stories.show', $finding['story']) }}">{{ $finding['story']->subject }}</a>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">{{ $finding['type'] }}</td>
                                        <td class="px-3 py-2">{{ $finding['description'] }}</td>
                                        <td class="px-3 py-2">{{ $finding['probability'] }}</td>
                                        <td class="px-3 py-2">{{ $finding['impact'] }}</td>
                                        <td class="px-3 py-2">{{ $finding['score'] }}</td>
                                        <td class="px-3 py-2">{{ $finding['severity'] }}</td>
                                        <td class="px-3 py-2">{{ ucfirst($finding['review_status'] ?? 'Unknown') }}</td>
                                        <td class="px-3 py-2">{{ $finding['story_priority']['priority'] ?? 'Unscored' }} ({{ $finding['story_priority']['score'] ?? '—' }})</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="10" class="p-4 text-center text-gray-500">No risks in this matrix cell for the selected filters.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            <section id="story-risk-priority" class="rounded-xl border bg-white p-5 shadow-sm" aria-label="User Story risk priorities">
                <h3 class="text-lg font-semibold">User Story Risk Priority (US-35 / US-39)</h3>
                <p class="mt-1 text-sm text-gray-600">Each story is prioritized by its highest valid Risk Score from its latest completed assessment (maximum risk rule). This is a risk-based indicator, not a manually assigned Scrum backlog priority. Unscored findings are not treated as Low risk. Project filter applies; severity and review filters do not alter the overall story priority.</p>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y text-left text-sm">
                        <thead class="bg-gray-50"><tr>
                            <th scope="col" class="px-3 py-2">Project</th>
                            <th scope="col" class="px-3 py-2">User Story</th>
                            <th scope="col" class="px-3 py-2">Highest Risk Score</th>
                            <th scope="col" class="px-3 py-2">Story Risk Priority</th>
                            <th scope="col" class="px-3 py-2">Scored / Total Risks</th>
                            <th scope="col" class="px-3 py-2">Unscored Risks</th>
                        </tr></thead>
                        <tbody class="divide-y">
                            @forelse($storyPriorities as $priority)
                                <tr>
                                    <td class="px-3 py-2">{{ $priority['project']?->name ?? '—' }}</td>
                                    <td class="px-3 py-2">
                                        <a class="text-indigo-700 underline" href="{{ route('user-stories.show', $priority['story']) }}">{{ $priority['story']->subject }}</a>
                                    </td>
                                    <td class="px-3 py-2">{{ $priority['score'] ?? '—' }}</td>
                                    <td class="px-3 py-2 font-semibold">{{ $priority['priority'] }}</td>
                                    <td class="px-3 py-2">{{ $priority['scored_findings'] }} / {{ $priority['total_findings'] }}</td>
                                    <td class="px-3 py-2">{{ $priority['unscored_findings'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="p-4 text-center text-gray-500">No assessed user stories with risk findings in this project scope.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-xl border bg-white p-5 shadow-sm">
                <h3 class="text-lg font-semibold">Review status</h3>
                <p class="mt-2 text-sm">Pending: <strong>{{ $reviewCounts['pending'] }}</strong> · Approved: <strong>{{ $reviewCounts['approved'] }}</strong></p>
            </section>

            <section class="rounded-xl border bg-white p-5 shadow-sm">
                <h3 class="text-lg font-semibold">Risk findings</h3>
                @if($resultsLimited)
                    <p class="mt-2 text-sm text-amber-700">Showing the first 100 findings. Counts and matrix include all filtered findings.</p>
                @endif
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y text-left text-sm">
                        <thead><tr class="bg-gray-50">
                            <th scope="col" class="px-3 py-2">Project</th>
                            <th scope="col" class="px-3 py-2">Story</th>
                            <th scope="col" class="px-3 py-2">Risk</th>
                            <th scope="col" class="px-3 py-2">P</th>
                            <th scope="col" class="px-3 py-2">I</th>
                            <th scope="col" class="px-3 py-2">Score</th>
                            <th scope="col" class="px-3 py-2">Severity</th>
                            <th scope="col" class="px-3 py-2">Review</th>
                            <th scope="col" class="px-3 py-2">Story Priority</th>
                        </tr></thead>
                        <tbody class="divide-y">
                        @forelse($findings as $finding)
                            <tr>
                                <td class="px-3 py-2">{{ $finding['project']?->name ?? '—' }}</td>
                                <td class="px-3 py-2">
                                    @if($finding['story'])
                                        <a class="text-indigo-700 underline" href="{{ route('user-stories.show', $finding['story']) }}">{{ $finding['story']->subject }}</a>
                                    @endif
                                </td>
                                <td class="px-3 py-2">{{ $finding['type'] }}</td>
                                <td class="px-3 py-2">{{ $finding['probability'] ?? '—' }}</td>
                                <td class="px-3 py-2">{{ $finding['impact'] ?? '—' }}</td>
                                <td class="px-3 py-2">{{ $finding['score'] ?? '—' }}</td>
                                <td class="px-3 py-2">{{ $finding['severity'] }}</td>
                                <td class="px-3 py-2">{{ ucfirst($finding['review_status'] ?? 'Unknown') }}</td>
                                <td class="px-3 py-2">{{ $finding['story_priority']['priority'] ?? 'Unscored' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="p-5 text-center text-gray-500">No matching risk findings.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
