@extends('layouts.dashboard')

@section('title', 'Conference Volunteers')
@section('active')
    <li class="breadcrumb-item"><a href="{{ route('enquiries.index') }}">Enquiries</a></li>
    <li class="breadcrumb-item active" aria-current="page">Conference Volunteers</li>
@endsection
@section('extra_styles')
    <link rel="stylesheet" href="{{ versionedAsset('assets/css/admin-enquiries.css') }}">
@endsection

@section('content')
    <div class="content-body enquiries-workspace">
        <header class="enquiries-hero">
            <div>
                <h1>Conference Volunteers</h1>
                <p>Review applications for the GSF conference media team.</p>
            </div>
            <div class="enquiries-count">
                <strong>{{ number_format($applications->total()) }}</strong>
                <span>{{ Str::plural('application', $applications->total()) }}</span>
            </div>
        </header>

        <section class="enquiries-panel" aria-labelledby="volunteer-submissions-title">
            <div class="enquiries-panel__head">
                <div>
                    <h2 id="volunteer-submissions-title">Submissions</h2>
                    @if($applications->total())
                        <p>Showing {{ $applications->firstItem() ?? 0 }}–{{ $applications->lastItem() ?? 0 }} of {{ number_format($applications->total()) }} applications.</p>
                    @endif
                </div>
                <a class="btn btn-primary" href="{{ route('enquiries.volunteers.export') }}">
                    <i class="fa fa-file-excel-o" aria-hidden="true"></i> Export Excel
                </a>
            </div>

            @if($applications->isNotEmpty())
                @include('admin.enquiries.bulk-actions', ['action' => route('enquiries.volunteers.bulk-action')])
            @endif
            <div class="enquiries-table-wrap" role="region" aria-labelledby="volunteer-submissions-title" tabindex="0">
                <table class="enquiries-table enquiries-table--volunteers">
                    <thead>
                        <tr>
                            <th scope="col" class="enquiries-table__check">
                                @if($applications->isNotEmpty())
                                    <input type="checkbox" data-enquiries-select-all aria-label="Select all entries on this page">
                                @endif
                            </th>
                            <th scope="col">ID</th>
                            @foreach($fields as $label)
                                <th scope="col">{{ $label }}</th>
                            @endforeach
                            <th scope="col">Submitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($applications as $application)
                            <tr>
                                <td class="enquiries-table__check">
                                    <input type="checkbox" name="ids[]" value="{{ $application->id }}" form="enquiries-bulk-form"
                                        aria-label="Select volunteer application {{ $application->id }} from {{ $application->fieldValue('name') }}">
                                </td>
                                <td>{{ $application->id }}</td>
                                @foreach($fields as $key => $label)
                                    @php($value = $application->fieldValue($key))
                                    <td @class(['enquiries-person' => $key === 'name', 'enquiries-place' => $key === 'fellowship'])>
                                        @if($key === 'name')
                                            <strong>{{ $value }}</strong>
                                        @elseif($key === 'portfolio' && Str::isUrl($value ?? '', ['http', 'https']))
                                            <a href="{{ $value }}" target="_blank" rel="noopener noreferrer">View portfolio <span aria-hidden="true">↗</span></a>
                                        @else
                                            {{ $value ?? '—' }}
                                        @endif
                                    </td>
                                @endforeach
                                <td class="enquiries-table__date">{{ $application->created_at->format('d M Y, g:i A') }}</td>
                            </tr>
                        @empty
                            <tr><td class="enquiries-empty" colspan="{{ count($fields) + 3 }}">No volunteer applications have been received yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($applications->hasPages())
                <div class="enquiries-pagination">{{ $applications->links('pagination::bootstrap-4') }}</div>
            @endif
        </section>
    </div>
@endsection
