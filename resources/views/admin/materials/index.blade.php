@extends('layouts.conference')
@section('title', 'Materials')
@section('active')
<li class="breadcrumb-item">Conference Materials</li>
@endsection
@section('content2')
<style>
    .materials-card .card-header { display:flex; align-items:center; justify-content:space-between; gap:16px; }
    .materials-card .card-header .card-title { margin:0; }
    .materials-table { min-width:760px; }
    .materials-table th:first-child, .materials-table td:first-child { width:72px; }
    .materials-table th:nth-child(2) { width:42%; }
    .materials-table th:nth-child(3) { width:14%; }
    .materials-table th:nth-child(4) { width:16%; }
    .materials-table th:last-child { width:190px; }
    .material-name { display:block; color:#1d2d48; font-weight:700; }
    .material-url { display:block; max-width:520px; margin-top:4px; overflow:hidden; color:#8490a1; font-size:11px; text-overflow:ellipsis; white-space:nowrap; }
    .material-type { display:inline-flex; padding:5px 9px; border-radius:999px; color:#315f87; background:#edf5fb; font-size:11px; font-weight:700; }
    .material-actions { display:flex; align-items:center; gap:7px; white-space:nowrap; }
    .material-actions .btn { display:inline-flex; align-items:center; gap:6px; }
    @media (max-width: 575px) { .materials-card .card-header { align-items:flex-start; flex-direction:column; } }
</style>
<div class="content-body">
    <section id="basic-datatable">
        <div class="row">
            <div class="col-12">
                <div class="card materials-card">
                    <div class="card-header">
                        <div>
                            <h4 class="card-title">All materials</h4>
                            <small class="text-muted">Files and video links shared with conference participants.</small>
                        </div>
                        @if(auth()->user()->conference_role == 'superadmin')
                            <a href="{{ route('materials.create',['edition'=>$edition]) }}" class="btn btn-primary"><i class="fa fa-plus mr-1" aria-hidden="true"></i>Upload new material</a>
                        @endif
                    </div>
                    <div class="card-content">
                        <div class="card-body card-dashboard">
                            <div class="table-responsive">
                                <table class="table zero-configuration materials-table">
                                    <thead>
                                        <tr>
                                            <th>S/N</th>
                                            <th>Name</th>
                                            <th>Type</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($materials as $material)
                                            @php $materialType = $material->type ?? 'pdf'; @endphp
                                            <tr>
                                                <td>{{ $count++ }}</td>
                                                <td>
                                                    <span class="material-name">{{ $material->name }}</span>
                                                    @if($materialType === 'video' && $material->url)
                                                        <a class="material-url" href="{{ $material->url }}" target="_blank" rel="noopener">{{ $material->url }}</a>
                                                    @endif
                                                </td>
                                                <td><span class="material-type">{{ $materialType === 'video' ? 'YouTube video' : ucfirst($materialType) }}</span></td>
                                                <td>
                                                    <span class="badge {{ ($material->status ?? 'active') === 'active' ? 'badge-success' : 'badge-secondary' }}">{{ ucfirst($material->status ?? 'active') }}</span>
                                                </td>
                                                <td>
                                                    <div class="material-actions">
                                                        <button type="button" class="btn btn-sm btn-outline-primary js-edit-material"
                                                            data-toggle="modal" data-target="#editMaterialModal"
                                                            data-update-url="{{ route('materials.update', $material->id) }}"
                                                            data-name="{{ $material->name }}"
                                                            data-type="{{ $materialType }}"
                                                            data-status="{{ $material->status ?? 'active' }}"
                                                            data-url="{{ $material->url }}"
                                                            data-current-file="{{ $material->location ? basename($material->location) : '' }}">
                                                            <i class="fa fa-pencil" aria-hidden="true"></i> Edit
                                                        </button>
                                                        @if($materialType === 'video')
                                                            <a class="btn btn-sm btn-outline-secondary" title="Open YouTube video" href="{{ $material->url }}" target="_blank" rel="noopener"><i class="bx bx-link-external" aria-hidden="true"></i></a>
                                                        @else
                                                            <a class="btn btn-sm btn-outline-secondary" title="Download material" href="{{ route('materials.show', $material->id) }}"><i class="bx bxs-download" aria-hidden="true"></i></a>
                                                        @endif
                                                        @if(auth()->user()->conference_role == 'superadmin')
                                                            <a class="btn btn-sm btn-outline-danger" title="Delete material" onclick="return confirm('Are you sure you want to delete this material?');" href="{{ route('materials.delete', $material->id) }}"><i class="fa fa-trash" aria-hidden="true"></i></a>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<div class="modal fade" id="editMaterialModal" tabindex="-1" role="dialog" aria-labelledby="editMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form id="editMaterialForm" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="edition" value="{{ $edition->id }}">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="editMaterialModalLabel">Edit material</h5>
                    <small class="text-muted">Update the material details and participant visibility.</small>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="editMaterialName">Material name</label>
                        <input class="form-control" id="editMaterialName" name="name" type="text" maxlength="255" required>
                    </div>
                    <div class="form-group">
                        <label for="editMaterialType">Material type</label>
                        <select class="form-control" id="editMaterialType" name="type" required>
                            <option value="pdf">PDF</option>
                            <option value="audio">Audio</option>
                            <option value="video">YouTube video</option>
                        </select>
                    </div>
                    <div class="form-group" id="editMaterialUrlGroup">
                        <label for="editMaterialUrl">YouTube URL</label>
                        <input class="form-control" id="editMaterialUrl" name="url" type="url" maxlength="2048" placeholder="https://www.youtube.com/watch?v=...">
                        <small class="form-text text-muted">Paste a YouTube video link.</small>
                    </div>
                    <div class="form-group" id="editMaterialFileGroup">
                        <label for="editMaterialFile">Replace file <small class="text-muted">(optional unless changing type)</small></label>
                        <input class="form-control-file" id="editMaterialFile" name="material_file" type="file">
                        <small class="form-text text-muted" id="editMaterialFileHelp"></small>
                    </div>
                    <label for="editMaterialStatus">Participant visibility</label>
                    <select class="form-control" id="editMaterialStatus" name="status" required>
                        <option value="active">Active (visible to participants)</option>
                        <option value="inactive">Inactive (hidden from participants)</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var originalMaterialType = 'pdf';
        document.querySelectorAll('.js-edit-material').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('editMaterialForm').action = this.dataset.updateUrl;
                document.getElementById('editMaterialName').value = this.dataset.name;
                document.getElementById('editMaterialType').value = this.dataset.type;
                document.getElementById('editMaterialStatus').value = this.dataset.status;
                $('#editMaterialType, #editMaterialStatus').trigger('change.select2');
                document.getElementById('editMaterialUrl').value = this.dataset.url || '';
                originalMaterialType = this.dataset.type;
                document.getElementById('editMaterialFile').value = '';
                document.getElementById('editMaterialFileHelp').textContent = this.dataset.currentFile
                    ? 'Current file: ' + this.dataset.currentFile + '. Upload a replacement to change it.'
                    : 'Upload a PDF (up to 50 MB) or audio file (up to 50 MB).';
                updateMaterialSourceFields(this.dataset.type);
            });
        });

        var typeField = document.getElementById('editMaterialType');
        var fileField = document.getElementById('editMaterialFile');
        $(typeField).on('change', function () { updateMaterialSourceFields(this.value); });

        function updateMaterialSourceFields(type) {
            var isVideo = type === 'video';
            document.getElementById('editMaterialUrlGroup').classList.toggle('d-none', !isVideo);
            document.getElementById('editMaterialFileGroup').classList.toggle('d-none', isVideo);
            document.getElementById('editMaterialUrl').required = isVideo;
            document.getElementById('editMaterialUrl').disabled = !isVideo;
            fileField.disabled = isVideo;
            fileField.accept = type === 'audio' ? '.mp3,.wav,.m4a,.aac,.ogg,.flac' : '.pdf';
            fileField.required = !isVideo && type !== originalMaterialType;
        }
    });
</script>
@endsection
