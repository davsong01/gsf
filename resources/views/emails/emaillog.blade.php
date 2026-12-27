@extends('layouts.dashboard')

@section('extra_styles')
<style>
    .btn i{
        top: 0px !important;
    }
    .email-log-stats { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:20px; }
    .email-log-stat { display:block; padding:14px 16px; border:1px solid #dce4ee; border-radius:10px; color:#273949; }
    .email-log-stat:hover, .email-log-stat[aria-current] { border-color:#3159a5; background:#f2f6ff; color:#253f76; }
    .email-log-stat span { display:block; }
    .email-log-stat strong { display:block; margin-top:4px; font-size:1.65rem; line-height:1.1; }
    @media (max-width: 575px) { .email-log-stats { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    .email-log-filters { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 174px),1fr)); gap:12px 16px; }
    .email-log-filters label { display:block; margin-bottom:.35rem; }
    .email-log-filters__actions { grid-column:1 / -1; display:flex; flex-wrap:wrap; gap:8px; }
    .email-log-results { margin:0 0 1rem; }
    .email-log-paginator { overflow-x:auto; }
    .email-log-preview { display:inline-block; max-width:360px; color:#53647a; font-size:12px; line-height:1.5; }
    .email-log-modal .modal-content { overflow:hidden; border:0; border-radius:14px; }
    .email-log-modal .modal-header,.email-log-modal .modal-footer { padding:15px 20px; border-color:#e8edf1; }
    .email-log-modal__body { max-height:70vh; overflow:auto; padding:20px; }
    .email-log-modal__meta { display:grid; gap:8px; }
    .email-log-modal__meta div { display:grid; grid-template-columns:100px minmax(0,1fr); gap:10px; font-size:12px; }
    .email-log-modal__meta span { color:#718096; font-weight:700; }
    .email-log-modal__meta strong { color:#243b56; overflow-wrap:anywhere; }
    .email-log-modal__content { color:#283b51; font-size:14px; line-height:1.65; overflow-wrap:anywhere; }
    .email-log-modal__content table { max-width:100%; border-collapse:collapse; }
    .email-log-modal__content td { padding:5px 9px 5px 0; vertical-align:top; }
</style>
@endsection

@section('title', 'Email Logs')

@section('active')
<li class="breadcrumb-item">Email Logs</li>
@endsection

@section('content')
<div class="content-body">
    <section id="basic-datatable">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Email Logs</h4>
                    </div>

                    <div class="card-content">
                        <div class="card-body card-dashboard">

                            @php
                                $statuses = ['sent' => 'Sent', 'pending' => 'Pending', 'failed' => 'Failed'];
                                $statParams = array_filter(\Illuminate\Support\Arr::except($filters, ['status']), fn ($value) => $value !== null);
                            @endphp

                            <section class="email-log-stats" aria-label="Email statistics">
                                @foreach(['' => 'Total emails'] + $statuses as $value => $label)
                                    <a class="email-log-stat" href="{{ route('criticalEmail.index', $value === '' ? $statParams : $statParams + ['status' => $value]) }}"
                                        @if(($filters['status'] ?? '') === $value) aria-current="true" @endif>
                                        <span>{{ $label }}</span>
                                        <strong>{{ number_format($value === '' ? $statusCounts->sum() : $statusCounts->get($value, 0)) }}</strong>
                                    </a>
                                @endforeach
                            </section>

                            <form method="GET" action="{{ route('criticalEmail.index') }}" class="email-log-filters border-bottom pb-2 mb-2" aria-label="Filter email logs">
                                <div>
                                    <label for="email-filter-subject">Subject</label>
                                    <input class="form-control" id="email-filter-subject" name="subject" type="search"
                                        maxlength="255" value="{{ $filters['subject'] ?? '' }}" placeholder="Search subject">
                                </div>
                                <div>
                                    <label for="email-filter-recipient">Recipient email</label>
                                    <input class="form-control" id="email-filter-recipient" name="recipient" type="search"
                                        maxlength="255" value="{{ $filters['recipient'] ?? '' }}" placeholder="Search email">
                                </div>
                                <div>
                                    <label for="email-filter-status">Delivery status</label>
                                    <select class="form-control" id="email-filter-status" name="status" data-native-select>
                                        <option value="">All statuses</option>
                                        @foreach($statuses as $value => $label)
                                            <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="email-filter-type">Email type</label>
                                    <select class="form-control" id="email-filter-type" name="type" data-native-select>
                                        <option value="">All types</option>
                                        @foreach($types as $type)
                                            <option value="{{ $type }}" @selected(($filters['type'] ?? null) === $type)>{{ Str::headline($type) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="email-filter-from">Logged from</label>
                                    <input class="form-control" id="email-filter-from" type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}">
                                </div>
                                <div>
                                    <label for="email-filter-to">Logged through</label>
                                    <input class="form-control" id="email-filter-to" type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}">
                                </div>
                                <div class="email-log-filters__actions">
                                    <button type="submit" class="btn btn-primary">Apply filters</button>
                                    <a href="{{ route('criticalEmail.index') }}" class="btn btn-outline-secondary">Reset</a>
                                </div>
                            </form>

                            <p class="email-log-results">Showing {{ $emails->firstItem() ?? 0 }}–{{ $emails->lastItem() ?? 0 }} of {{ number_format($emails->total()) }} emails.</p>

                            {{-- Bulk Action Form --}}
                            <form method="POST" action="{{ route('criticalEmail.bulkAction') }}" id="bulkForm">
                                @csrf

                                <div class="row mb-2">
                                    <div class="col-md-4">
                                        <select name="action" class="form-control" required>
                                            <option value="">-- Select Action --</option>
                                            <option value="resend">Resend Selected</option>
                                            <option value="delete">Delete Selected</option>
                                        </select>
                                    </div>

                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-primary"
                                            onclick="return confirm('Are you sure you want to perform this action?')">
                                            Apply
                                        </button>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>
                                                    <input type="checkbox" id="selectAll" aria-label="Select all emails on this page" @disabled($emails->isEmpty())>
                                                </th>
                                                <th>S/N</th>
                                                <th>Type</th>
                                                <th>Subject</th>
                                                <th>Recipient</th>
                                                <th>Preview</th>
                                                <th>Error(s)</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($emails as $email)
                                                <tr>
                                                    <td>
                                                        <input type="checkbox" name="emails[]" value="{{ $email->id }}" class="row-checkbox" aria-label="Select email {{ $email->id }}">
                                                    </td>

                                                    <td>{{ $emails->firstItem() + $loop->index }}</td>

                                                    <td>
                                                        {{ $email->type }} <br>
                                                        <small>
                                                            @if($email->delivery_status === 'sent')
                                                                <span class="text-success">Sent @if($email->sent_at) at {{ $email->sent_at }} @endif</span><br>
                                                            @elseif($email->delivery_status === 'failed')
                                                                <span class="text-danger">Failed</span><br>
                                                            @else
                                                                <span class="text-warning">Pending</span><br>
                                                            @endif
                                                            <br>
                                                            Logged at: {{ $email->created_at }}
                                                        </small>
                                                    </td>

                                                    <td>{{ $email->subject }}</td>

                                                    <td>{{ $email->recipient }}</td>

                                <td>
                                    <span class="email-log-preview">{{ \Illuminate\Support\Str::limit(strip_tags($email->content), 150) }}</span><br>
                                    <button type="button" class="btn btn-info btn-sm mt-1" data-target="#emailModal{{ $email->id }}" data-toggle="modal">
                                                            <i class="fa fa-eye"></i>
                                        View full email
                                    </button>
                                                    </td>

                                                    <td><span style="color:red">{{ $email->errors }}</span></td>

                                                    <td style="padding-left: 5px;padding-right: 5px;">
                                                        <a class="actions" data-toggle="tooltip" title="Resend"
                                                           href="{{ route('criticalEmail.show', $email->id) }}">
                                                            <i class="fa fa-envelope actions"></i>
                                                        </a>

                                                        <a class="actions" data-toggle="tooltip"
                                                           onclick="return confirm('Are you really sure?');"
                                                           href="{{ route('CriticalEmail.delete', $email->id) }}">
                                                            <i class="fa fa-trash actions"></i>
                                                        </a>
                                                    </td>
                                                </tr>

                                            @empty
                                                <tr><td colspan="8" class="text-center text-muted py-3">
                                                    {{ collect($filters)->filter(fn ($value) => $value !== null)->isNotEmpty() ? 'No emails match these filters.' : 'No emails have been logged yet.' }}
                                                </td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </form>
                            {{-- End Bulk Form --}}
                            @if($emails->hasPages())
                                <div class="email-log-paginator">{{ $emails->links('pagination::bootstrap-4') }}</div>
                            @endif

                            @foreach($emails as $email)
                                <div class="modal fade email-log-modal" id="emailModal{{ $email->id }}" tabindex="-1" role="dialog" aria-labelledby="emailModalTitle{{ $email->id }}" aria-hidden="true">
                                    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h4 class="modal-title" id="emailModalTitle{{ $email->id }}">Email preview</h4>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                            </div>
                                            <div class="modal-body email-log-modal__body">
                                                <div class="email-log-modal__meta">
                                                    <div><span>Subject</span><strong>{{ $email->subject }}</strong></div>
                                                    <div><span>Recipient</span><strong>{{ $email->recipient }}</strong></div>
                                                    <div><span>Type</span><strong>{{ $email->type }}</strong></div>
                                                </div>
                                                <hr>
                                                <div class="email-log-modal__content">{!! $email->content !!}</div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-light border" data-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@section('extra_scripts')
<script>
document.getElementById('selectAll').addEventListener('change', function () {
    const checkboxes = document.querySelectorAll('.row-checkbox');
    checkboxes.forEach(cb => cb.checked = this.checked);
});
</script>
@endsection
