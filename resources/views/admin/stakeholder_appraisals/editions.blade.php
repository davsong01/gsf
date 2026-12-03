@extends('layouts.dashboard')

@section('title', 'Appraisal Editions')

@section('active')
<li class="breadcrumb-item">Appraisal Editions</li>
@endsection

@section('content')
<div class="content-body container-fluid py-3">
    @include('includes.alerts')
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <div><h4 class="mb-1">Appraisal Editions</h4><small class="text-muted">Schedule each appraisal cycle and review its submissions.</small></div>
            <div class="d-flex flex-wrap align-items-center" style="gap:8px">
                <a class="btn btn-outline-primary" href="{{ route('stakeholders.appraisal.my') }}" target="_blank" rel="noopener"><i class="fa fa-external-link mr-1"></i> Public appraisal form</a>
                <button class="btn btn-primary" data-toggle="modal" data-target="#createEditionModal"><i class="fa fa-plus mr-1"></i> Add appraisal edition</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Edition</th><th>Opens from</th><th>Closes on</th><th>Status</th><th>Appraisals</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                    @forelse($editions as $edition)
                        @php($status = $edition->schedule_status)
                        <tr>
                            <td class="font-weight-bold">{{ $edition->name }} <small class="text-muted">({{ $edition->year }})</small></td>
                            <td>{{ $edition->opens_at?->format('d M Y, h:i A') ?? 'Not set' }}</td>
                            <td>{{ $edition->closes_at?->format('d M Y, h:i A') ?? 'Not set' }}</td>
                            <td><span class="badge {{ $status === 'Open' ? 'badge-success' : ($status === 'Archived' ? 'badge-dark' : ($status === 'Scheduled' ? 'badge-info' : 'badge-secondary')) }}">{{ $status }}</span></td>
                            <td>{{ number_format($edition->appraisals_count) }}</td>
                            <td class="text-right text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('stakeholderappraisals.edition.appraisals', $edition) }}">View appraisals</a>
                                <a class="btn btn-sm btn-outline-info" href="{{ route('stakeholderappraisals.statistics', ['edition_id' => $edition->id]) }}">Statistics report</a>
                                <button class="btn btn-sm btn-outline-secondary" data-toggle="modal" data-target="#editEdition{{ $edition->id }}">Edit</button>
                                @if($status === 'Closed')
                                    <form method="POST" action="{{ route('stakeholderappraisals.editions.archive', $edition) }}" class="d-inline" onsubmit="return confirm('Archive {{ addslashes($edition->name) }}?');">@csrf<button class="btn btn-sm btn-outline-dark">Archive</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">No appraisal editions yet. Add an edition to schedule the first cycle.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="createEditionModal" tabindex="-1" role="dialog" aria-labelledby="createEditionTitle" aria-hidden="true">
    <div class="modal-dialog" role="document"><form class="modal-content" method="POST" action="{{ route('stakeholderappraisals.editions.create') }}">
        @csrf
        <div class="modal-header"><h5 class="modal-title" id="createEditionTitle">Add appraisal edition</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">
            <div class="form-group"><label>Edition name</label><input class="form-control" name="name" placeholder="Appraisal 2028" required maxlength="100"></div>
            <div class="form-group"><label>Year</label><input class="form-control" name="year" type="number" min="2000" max="2200" value="{{ now()->year }}" required></div>
            <div class="form-group"><label>Open from</label><input class="form-control" name="opens_at" type="datetime-local" required></div>
            <div class="form-group mb-0"><label>Close on</label><input class="form-control" name="closes_at" type="datetime-local" required></div>
            <small class="form-text text-muted">Stakeholders can submit and edit appraisals only between these dates and times.</small>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Save edition</button></div>
    </form></div>
</div>

@foreach($editions as $edition)
<div class="modal fade" id="editEdition{{ $edition->id }}" tabindex="-1" role="dialog" aria-labelledby="editEditionTitle{{ $edition->id }}" aria-hidden="true">
    <div class="modal-dialog" role="document"><form class="modal-content" method="POST" action="{{ route('stakeholderappraisals.editions.update', $edition) }}">
        @csrf @method('PUT')
        <div class="modal-header"><h5 class="modal-title" id="editEditionTitle{{ $edition->id }}">Edit {{ $edition->name }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">
            <div class="form-group"><label>Edition name</label><input class="form-control" name="name" value="{{ $edition->name }}" required maxlength="100"></div>
            <div class="form-group"><label>Year</label><input class="form-control" name="year" type="number" min="2000" max="2200" value="{{ $edition->year }}" required></div>
            <div class="form-group"><label>Open from</label><input class="form-control" name="opens_at" type="datetime-local" value="{{ $edition->opens_at?->format('Y-m-d\TH:i') }}" required></div>
            <div class="form-group mb-0"><label>Close on</label><input class="form-control" name="closes_at" type="datetime-local" value="{{ $edition->closes_at?->format('Y-m-d\TH:i') }}" required></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
    </form></div>
</div>
@endforeach
@endsection
