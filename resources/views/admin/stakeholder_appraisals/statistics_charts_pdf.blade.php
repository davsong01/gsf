<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $edition->name }} — Appraisal Charts</title>
    <style>
        @page { margin: 28px 34px; }
        * { box-sizing: border-box; }
        body { margin:0; color:#17233d; font-family:DejaVu Sans,sans-serif; font-size:10px; line-height:1.4; }
        .brand { text-align:center; margin-bottom:14px; }
        .brand img { width:46px; height:auto; display:block; margin:0 auto 5px; }
        .brand-name { color:#182b58; font-size:11px; font-weight:bold; letter-spacing:.5px; }
        .hero { padding:19px 22px; border-radius:12px; color:#fff; background:#182b58; }
        .eyebrow { margin-bottom:5px; color:#c9d7ff; font-size:8px; font-weight:bold; letter-spacing:1.4px; text-transform:uppercase; }
        h1 { margin:0 0 4px; color:#fff; font-size:23px; }
        .hero p { margin:0; color:#e0e8ff; font-size:10px; }
        .generated { float:right; color:#d6e0ff; font-size:8px; text-align:right; }
        .summary { width:100%; margin:13px 0 17px; border-spacing:7px 0; table-layout:fixed; }
        .summary td { padding:10px 12px; border:1px solid #e1e7f0; border-top:4px solid #356ae6; border-radius:7px; background:#fff; }
        .summary .red { border-top-color:#e05252; } .summary .amber { border-top-color:#e49b25; } .summary .green { border-top-color:#12a875; }
        .label { color:#728098; font-size:8px; font-weight:bold; letter-spacing:.5px; text-transform:uppercase; }
        .value { margin-top:3px; color:#17233d; font-size:20px; font-weight:bold; }
        .section { margin:15px 0 20px; page-break-inside:avoid; }
        .section h2 { margin:0 0 7px; padding-bottom:6px; border-bottom:2px solid #356ae6; color:#182b58; font-size:15px; }
        .performance { width:100%; margin:0 0 8px; border-spacing:5px 0; table-layout:fixed; }
        .performance td { padding:7px 9px; border:1px solid #e4eaf1; border-radius:6px; background:#f8fafc; }
        .performance .best { border-left:3px solid #12a875; } .performance .followup { border-left:3px solid #e05252; }
        .performance-label { color:#728098; font-size:7px; font-weight:bold; letter-spacing:.5px; text-transform:uppercase; }
        .performance-value { margin-top:2px; color:#263957; font-size:9px; font-weight:bold; }
        .legend { margin:0 0 8px; color:#65738a; font-size:8px; }
        .legend span { margin-right:16px; }
        .chart { width:100%; border-collapse:collapse; table-layout:fixed; }
        .chart th { padding:6px 7px; color:#718096; background:#f3f6fb; font-size:8px; text-align:left; }
        .chart td { padding:6px 7px; border-bottom:1px solid #e8edf3; vertical-align:middle; }
        .chart .group { width:22%; color:#263957; font-weight:bold; }
        .metric { width:26%; }
        .metric-line { margin-bottom:3px; color:#485a73; font-size:8px; }
        .track { width:100%; height:9px; background:#edf1f6; }
        .fill { height:9px; }
        .fill-red { background:#e05252; } .fill-amber { background:#e49b25; } .fill-green { background:#12a875; }
        .empty { padding:12px 7px!important; color:#718096; text-align:center; }
        .footer { margin-top:14px; padding-top:7px; border-top:1px solid #e2e8f0; color:#8290a5; font-size:8px; }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('frontend/img/logo.png');
        $logo = file_exists($logoPath) ? base64_encode(file_get_contents($logoPath)) : null;
    @endphp
    <div class="brand">
        @if($logo)<img src="data:image/png;base64,{{ $logo }}" alt="GSF logo">@endif
        <div class="brand-name">GOFAMINT STUDENTS’ FELLOWSHIP</div>
    </div>

    <div class="hero">
        <div class="generated">Generated {{ now()->format('d M Y, h:i A') }}<br>{{ number_format($summary['total_stakeholders']) }} stakeholders</div>
        <div class="eyebrow">Presentation charts · {{ $edition->year }}</div>
        <h1>{{ $edition->name }}</h1>
        <p>Appraisal submission and evaluation overview</p>
    </div>

    <table class="summary"><tr>
        <td><div class="label">Total stakeholders</div><div class="value">{{ number_format($summary['total_stakeholders']) }}</div></td>
        <td class="red"><div class="label">Not submitted</div><div class="value">{{ number_format($summary['not_submitted']) }} <small>({{ $summary['not_submitted_percent'] }}%)</small></div></td>
        <td class="amber"><div class="label">Submitted, not evaluated</div><div class="value">{{ number_format($summary['submitted_not_evaluated']) }} <small>({{ $summary['submitted_not_evaluated_percent'] }}%)</small></div></td>
        <td class="green"><div class="label">Evaluated</div><div class="value">{{ number_format($summary['evaluated']) }} <small>({{ $summary['evaluated_percent'] }}%)</small></div></td>
    </tr></table>

    @foreach([['Officials', $necOfficials, 'Group'], ['Fields', $byField, 'Field'], ['Zones', $byZone, 'Zone']] as [$title, $groups, $heading])
        <section class="section">
            <h2>Status by {{ $title }}</h2>
            @php
                $bestGroup = collect($groups)->sortByDesc('evaluation_rate_percent')->first();
                $followupGroup = collect($groups)->sortBy('evaluation_rate_percent')->first();
            @endphp
            @if($bestGroup && $followupGroup && count($groups) > 1)
                <table class="performance"><tr>
                    <td class="best"><div class="performance-label">Strongest evaluation completion</div><div class="performance-value">{{ $bestGroup['Group'] }} · {{ number_format($bestGroup['evaluation_rate_percent'], 1) }}% evaluated ({{ $bestGroup['evaluated_count'] }}/{{ $bestGroup['Stakeholders'] }})</div></td>
                    <td class="followup"><div class="performance-label">Most follow-up needed</div><div class="performance-value">{{ $followupGroup['Group'] }} · {{ number_format($followupGroup['evaluation_rate_percent'], 1) }}% evaluated ({{ $followupGroup['evaluated_count'] }}/{{ $followupGroup['Stakeholders'] }})</div></td>
                </tr></table>
            @elseif($bestGroup)
                <table class="performance"><tr><td class="best"><div class="performance-label">Evaluation completion</div><div class="performance-value">{{ $bestGroup['Group'] }} · {{ number_format($bestGroup['evaluation_rate_percent'], 1) }}% evaluated ({{ $bestGroup['evaluated_count'] }}/{{ $bestGroup['Stakeholders'] }})</div></td></tr></table>
            @endif
            <div class="legend"><span style="color:#e05252">● Not submitted</span><span style="color:#e49b25">● Submitted, awaiting evaluation</span><span style="color:#12a875">● Evaluated</span></div>
            <table class="chart">
                <thead><tr><th class="group">{{ $heading }}</th><th>Not submitted</th><th>Submitted, not evaluated</th><th>Evaluated</th></tr></thead>
                <tbody>
                @foreach($groups as $group)
                    @php
                        $groupTotal = max((int) ($group['Stakeholders'] ?? 0), 1);
                        $notSubmitted = (int) ($group['not_submitted_count'] ?? 0);
                        $waiting = (int) ($group['submitted_not_evaluated_count'] ?? 0);
                        $evaluated = (int) ($group['evaluated_count'] ?? 0);
                        $notSubmittedPercent = min(100, $notSubmitted / $groupTotal * 100);
                        $waitingPercent = min(100, $waiting / $groupTotal * 100);
                        $evaluatedPercent = min(100, $evaluated / $groupTotal * 100);
                    @endphp
                    <tr>
                        <td class="group">{{ $group['Group'] ?? 'Unassigned' }}<br><small>{{ (int) ($group['Stakeholders'] ?? 0) }} people</small></td>
                        <td class="metric"><div class="metric-line">{{ $notSubmitted }} ({{ number_format($notSubmittedPercent, 0) }}%)</div><div class="track"><div class="fill fill-red" style="width:{{ number_format($notSubmittedPercent, 2, '.', '') }}%"></div></div></td>
                        <td class="metric"><div class="metric-line">{{ $waiting }} ({{ number_format($waitingPercent, 0) }}%)</div><div class="track"><div class="fill fill-amber" style="width:{{ number_format($waitingPercent, 2, '.', '') }}%"></div></div></td>
                        <td class="metric"><div class="metric-line">{{ $evaluated }} ({{ number_format($evaluatedPercent, 0) }}%)</div><div class="track"><div class="fill fill-green" style="width:{{ number_format($evaluatedPercent, 2, '.', '') }}%"></div></div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
    @endforeach

    <div class="footer">GSF Appraisal Statistics · {{ $edition->name }} · Generated {{ now()->format('d M Y, h:i A') }}</div>
</body>
</html>
