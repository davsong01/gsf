@extends('layouts.dashboard')
@section('title', 'Download Conference Materials')
@section('item')
<li class="breadcrumb-item"><a href="{{ route('conferencemanagement.show', ['conferencemanagement'=>$payment, 'edition'=>$edition->id]) }}">{{ $edition->conference_theme }}</a></li>
@endsection
@section('active')
<li class="breadcrumb-item">Conference Materials</li>
@endsection
@section('content')
<div class="content-body">
    <!-- Zero configuration table -->
    <section id="basic-datatable">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">All {{ $edition->conference_theme }}'s' Conference materials</h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body card-dashboard">
                            <div class="table-responsive">
                                <table class="table zero-configuration">
                                    <thead>
                                        <tr>
                                            <th>S/N</th>
                                            <th>Name</th>
                                            <th>Type</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($materials as $material)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $material->name }}</td>
                                            <td>{{ ucfirst($material->type ?? 'pdf') }}</td>
                                            <td>
                                                @if(($material->type ?? 'pdf') === 'video')
                                                    @if($material->youtubeEmbedUrl())
                                                        <div style="width:min(100%, 560px); aspect-ratio:16/9;">
                                                            <iframe src="{{ $material->youtubeEmbedUrl() }}" title="{{ $material->name }}" style="width:100%; height:100%; border:0;" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                                                        </div>
                                                    @else
                                                        <a href="{{ $material->url }}" target="_blank" rel="noopener">Watch on YouTube</a>
                                                    @endif
                                                @else
                                                    <a class="actions" title="Download {{ strtolower($material->type ?? 'pdf') }}" href="{{ route('materials.show', $material->id) }}"><i class="bx bxs-download actions"></i> Download {{ strtoupper($material->type ?? 'pdf') }}</a>
                                                @endif
                                            </td>
                                        </tr>

                                        @endforeach
                                        @if($materials->isEmpty())
                                            <tr><td colspan="4" class="text-center text-muted">There are no active materials for this conference yet.</td></tr>
                                        @endif
                                    </tbody>

                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!--/ Zero configuration table -->
</div>
@endsection
