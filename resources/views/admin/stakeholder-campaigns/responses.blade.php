@extends('layouts.dashboard')

@section('title', 'Campaign Responses')

@section('item')
<li class="breadcrumb-item"><a href="{{ route('campaigns.index') }}">Campaigns</a></li>
@endsection

@section('active')
<li class="breadcrumb-item">{{ $campaign->title }} Responses</li>
@endsection

@section('content')
<style>
    .campaign-responses-summary { display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; }
    .campaign-responses-stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin-bottom:12px; }
    .campaign-responses-stat { display:flex; align-items:center; gap:13px; min-width:0; padding:14px 16px; border:1px solid #e6ebf1; border-radius:12px; background:#f8fafc; }
    .campaign-responses-stat__icon { display:grid; width:42px; height:42px; place-items:center; border-radius:11px; color:#2767b1; background:#eaf2ff; font-size:18px; }
    .campaign-responses-stat strong { display:block; color:#1f2937; font-size:21px; line-height:1.1; }
    .campaign-responses-stat small { display:block; margin-top:4px; color:#758197; font-size:11px; }
    .campaign-responses-stat--pending .campaign-responses-stat__icon { color:#aa6a0a; background:#fff4dc; }
    .campaign-responses-stat--complete .campaign-responses-stat__icon { color:#25845b; background:#e7f7ef; }
    .campaign-responses-stat--incomplete .campaign-responses-stat__icon { color:#b64c4c; background:#fff0f0; }
    .campaign-responses-note { margin:0 0 24px; color:#758197; font-size:11px; }
    .campaign-response-filters { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin:0 0 20px; padding:16px; border:1px solid #e6ebf1; border-radius:12px; background:#fbfcfe; }
    .campaign-response-filters label { display:block; margin-bottom:5px; color:#66758b; font-size:10px; font-weight:800; letter-spacing:.04em; text-transform:uppercase; }
    .campaign-response-filters .form-control { height:38px; font-size:12px; }
    .campaign-response-filters__actions { display:flex; align-items:end; gap:8px; }
    .campaign-responses-table-wrap { overflow-x:auto; border:1px solid #e5eaf0; border-radius:10px; }
    .campaign-responses-table { min-width:100%; margin:0; border-collapse:separate; border-spacing:0; }
    .campaign-responses-table th { padding:12px 14px; color:#66758b; background:#f7f9fc; font-size:10px; font-weight:800; letter-spacing:.045em; text-align:left; text-transform:uppercase; white-space:nowrap; }
    .campaign-responses-table td { max-width:300px; padding:12px 14px; color:#304056; font-size:12px; vertical-align:top; overflow-wrap:anywhere; }
    .campaign-responses-table tbody tr:hover { background:#f8fafc; }
    .campaign-responses-table tbody tr + tr td { border-top:1px solid #edf0f4; }
    .campaign-responses-table__number { color:#3159a5; font-weight:800; white-space:nowrap; }
    .campaign-responses-table__name { color:#263449; font-weight:750; }
    .campaign-responses-table__muted { display:block; margin-top:3px; color:#7b8798; font-size:11px; }
    .campaign-responses-table__date { min-width:150px; white-space:nowrap; }
    .campaign-responses-table__answer { min-width:120px; white-space:pre-wrap; }
    .campaign-responses-empty { padding:54px 20px; text-align:center; }
    .campaign-responses-empty__icon { display:grid; width:58px; height:58px; margin:0 auto 14px; place-items:center; border-radius:18px; color:#527db8; background:#edf3ff; font-size:22px; }
    .campaign-responses-empty h5 { margin-bottom:6px; color:#29384d; }
    .campaign-responses-empty p { margin:0; color:#7b8798; font-size:13px; }
    @media(max-width:1000px) { .campaign-responses-stats { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media(max-width:480px) { .campaign-responses-stats { grid-template-columns:1fr; } }
    @media(max-width:900px) { .campaign-response-filters { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media(max-width:480px) { .campaign-response-filters { grid-template-columns:1fr; } }
</style>

<div class="content-body">
    <section>
        <div class="card">
            <div class="card-header campaign-responses-summary">
                <div>
                    <h4 class="card-title mb-1">{{ $campaign->title }} responses</h4>
                    <small class="text-muted">Review the submissions received for this campaign.</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('campaigns.responses.export', $campaign) }}" class="btn btn-sm btn-primary">
                        <i class="fa fa-download mr-1" aria-hidden="true"></i> Export responses
                    </a>
                    <a href="{{ route('campaigns.public.show', $campaign->slug) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">Open public form <i class="fa fa-arrow-up-right-from-square ms-1"></i></a>
                    <a href="{{ route('campaigns.index') }}" class="btn btn-sm btn-light border">Back to campaigns</a>
                </div>
            </div>
            <div class="card-body">
                @include('includes.alerts')
                <h5 class="mb-2">Stakeholder matching</h5>
                <div class="campaign-responses-stats">
                    <div class="campaign-responses-stat">
                        <span class="campaign-responses-stat__icon"><i class="fa fa-users"></i></span>
                        <span><strong>{{ number_format($activeStakeholders) }}</strong><small>Active stakeholders in the selected audience and filters</small></span>
                    </div>
                    <div class="campaign-responses-stat campaign-responses-stat--complete">
                        <span class="campaign-responses-stat__icon"><i class="fa fa-user-check"></i></span>
                        <span><strong>{{ number_format($filledStakeholders) }}</strong><small>Stakeholders with a matched response · {{ $responseRate }}% matched</small></span>
                    </div>
                    <div class="campaign-responses-stat campaign-responses-stat--pending">
                        <span class="campaign-responses-stat__icon"><i class="fa fa-question-circle"></i></span>
                        <span><strong>{{ number_format($estimatedNotResponded) }}</strong><small>Stakeholders with no matched response</small></span>
                    </div>
                </div>
                <p class="campaign-responses-note"><strong>{{ number_format($activeStakeholders) }} stakeholders = {{ number_format($filledStakeholders) }} matched + {{ number_format($estimatedNotResponded) }} with no matched response.</strong> “No matched response” does not confirm that someone has not submitted; their response may be among those not linked to a stakeholder.</p>
                <h5 class="mb-2">Submitted responses</h5>
                <div class="campaign-responses-stats">
                    <div class="campaign-responses-stat">
                        <span class="campaign-responses-stat__icon"><i class="fa fa-inbox"></i></span>
                        <span><strong>{{ number_format($responseStats['submitted']) }}</strong><small>Total responses matching the current filters</small></span>
                    </div>
                    <div class="campaign-responses-stat campaign-responses-stat--pending">
                        <span class="campaign-responses-stat__icon"><i class="fa fa-link"></i></span>
                        <span><strong>{{ number_format($unmatchedResponses) }}</strong><small>Responses not linked to a stakeholder</small></span>
                    </div>
                    <div class="campaign-responses-stat {{ $responseStats['incomplete'] ? 'campaign-responses-stat--incomplete' : 'campaign-responses-stat--complete' }}">
                        <span class="campaign-responses-stat__icon"><i class="fa fa-check-circle"></i></span>
                        <span><strong>{{ number_format($responseStats['complete']) }} / {{ number_format($responseStats['incomplete']) }}</strong><small>Responses with all required answers / missing required answers</small></span>
                    </div>
                </div>
                <p class="campaign-responses-note">{{ number_format($responseStats['submitted']) }} responses = {{ number_format($matchedAudienceResponses) }} linked to stakeholders in this audience + {{ number_format($unmatchedResponses) }} not linked + {{ number_format($outsideAudienceResponses) }} linked outside this audience. Multiple responses linked to the same stakeholder count as one person above. A complete response has all required answers; it may still be unlinked.</p>

                <form method="GET" action="{{ route('campaigns.responses', $campaign) }}" class="campaign-response-filters">
                    @foreach(['name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'field' => 'Field', 'zone' => 'Zone', 'chapter' => 'Chapter', 'designation' => 'Designation'] as $filter => $label)
                        <div>
                            <label for="campaign-filter-{{ $filter }}">{{ $label }}</label>
                            @if($filter === 'field' || $filter === 'zone')
                                @php($filterOptions = $filter === 'field' ? $fields : $zones)
                                <select id="campaign-filter-{{ $filter }}" class="form-control" name="{{ $filter }}">
                                    <option value="">All {{ strtolower($label) }}s</option>
                                    @foreach($filterOptions as $option)
                                        <option value="{{ $option->id }}" @selected((string) $filters[$filter] === (string) $option->id)>{{ $option->name }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input id="campaign-filter-{{ $filter }}" class="form-control" type="search" name="{{ $filter }}" value="{{ $filters[$filter] }}" placeholder="Search {{ strtolower($label) }}">
                            @endif
                        </div>
                    @endforeach
                    <div class="campaign-response-filters__actions">
                        <button class="btn btn-sm btn-primary" type="submit"><i class="fa fa-search mr-1" aria-hidden="true"></i> Filter</button>
                        <a class="btn btn-sm btn-light border" href="{{ route('campaigns.responses', $campaign) }}">Clear</a>
                    </div>
                </form>

                @if($responses->count())
                    <div class="campaign-responses-table-wrap">
                        <table class="table campaign-responses-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Submitted</th>
                                    <th>Respondent</th>
                                    <th>Field</th>
                                    <th>Zone</th>
                                    <th>Chapter</th>
                                    <th>Designation</th>
                                    @foreach($campaignQuestions as $question)
                                        @continue(in_array($question->slug, [$nameQuestionSlug, $emailQuestionSlug, $phoneQuestionSlug], true))
                                        <th>{{ $question->label }}</th>
                                    @endforeach
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($responses as $response)
                                    @php($answers = $response->answers ?? [])
                                    <tr>
                                        <td class="campaign-responses-table__number">#{{ $responses->firstItem() + $loop->index }}</td>
                                        <td class="campaign-responses-table__date">{{ $response->submitted_at?->format('M j, Y \\a\\t g:i A') ?? $response->created_at?->format('M j, Y \\a\\t g:i A') }}</td>
                                        <td class="campaign-responses-table__name">{{ $response->stakeholder?->name ?? ($nameQuestionSlug ? data_get($answers, $nameQuestionSlug) : null) ?? '—' }}
                                            <small class="campaign-responses-table__muted">{{ $response->stakeholder?->email ?? ($emailQuestionSlug ? data_get($answers, $emailQuestionSlug) : null) ?? '—' }}</small>
                                            <small class="campaign-responses-table__muted">{{ $response->stakeholder?->phone ?? ($phoneQuestionSlug ? data_get($answers, $phoneQuestionSlug) : null) ?? '—' }}</small>
                                            <small class="campaign-responses-table__muted">{{ !$response->stakeholder_id ? 'Not linked to a stakeholder' : ($activeStakeholderIds->contains($response->stakeholder_id) ? 'Matched to selected audience' : 'Linked outside selected audience') }}</small>
                                        </td>
                                        <td>{{ data_get($answers, '__field') ?: '—' }}</td>
                                        <td>{{ data_get($answers, '__zone') ?: '—' }}</td>
                                        <td>{{ data_get($answers, '__chapter') ?: '—' }}</td>
                                        <td>{{ data_get($answers, '__designation') ?: '—' }}</td>
                                        @foreach($campaignQuestions as $question)
                                            @continue(in_array($question->slug, [$nameQuestionSlug, $emailQuestionSlug, $phoneQuestionSlug], true))
                                            @php($answer = data_get($answers, $question->slug))
                                            <td class="campaign-responses-table__answer">{{ is_array($answer) ? collect($answer)->map(fn ($value) => is_scalar($value) ? $value : json_encode($value))->implode(', ') : (filled($answer) ? $answer : '—') }}</td>
                                        @endforeach
                                        <td>
                                            <form method="POST" action="{{ route('campaigns.responses.destroy', [$campaign, $response->id]) }}" onsubmit="return confirm('Permanently delete this campaign response? Any submitted nominations will be kept.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete response</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="campaign-responses-empty">
                        <span class="campaign-responses-empty__icon"><i class="fa fa-inbox"></i></span>
                        @if(collect($filters)->contains(fn ($value) => $value !== ''))
                            <h5>No matching responses</h5>
                            <p>Try changing or clearing the filters to see more submissions.</p>
                        @else
                            <h5>No responses yet</h5>
                            <p>Submissions will appear here once someone completes the campaign form.</p>
                        @endif
                    </div>
                @endif

                @if($responses->hasPages())
                    <div class="mt-4">{{ $responses->links() }}</div>
                @endif
            </div>
        </div>
    </section>
</div>
@endsection
