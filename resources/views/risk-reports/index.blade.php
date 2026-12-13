<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold text-gray-800">Risk Reports</h2>
            <p class="mt-1 text-sm text-gray-500">Latest completed assessment per user story. Each mitigation appears on its own row.</p>
        </div>
    </x-slot>
    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <form method="GET" action="{{ route('risk-reports.index') }}" class="rounded-xl border bg-white p-5 shadow-sm">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div><label for="project" class="block text-sm font-medium">Project</label>
                        <select id="project" name="project" class="mt-1 w-full rounded-md border-gray-300"><option value="">All projects</option>
                            @foreach($projects as $project)<option value="{{ $project->id }}" @selected((string)($filters['project'] ?? '') === (string)$project->id)>{{ $project->name }}</option>@endforeach
                        </select>
                    </div>
                    <div><label for="severity" class="block text-sm font-medium">Severity</label>
                        <select id="severity" name="severity" class="mt-1 w-full rounded-md border-gray-300"><option value="">All severities</option>
                            @foreach(['Low','Medium','High','Critical','Unscored'] as $value)<option value="{{ $value }}" @selected(($filters['severity'] ?? '') === $value)>{{ $value }}</option>@endforeach
                        </select>
                    </div>
                    <div><label for="review_status" class="block text-sm font-medium">Finding review</label>
                        <select id="review_status" name="review_status" class="mt-1 w-full rounded-md border-gray-300"><option value="">All statuses</option>
                            @foreach(['pending','approved'] as $value)<option value="{{ $value }}" @selected(($filters['review_status'] ?? '') === $value)>{{ ucfirst($value) }}</option>@endforeach
                        </select>
                    </div>
                    <div><label for="mitigation_status" class="block text-sm font-medium">Mitigation status</label>
                        <select id="mitigation_status" name="mitigation_status" class="mt-1 w-full rounded-md border-gray-300"><option value="">All statuses</option>
                            @foreach(['none','draft','pending','approved'] as $value)<option value="{{ $value }}" @selected(($filters['mitigation_status'] ?? '') === $value)>{{ ucfirst($value) }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-4">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Apply filters</button>
                    <a href="{{ route('risk-reports.index') }}" class="text-sm text-indigo-700 underline">Reset</a>
                    <a href="{{ route('risk-reports.export', $filters) }}" class="rounded-lg border border-indigo-300 px-4 py-2 text-sm font-semibold text-indigo-700">Download CSV</a>
                    <a href="{{ route('risk-reports.export.pdf', $filters) }}" class="rounded-lg border border-indigo-300 px-4 py-2 text-sm font-semibold text-indigo-700">Download PDF</a>
                    <a href="{{ route('risk-reports.export.excel', $filters) }}" class="rounded-lg border border-indigo-300 px-4 py-2 text-sm font-semibold text-indigo-700">Download Excel</a>
                </div>
            </form>
            <section class="rounded-xl border bg-white p-5 shadow-sm">
                <h3 class="text-lg font-semibold">Risk and mitigation report</h3>
                <p class="mt-2 text-sm text-gray-600">{{ $totalRows }} report rows. Findings with several mitigations appear multiple times.</p>
                @if($resultsLimited)<p class="mt-2 text-sm text-amber-700">Showing the first 100 rows. CSV, PDF, and Excel export include all matching rows.</p>@endif
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y text-left text-sm">
                        <thead class="bg-gray-50"><tr>
                            <th class="px-3 py-2">Project</th><th class="px-3 py-2">User story</th><th class="px-3 py-2">Risk</th>
                            <th class="px-3 py-2">P / I</th><th class="px-3 py-2">Score</th><th class="px-3 py-2">Severity</th>
                            <th class="px-3 py-2">Risk review</th><th class="px-3 py-2">Recommendation</th><th class="px-3 py-2">Mitigation status</th>
                        </tr></thead>
                        <tbody class="divide-y">
                            @forelse($rows as $row)
                                <tr>
                                    <td class="px-3 py-2">{{ $row['project'] }}</td>
                                    <td class="px-3 py-2">{{ $row['story_subject'] }}</td>
                                    <td class="px-3 py-2">{{ $row['risk_type'] }}</td>
                                    <td class="px-3 py-2">{{ $row['probability'] === '' ? '—' : $row['probability'] }} / {{ $row['impact'] === '' ? '—' : $row['impact'] }}</td>
                                    <td class="px-3 py-2">{{ $row['risk_score'] === '' ? '—' : $row['risk_score'] }}</td>
                                    <td class="px-3 py-2">{{ $row['severity'] }}</td>
                                    <td class="px-3 py-2">{{ ucfirst($row['finding_review_status'] ?? 'unknown') }}</td>
                                    <td class="px-3 py-2">{{ $row['recommendation'] ?: '—' }}</td>
                                    <td class="px-3 py-2">{{ ucfirst($row['mitigation_status']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="p-5 text-center text-gray-500">No matching risk reports.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
