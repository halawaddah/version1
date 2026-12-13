<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 28px 35px; }
        body { font-family: "DejaVu Sans", sans-serif; color: #192536; font-size: 9px; }
        h1 { font-size: 18px; margin-bottom: 3px; }
        h2 { font-size: 11px; margin: 0 0 7px 0; color: #233c63; }
        .sub { color: #677487; margin-bottom: 14px; }
        .record { page-break-inside: avoid; margin-bottom: 12px; border: 1px solid #cbd5e1; padding: 9px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th { width: 21%; background-color: #f0f4fa; text-align: left; font-weight: bold; }
        td, th { border: 1px solid #e2e8f0; padding: 5px; vertical-align: top; overflow-wrap: break-word; word-wrap: break-word; }
        .empty { margin-top: 25px; color: #68758a; }
        .score { font-weight: bold; }
    </style>
</head>
<body>
<h1>Risk Assessment Report</h1>
<p class="sub">Latest completed assessment per User Story | {{ count($rows) }} matching report rows</p>
@if(count($rows) === 0)
    <p class="empty">No matching risk reports.</p>
@endif
@foreach($rows as $row)
    <div class="record">
        <h2>Risk Finding #{{ $row['finding_id'] }} — {{ $row['severity'] }}</h2>
        <table>
            <tr><th>Project</th><td>{{ $row['project'] }}</td><th>User Story ID</th><td>{{ $row['story_id'] }}</td></tr>
            <tr><th>User Story</th><td colspan="3">{{ $row['story_subject'] }}</td></tr>
            <tr><th>Assessment ID</th><td>{{ $row['assessment_id'] }}</td><th>Finding review</th><td>{{ $row['finding_review_status'] }}</td></tr>
            <tr><th>Risk type</th><td colspan="3">{{ $row['risk_type'] }}</td></tr>
            <tr><th>Risk description</th><td colspan="3">{{ $row['risk_description'] }}</td></tr>
            <tr><th>Probability</th><td>{{ $row['probability'] === '' ? '—' : $row['probability'] }}</td><th>Impact</th><td>{{ $row['impact'] === '' ? '—' : $row['impact'] }}</td></tr>
            <tr><th>Risk score</th><td>{{ $row['risk_score'] === '' ? '—' : $row['risk_score'] }}</td><th>Severity</th><td>{{ $row['severity'] }}</td></tr>
            <tr><th>Mitigation ID</th><td>{{ $row['mitigation_id'] === '' ? '—' : $row['mitigation_id'] }}</td><th>Mitigation status</th><td>{{ $row['mitigation_status'] }}</td></tr>
            <tr><th>Recommendation</th><td colspan="3">{{ $row['recommendation'] ?: '—' }}</td></tr>
            <tr><th>Rationale</th><td colspan="3">{{ $row['rationale'] ?: '—' }}</td></tr>
        </table>
    </div>
@endforeach
</body>
</html>
