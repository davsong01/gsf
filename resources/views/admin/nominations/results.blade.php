@extends(auth()->check() ? 'layouts.dashboard' : 'layouts.stakeholderdashboard')
@section('title','Nomination results')
@section('content')
@include('admin.nominations.results_styles')
<div class="content-body nr">
    @include('includes.alerts')
    <header class="nr-hero"><div><span class="nr-eyebrow">Nomination results · {{ $nomination->year }}</span><h1>{{ $nomination->title }}</h1><p>Office rankings and individual submissions. Counts reflect each participant’s latest saved choices.</p></div><div class="d-flex flex-wrap" style="gap:8px"><a class="btn btn-light" href="{{ route('nominations.summary.export',$nomination) }}">Export office summary (Excel)</a><a class="btn btn-outline-light" href="{{ route('nominations.index') }}">All editions</a></div></header>
    <div class="nr-metrics">
        @foreach([['Participants submitted',$summary['submitted']],['Not submitted',$summary['not_submitted']],['Total nominations',$summary['nominations']],['Active offices',$summary['offices']]] as [$label,$value])<div class="nr-metric"><span>{{ $label }}</span><strong>{{ number_format($value) }}</strong></div>@endforeach
    </div>
    <div class="nr-controls"><div class="nr-tabs" role="tablist" aria-label="Result views"><button type="button" role="tab" id="aggregate-tab" aria-controls="aggregate-results" aria-selected="true" data-panel="aggregate-results">Office results</button><button type="button" role="tab" id="participants-tab" aria-controls="participant-results" aria-selected="false" data-panel="participant-results">Individual submissions ({{ $summary['access_records'] }})</button></div><small>Closes {{ $nomination->closes_at->format('d M Y, h:i A') }} · {{ ucfirst($nomination->status) }}</small></div>
    <section id="aggregate-results" role="tabpanel" aria-labelledby="aggregate-tab">
        <label for="office-results-search" class="sr-only">Search office results</label><input id="office-results-search" type="search" class="form-control nr-search" placeholder="Search an office, current occupant or nominee…">
        <div class="nr-office-grid">
        @forelse($officeResults as $result)
            @php
                $office = $result['office'];
                $topCount = $result['candidates']->first()['count'] ?? 0;
                $topTied = $topCount && $result['candidates']->where('count',$topCount)->count() > 1;
            @endphp
            <article class="nr-office" data-office-result data-search="{{ mb_strtolower($office->title.' '.$office->incumbent_name.' '.$result['candidates']->pluck('name')->join(' ')) }}">
                <header><span class="nr-number">{{ $loop->iteration }}</span><div><h2>{{ $office->title }}</h2><p>Current occupant: <strong>{{ $office->incumbent_name ?: 'Vacant' }}</strong></p></div></header>
                <div class="nr-office-summary"><strong>{{ $result['total'] }} nominations</strong><span>{{ $result['candidates']->count() }} nominees @if(!$office->enabled) · Removed office @endif</span></div>
                @forelse($result['candidates'] as $candidate)
                    <div class="nr-candidate">
                        <span class="nr-rank">{{ $candidate['rank'] }}</span>
                        <div class="nr-avatar">{{ avatarInitials($candidate['name']) }}@if($candidate['photo'])<img src="{{ asset($candidate['photo']) }}" alt="" onerror="this.hidden=true">@endif</div>
                        <div class="nr-candidate-main"><div class="nr-candidate-title"><strong>{{ $candidate['name'] }}</strong><span><b>{{ $candidate['count'] }}</b> · {{ $candidate['percent'] }}%</span></div><div class="nr-track"><span style="width:{{ $candidate['percent'] }}%"></span></div>
                            @if($candidate['rank']===1)<small class="nr-leader">{{ $topTied ? 'Joint most nominated' : 'Most nominated' }}</small>@endif
                            <details class="nr-nominators"><summary>View nominators ({{ $candidate['count'] }})</summary><ul>@foreach($candidate['nominators'] as $person)<li><a href="{{ route('nominations.participant',[$nomination,$person->id]) }}">{{ $person->participant_label }}</a></li>@endforeach</ul></details>
                        </div>
                    </div>
                @empty<p class="nr-empty">No nominations for this office yet.</p>@endforelse
                <footer>Percentages are of this office’s {{ $result['total'] }} nominations.</footer>
            </article>
        @empty<p class="nr-empty">No offices configured for this edition.</p>@endforelse
        </div>
        <p class="nr-empty" id="office-results-empty" hidden>No matching offices.</p>
    </section>
    <section id="participant-results" role="tabpanel" aria-labelledby="participants-tab" hidden>
        <div class="nr-participant-filters"><input type="search" id="participant-search" class="form-control" placeholder="Search participant name or email…" aria-label="Search participants"><select id="participant-status" class="form-control" aria-label="Submission status"><option value="">All participants</option><option value="submitted">Submitted</option><option value="pending">Not submitted</option></select></div>
        <div class="nr-table-wrap"><table class="table nr-table"><thead><tr><th>Participant</th><th>Status</th><th>Nominations</th><th>Last saved</th><th></th></tr></thead><tbody>
        @forelse($credentials as $person)
            <tr data-participant-result data-status="{{ $person->last_submitted_at ? 'submitted' : 'pending' }}" data-search="{{ mb_strtolower($person->participant_label.' '.($person->campaign_response_id ? $person->email : '')) }}"><td><strong>{{ $person->participant_label }}</strong>@if($person->participant_name && $person->campaign_response_id)<small>{{ $person->email }}</small>@endif<small>{{ $person->campaign_response_id ? 'Campaign registration' : 'Public submission' }}</small></td><td><span class="nr-status {{ $person->last_submitted_at ? 'nr-status--submitted' : '' }}">{{ $person->last_submitted_at ? 'Submitted' : 'Not submitted' }}</span></td><td>{{ $person->choices->count() }}</td><td>{{ $person->last_submitted_at?->format('d M Y, h:i A') ?? '—' }}</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('nominations.participant',[$nomination,$person->id]) }}">View form</a>
                @if($person->last_submitted_at && \App\Services\NominationService::allowed('nominations-manage'))
                    <form class="d-inline" method="POST" action="{{ route('nominations.submission.destroy',[$nomination,$person->id]) }}" onsubmit="return confirm('Delete this participant’s submission? All their nomination choices will be removed from the results. Their access code will remain valid.');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete submission</button>
                    </form>
                @endif
            </td></tr>
        @empty<tr><td colspan="5" class="nr-empty">No participants yet.</td></tr>@endforelse
        </tbody></table></div><p class="nr-empty" id="participant-results-empty" hidden>No matching participants.</p>
    </section>
