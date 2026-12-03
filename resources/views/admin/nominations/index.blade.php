@extends(auth()->check() ? 'layouts.dashboard' : 'layouts.stakeholderdashboard')
@section('title','Nominations')
@section('content')
<div class="content-body container-fluid py-3">
@include('includes.alerts')
<div class="card"><div class="card-header d-flex justify-content-between"><h4>Nomination editions</h4>@if(\App\Services\NominationService::allowed('nominations-manage'))<a class="btn btn-primary" href="{{ route('nominations.create') }}">Create nomination</a>@endif</div>
<table class="table"><thead><tr><th>Edition</th><th>Schedule</th><th>Status</th><th>Participants</th><th>Actions</th></tr></thead><tbody>
@forelse($nominations as $nomination)<tr><td>{{ $nomination->title }} ({{ $nomination->year }})</td><td>{{ $nomination->opens_at->format('d M Y H:i') }} – {{ $nomination->closes_at->format('d M Y H:i') }}</td><td>{{ ucfirst($nomination->status) }}</td><td>{{ $nomination->credentials_count }}</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('nominations.results',$nomination) }}">Results</a> <a class="btn btn-sm btn-outline-secondary" href="{{ route('nominations.public',$nomination->slug) }}" target="_blank" rel="noopener">Public form</a> @if(\App\Services\NominationService::allowed('nominations-manage'))<form method="POST" action="{{ route('nominations.duplicate', $nomination) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary">Duplicate</button></form> <a class="btn btn-sm btn-outline-secondary" href="{{ route('nominations.edit',$nomination) }}">Edit</a>@endif</td></tr>
@empty<tr><td colspan="5">No nominations yet.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
