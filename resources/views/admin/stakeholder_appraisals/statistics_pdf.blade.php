<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $edition->name }} - Appraisal Statistics</title>
    <style>
        @page { margin: 18px 20px; }
        * { box-sizing: border-box; }
        body { color:#17233d; font-family: DejaVu Sans, sans-serif; font-size:9px; line-height:1.35; }
        h1 { color:#182b58; font-size:20px; margin:0 0 4px; }
        h2 { color:#182b58; font-size:13px; margin:20px 0 7px; border-bottom:2px solid #356ae6; padding-bottom:4px; }
        h3 { color:#182b58; font-size:11px; margin:0 0 4px; }
        .muted { color:#718096; }
        .header { border-bottom:3px solid #356ae6; padding-bottom:8px; }
        .fellowship-brand { text-align:center; margin-bottom:9px; }
        .fellowship-brand img { width:52px; height:auto; display:block; margin:0 auto 3px; }
        .fellowship-brand-name { color:#182b58; font-size:13px; font-weight:bold; letter-spacing:.4px; }
        .header-table, .summary-table, .group-table { width:100%; border-collapse:collapse; }
        .header-table td { vertical-align:top; }
        .header-meta { text-align:right; color:#718096; }
        .summary-grid { margin-top:13px; }
        .summary-card { border:1px solid #dfe6ef; border-top:3px solid #356ae6; padding:6px 8px; height:50px; }
        .summary-card.red { border-top-color:#e05252; } .summary-card.amber { border-top-color:#e49b25; } .summary-card.green { border-top-color:#12a875; }
        .summary-label { color:#718096; font-size:8px; }
        .summary-value { font-size:15px; font-weight:bold; margin-top:2px; }
        .summary-note { color:#718096; font-size:7px; }
        .filters { background:#f4f7fb; border:1px solid #e2e8f0; padding:5px 7px; margin-top:8px; }
        .chart-table { width:100%; border-collapse:collapse; margin:7px 0 11px; page-break-inside:auto; }
        .chart-table th { color:#718096; font-size:7px; text-align:left; padding:4px 5px; border-bottom:1px solid #dfe6ef; }
        .chart-table td { padding:4px 5px; border-bottom:1px solid #edf1f5; vertical-align:middle; }
        .chart-group { width:24%; font-weight:bold; color:#17233d; }
        .chart-value { width:25%; color:#53647d; font-size:7px; }
        .bar-track { height:8px; background:#edf1f5; border-radius:4px; }
        .bar-fill { height:8px; border-radius:4px; }
        .bar-red { background:#e05252; } .bar-amber { background:#e49b25; } .bar-green { background:#12a875; }
        .chart-legend { color:#718096; font-size:7px; margin:0 0 6px; }
        .chart-legend span { margin-right:12px; }
        .performance { width:100%; border-spacing:5px 0; margin:0 0 6px; table-layout:fixed; }
        .performance td { padding:5px 7px; border:1px solid #e2e8f0; background:#f8fafc; }
        .performance .best { border-left:3px solid #12a875; } .performance .followup { border-left:3px solid #e05252; }
        .performance-label { color:#718096; font-size:7px; font-weight:bold; text-transform:uppercase; }
        .performance-value { margin-top:2px; color:#263957; font-size:8px; font-weight:bold; }
        .group-table { page-break-inside:auto; }
        .group-table tr { page-break-inside:auto; page-break-after:auto; }
        .group-table th { background:#182b58; color:#fff; font-size:8px; text-align:left; padding:4px; }
        .group-table td { border:1px solid #e2e8f0; padding:4px; vertical-align:top; }
        .group-table tr:nth-child(even) td { background:#f8fafc; }
        .group { width:16%; font-weight:bold; }
        .total { width:7%; text-align:center; font-weight:bold; }
        .status { width:25.5%; }
        .status strong { display:block; font-size:11px; margin-bottom:3px; }
        .not-submitted strong { color:#b7343d; } .waiting strong { color:#a56a08; } .evaluated strong { color:#087d58; }
        .people { color:#53627a; line-height:1.35; }
        .footer { color:#8a96a8; font-size:8px; margin-top:10px; border-top:1px solid #e2e8f0; padding-top:4px; }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('frontend/img/logo.png');
        $logo = file_exists($logoPath) ? base64_encode(file_get_contents($logoPath)) : null;
    @endphp
    <div class="fellowship-brand">
        @if($logo)<img src="data:image/png;base64,{{ $logo }}" alt="GSF logo">@endif
        <div class="fellowship-brand-name">GOFAMINT STUDENTS’ FELLOWSHIP</div>
    </div>
    <div class="header">
        <table class="header-table"><tr>
            <td><h1>{{ $edition->name }} — Appraisal Statistics</h1><div class="muted">Comprehensive submission and evaluation report for {{ $edition->year }}</div></td>
            <td class="header-meta">Generated {{ now()->format('d M Y, h:i A') }}<br>{{ $summary['total_stakeholders'] }} stakeholders in view</td>
        </tr></table>
    </div>

    <div class="filters"><strong>Report scope:</strong> {{ $filters['search'] ?? 'All stakeholders' }}
        @if(!empty($filters['field_id'])) · Field: {{ $fields->firstWhere('id', $filters['field_id'])?->name }} @endif
        @if(!empty($filters['zone_id'])) · Zone: {{ $zones->firstWhere('id', $filters['zone_id'])?->name }} @endif
        @if(!empty($filters['self_status'])) · Submission: {{ ucfirst($filters['self_status']) }} @endif
        @if(!empty($filters['evaluation_status'])) · Evaluation: {{ ucfirst($filters['evaluation_status']) }} @endif
    </div>

    <h2 style="margin-top:12px">Comprehensive Summary</h2>
    <table class="summary-table summary-grid"><tr>
        <td style="width:25%;padding-right:7px"><div class="summary-card"><div class="summary-label">TOTAL STAKEHOLDERS</div><div class="summary-value">{{ $summary['total_stakeholders'] }}</div><div class="summary-note">People included in this report</div></div></td>
        <td style="width:25%;padding:0 4px"><div class="summary-card red"><div class="summary-label">NOT SUBMITTED</div><div class="summary-value">{{ $summary['not_submitted'] }} ({{ $summary['not_submitted_percent'] }}%)</div><div class="summary-note">Have not published self-appraisal</div></div></td>
        <td style="width:25%;padding:0 4px"><div class="summary-card amber"><div class="summary-label">SUBMITTED, NOT EVALUATED</div><div class="summary-value">{{ $summary['submitted_not_evaluated'] }} ({{ $summary['submitted_not_evaluated_percent'] }}%)</div><div class="summary-note">Waiting for evaluation</div></div></td>
        <td style="width:25%;padding-left:7px"><div class="summary-card green"><div class="summary-label">EVALUATED</div><div class="summary-value">{{ $summary['evaluated'] }} ({{ $summary['evaluated_percent'] }}%)</div><div class="summary-note">Evaluation has been published</div></div></td>
    </tr></table>
    <table class="summary-table" style="margin-top:8px"><tr><td><strong>Submission rate:</strong> {{ $summary['submission_rate_percent'] }}%</td><td><strong>Evaluation rate:</strong> {{ $summary['evaluation_rate_percent'] }}%</td><td><strong>Submitted total:</strong> {{ $summary['submitted_total'] }}</td></tr></table>

    @foreach([['Officials', $necOfficials, 'Group'], ['Fields', $byField, 'Field'], ['Zones', $byZone, 'Zone']] as [$title, $rows, $groupHeading])
        <h2 style="margin-top:12px">Breakdown by {{ $title }}/Groups</h2>
        @php
            $bestGroup = collect($rows)->sortByDesc('evaluation_rate_percent')->first();
            $followupGroup = collect($rows)->sortBy('evaluation_rate_percent')->first();
        @endphp
        @if($bestGroup && $followupGroup && count($rows) > 1)<table class="performance"><tr><td class="best"><div class="performance-label">Strongest evaluation completion</div><div class="performance-value">{{ $bestGroup['Group'] }} · {{ number_format($bestGroup['evaluation_rate_percent'], 1) }}% evaluated ({{ $bestGroup['evaluated_count'] }}/{{ $bestGroup['Stakeholders'] }})</div></td><td class="followup"><div class="performance-label">Most follow-up needed</div><div class="performance-value">{{ $followupGroup['Group'] }} · {{ number_format($followupGroup['evaluation_rate_percent'], 1) }}% evaluated ({{ $followupGroup['evaluated_count'] }}/{{ $followupGroup['Stakeholders'] }})</div></td></tr></table>@elseif($bestGroup)<table class="performance"><tr><td class="best"><div class="performance-label">Evaluation completion</div><div class="performance-value">{{ $bestGroup['Group'] }} · {{ number_format($bestGroup['evaluation_rate_percent'], 1) }}% evaluated ({{ $bestGroup['evaluated_count'] }}/{{ $bestGroup['Stakeholders'] }})</div></td></tr></table>@endif
        <table class="group-table">
            <thead><tr><th class="group">{{ $groupHeading }}</th><th class="total">Total</th><th class="status not-submitted">Not submitted</th><th class="status waiting">Submitted, not evaluated</th><th class="status evaluated">Evaluated</th></tr></thead>
            <tbody>
            @forelse($rows as $row)
                @php
                    $notSubmittedPeople = (array) ($row['not_submitted_people'] ?? []);
                    $waitingPeople = (array) ($row['submitted_not_evaluated_people'] ?? []);
                    $evaluatedPeople = (array) ($row['evaluated_people'] ?? []);
                @endphp
                @for($index = 0; $index < max(collect($row['not_submitted_people'] ?? [])->count(), collect($row['submitted_not_evaluated_people'] ?? [])->count(), collect($row['evaluated_people'] ?? [])->count(), 1); $index++)
                    <tr>
                        <td class="group">{{ $index === 0 ? $row['Group'] : '' }}</td>
                        <td class="total">{{ $index === 0 ? $row['Stakeholders'] : '' }}</td>
                        <td class="status not-submitted">
                            @if($index === 0)<strong>{{ $row['not_submitted_count'] }}</strong>@endif
                            <div class="people">@if(isset($notSubmittedPeople[$index])){{ $index + 1 }}. {{ $notSubmittedPeople[$index] }}@elseif($index === 0)None @endif</div>
                        </td>
                        <td class="status waiting">
                            @if($index === 0)<strong>{{ $row['submitted_not_evaluated_count'] }}</strong>@endif
                            <div class="people">@if(isset($waitingPeople[$index])){{ $index + 1 }}. {{ $waitingPeople[$index] }}@elseif($index === 0)None @endif</div>
                        </td>
                        <td class="status evaluated">
                            @if($index === 0)<strong>{{ $row['evaluated_count'] }}</strong>@endif
                            <div class="people">@if(isset($evaluatedPeople[$index])){{ $index + 1 }}. {{ $evaluatedPeople[$index] }}@elseif($index === 0)None @endif</div>
                        </td>
                    </tr>
                @endfor
            @empty
                <tr><td colspan="5">No data available.</td></tr>
            @endforelse
            </tbody>
        </table>

        <h2 style="margin-top:12px">Status chart by {{ $title }}</h2>
        <div class="chart-legend"><span style="color:#e05252">● Not submitted</span><span style="color:#e49b25">● Submitted, waiting for evaluation</span><span style="color:#12a875">● Evaluated</span></div>
        <table class="chart-table">
            <thead><tr><th class="chart-group">{{ $groupHeading }}</th><th>Not submitted</th><th>Submitted, not evaluated</th><th>Evaluated</th></tr></thead>
            <tbody>
            @foreach($rows as $chartRow)
                @php
                    $chartTotal = max((int) ($chartRow['Stakeholders'] ?? 0), 1);
                    $chartNot = (int) ($chartRow['not_submitted_count'] ?? 0);
                    $chartWaiting = (int) ($chartRow['submitted_not_evaluated_count'] ?? 0);
                    $chartEvaluated = (int) ($chartRow['evaluated_count'] ?? 0);
                    $chartNotPercent = min(100, $chartNot / $chartTotal * 100);
                    $chartWaitingPercent = min(100, $chartWaiting / $chartTotal * 100);
                    $chartEvaluatedPercent = min(100, $chartEvaluated / $chartTotal * 100);
                @endphp
                <tr>
                    <td class="chart-group">{{ $chartRow['Group'] ?? 'Unassigned' }}</td>
                    <td class="chart-value"><strong>{{ $chartNot }}</strong> / {{ $chartRow['Stakeholders'] ?? 0 }} ({{ number_format($chartNotPercent, 0) }}%)<div class="bar-track"><div class="bar-fill bar-red" style="width:{{ number_format($chartNotPercent, 2, '.', '') }}%"></div></div></td>
                    <td class="chart-value"><strong>{{ $chartWaiting }}</strong> / {{ $chartRow['Stakeholders'] ?? 0 }} ({{ number_format($chartWaitingPercent, 0) }}%)<div class="bar-track"><div class="bar-fill bar-amber" style="width:{{ number_format($chartWaitingPercent, 2, '.', '') }}%"></div></div></td>
                    <td class="chart-value"><strong>{{ $chartEvaluated }}</strong> / {{ $chartRow['Stakeholders'] ?? 0 }} ({{ number_format($chartEvaluatedPercent, 0) }}%)<div class="bar-track"><div class="bar-fill bar-green" style="width:{{ number_format($chartEvaluatedPercent, 2, '.', '') }}%"></div></div></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endforeach

    <div class="footer">GSF Appraisal Statistics · This report reflects the filters and workflow status at the time of export.</div>
</body>
</html>