</div>
<script>
(function(){
    document.querySelectorAll('.nr-tabs button').forEach(button=>button.addEventListener('click',()=>{
        document.querySelectorAll('.nr-tabs button').forEach(tab=>tab.setAttribute('aria-selected',String(tab===button)));
        ['aggregate-results','participant-results'].forEach(id=>document.getElementById(id).hidden=id!==button.dataset.panel);
    }));
    const officeSearch=document.getElementById('office-results-search');
    officeSearch.addEventListener('input',()=>{
        let visible=0; const term=officeSearch.value.trim().toLocaleLowerCase();
        document.querySelectorAll('[data-office-result]').forEach(card=>{card.hidden=!card.dataset.search.includes(term);if(!card.hidden)visible++;});
        document.getElementById('office-results-empty').hidden=visible>0;
    });
    function filterPeople(){
        let visible=0;const term=document.getElementById('participant-search').value.trim().toLocaleLowerCase();const status=document.getElementById('participant-status').value;
        document.querySelectorAll('[data-participant-result]').forEach(row=>{row.hidden=!row.dataset.search.includes(term)||(status&&row.dataset.status!==status);if(!row.hidden)visible++;});
        document.getElementById('participant-results-empty').hidden=visible>0;
    }
    document.getElementById('participant-search').addEventListener('input',filterPeople);
    document.getElementById('participant-status').addEventListener('change',filterPeople);
})();
</script>
@endsection
