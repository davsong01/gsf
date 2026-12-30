@extends('layouts.dashboard')
@section('title', 'Upload new material')
@section('item')
<li class="breadcrumb-item"> <a href="{{ route('materials.index',['edition'=>$edition]) }}">Materials</a></li>
@endsection
@section('active')
<li class="breadcrumb-item">Upload Material</li>
@endsection
@section('content')
<div class="content-body">
    <!-- Basic Inputs start -->
    <section id="basic-input">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Upload new material</h4>
                        @include('includes.alerts')
                    </div>
                    <div class="card-content">
                        <div class="card-body">
                            <form action="{{ route('materials.store',['edition'=>$edition]) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="col-md-12 col-sm-12">
                                <fieldset class="form-group">
                                    <label for="type">Material type</label>
                                    <select class="form-control" id="type" name="type" required>
                                        <option value="pdf" @selected(old('type', 'pdf') === 'pdf')>PDF</option>
                                        <option value="audio" @selected(old('type') === 'audio')>Audio</option>
                                        <option value="video" @selected(old('type') === 'video')>YouTube video</option>
                                    </select>
                                    @error('type')<small class="text-danger">{{ $message }}</small>@enderror
                                </fieldset>

                                <fieldset class="form-group {{ old('type', 'pdf') === 'video' ? 'd-none' : '' }}" id="file-field">
                                    <label for="files">Upload files (you can select multiple)</label>
                                    <input type="file" class="form-control" id="files" name="files[]" multiple accept=".pdf">
                                    <small class="text-muted" id="file-help">PDF files, up to 50 MB each.</small>
                                    @error('files')<small class="text-danger">{{ $message }}</small>@enderror
                                    @error('files.*')<small class="text-danger">{{ $message }}</small>@enderror
                                </fieldset>

                                <fieldset class="form-group {{ old('type', 'pdf') === 'video' ? '' : 'd-none' }}" id="video-fields">
                                    <label for="name">Video title</label>
                                    <input type="text" class="form-control mb-1" id="name" name="name" value="{{ old('name') }}" maxlength="255" placeholder="Optional title">
                                    <label for="url">YouTube video link</label>
                                    <input type="url" class="form-control" id="url" name="url" value="{{ old('url') }}" placeholder="https://www.youtube.com/watch?v=...">
                                    @error('url')<small class="text-danger">{{ $message }}</small>@enderror
                                </fieldset>

                                <fieldset class="form-group">
                                    <label for="status">Status</label>
                                    <select class="form-control" id="status" name="status" required>
                                        <option value="active" @selected(old('status', 'active') === 'active')>Active (visible to participants)</option>
                                        <option value="inactive" @selected(old('status') === 'inactive')>Inactive (hidden from participants)</option>
                                    </select>
                                    @error('status')<small class="text-danger">{{ $message }}</small>@enderror
                                </fieldset>

                                <button class="btn btn-primary" style="width:100%" type="submit">Submit</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Basic Inputs end -->          
</div>
<script>
    (() => {
        const type = document.getElementById('type');
        const fileField = document.getElementById('file-field');
        const videoFields = document.getElementById('video-fields');
        const files = document.getElementById('files');
        const fileHelp = document.getElementById('file-help');
        const url = document.getElementById('url');

        const updateFields = () => {
            const isVideo = type.value === 'video';
            fileField.classList.toggle('d-none', isVideo);
            videoFields.classList.toggle('d-none', !isVideo);
            files.required = !isVideo;
            url.required = isVideo;
            files.accept = type.value === 'audio' ? '.mp3,.wav,.m4a,.aac,.ogg,.flac' : '.pdf';
            fileHelp.textContent = type.value === 'audio'
                ? 'Audio files: MP3, WAV, M4A, AAC, OGG, or FLAC, up to 50 MB each.'
                : 'PDF files, up to 50 MB each.';
        };

        type.addEventListener('change', updateFields);
        updateFields();
    })();
    </script>
@endsection
