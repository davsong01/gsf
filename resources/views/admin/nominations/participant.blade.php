@extends(auth()->check() ? 'layouts.dashboard' : 'layouts.stakeholderdashboard')
@section('title','Participant nominations')
@section('content')
@include('admin.nominations.results_styles')
<div class="content-body nr">
<header class="nr-hero"><div><span class="nr-eyebrow">{{ $nomination->title }}</span><h1>{{ $participant->participant_label }}</h1><p>Individual nomination form · {{ $participant->last_submitted_at ? 'Submitted' : 'Not submitted' }}</p></div><a href="{{ route('nominations.results',$nomination) }}" class="btn btn-light">Back to results</a></header>
<div class="nr-detail-head"><h2>Saved choices</h2><p>Last saved: {{ $participant->last_submitted_at?->format('d M Y, h:i A') ?? 'No submission yet' }} @if($participant->campaign_response_id) · {{ $participant->email }} @endif</p></div>
@if($participant->last_submitted_at && \App\Services\NominationService::allowed('nominations-manage'))
<form class="mb-3" method="POST" action="{{ route('nominations.submission.destroy',[$nomination,$participant->id]) }}" onsubmit="return confirm('Delete this submission and remove all its nomination choices from the results? The participant’s access code will remain valid.');">
    @csrf @method('DELETE')
    <button type="submit" class="btn btn-outline-danger">Delete submission</button>
</form>
@endif
<div class="nr-table-wrap"><table class="table nr-table"><thead><tr><th>#</th><th>Office</th><th>Current occupant</th><th>Nominee</th><th>Last changed</th></tr></thead><tbody>
@foreach($offices as $office)
@php
    $choice = $participant->choices->firstWhere('office_id', $office->id);
    $person = $choice ? $nominees->get($choice->candidate_id) : null;
    $photo = $person?->avatar ?: $person?->user?->avatar;
@endphp
<tr><td>{{ $loop->iteration }}</td><td><strong>{{ $office->title }}</strong>@if(!$office->enabled)<small>Office removed from current form</small>@endif</td><td>{{ $office->incumbent_name ?: 'Vacant' }}</td><td>@if($choice)<div class="nr-choice-photo"><div class="nr-avatar">{{ avatarInitials($choice->candidate_name) }}@if($photo)<img src="{{ asset($photo) }}" alt="" onerror="this.hidden=true">@endif</div><strong>{{ $choice->candidate_name }}</strong></div>@else<span class="text-muted">No nomination</span>@endif</td><td>{{ $choice?->updated_at?->format('d M Y, h:i A') ?? '—' }}</td></tr>
@endforeach
</tbody></table></div>
</div>
@endsection
