@extends('layouts.conference')
@section('title', 'Edit conference registration')
@php
    $participantPlan = $transaction->conferenceplan;
    $participantListUrl = route('conference.participants', ['type' => $participantPlan?->level ?? $transaction->level, 'edition' => $edition->id, 'slug' => $participantPlan?->slug]);
@endphp
@section('item')
<li class="breadcrumb-item"><a href="{{ $participantListUrl }}">{{ $participantPlan?->title ?? 'Participants' }}</a></li>
@endsection
@section('active')
<li class="breadcrumb-item">Edit {{ $transaction->name ?? $transaction->user?->name }}</li>
@endsection
@section('content2')
<style>
.registration-editor { padding:24px; background:#f6f8fb; }
.registration-editor__header { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:18px; margin-bottom:22px; }
.registration-editor__identity { display:flex; align-items:center; gap:14px; }
.registration-editor__avatar { display:flex; align-items:center; justify-content:center; flex:none; width:56px; height:56px; border-radius:16px; background:#e4edfb; color:#315c96; font-size:23px; font-weight:700; overflow:hidden; }
.registration-editor__avatar img { width:100%; height:100%; object-fit:cover; }
.registration-editor h3 { margin:0 0 5px; color:#203a5c; font-size:23px; }
.registration-editor p { margin:0; color:#77869a; }
.registration-editor__summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:22px; }
.registration-editor__stat { padding:16px; border:1px solid #e2e9f2; border-radius:12px; background:white; }
.registration-editor__stat small { display:block; margin-bottom:8px; color:#78869a; }
.registration-editor__stat strong { color:#294b75; overflow-wrap:anywhere; }
.registration-editor__grid { display:grid; grid-template-columns:minmax(0,2fr) minmax(280px,1fr); align-items:start; gap:20px; }
.registration-editor__panel { padding:22px; border:1px solid #e2e9f2; border-radius:12px; background:white; margin-bottom:18px; }
.registration-editor__panel h4 { margin:0 0 8px; font-size:17px; color:#29415f; }
.registration-editor__panel > p { margin-bottom:20px; font-size:13px; }
.registration-editor__details { margin:0; }
.registration-editor__details > div { display:flex; justify-content:space-between; gap:16px; padding:12px 0; border-bottom:1px solid #edf1f6; }
.registration-editor__details dt { font-weight:400; color:#78869a; }
.registration-editor__details dd { margin:0; text-align:right; color:#30435e; overflow-wrap:anywhere; }
.registration-editor__footer { display:flex; justify-content:flex-end; gap:10px; padding-top:16px; border-top:1px solid #e8edf4; }
.registration-editor #paymentResponseBox { max-height:320px; overflow:auto; padding:14px; margin-top:14px; border-radius:8px; background:#f5f7fa; font-size:12px; }
.registration-editor #paymentResponseBox pre { margin:0; white-space:pre-wrap; overflow-wrap:anywhere; font-size:12px; }
.registration-editor summary { cursor:pointer; color:#446b9b; font-weight:500; margin-top:18px; }
@media(max-width:991px) { .registration-editor__grid { grid-template-columns:1fr; } }
@media(max-width:575px) { .registration-editor { padding:16px; } .registration-editor__summary { grid-template-columns:repeat(2,minmax(0,1fr)); } }
</style>
<div class="registration-editor">
    <div class="registration-editor__header">
        <div class="registration-editor__identity">
            <div class="registration-editor__avatar">
                @if($transaction->user?->passport && file_exists(public_path($transaction->user->passport)))
                    <img src="{{ asset($transaction->user->passport) }}" alt="{{ $transaction->name }}">
                @else
                    {{ mb_substr($transaction->name ?? $transaction->user?->name ?? 'P', 0, 1) }}
                @endif
            </div>
            <div><h3>{{ $transaction->name ?? $transaction->user?->name }}</h3><p>{{ $participantPlan?->title ?? $transaction->level }} · {{ $transaction->user?->family_id }}</p></div>
        </div>
        <a href="{{ $participantListUrl }}" class="btn btn-outline-primary"><i class="fa fa-arrow-left mr-1" aria-hidden="true"></i>Back to {{ $participantPlan?->title ?? 'participants' }}</a>
    </div>
    <div class="registration-editor__summary">
        <div class="registration-editor__stat"><small>Payment status</small><span class="badge {{ $transaction->status === 'Complete' ? 'badge-light-success' : 'badge-light-warning' }}">{{ $transaction->status }}</span></div>
        <div class="registration-editor__stat"><small>Registration status</small><strong>{{ $transaction->registration_status }}</strong></div>
        <div class="registration-editor__stat"><small>Total paid</small><strong>{!! currency_symbol() !!}{{ number_format($transaction->total_amount, 2) }}</strong></div>
        <div class="registration-editor__stat"><small>Transaction reference</small>@if(auth()->user()->role == 1)<a href="{{ route('conference.transactions.show', [$edition->id, $transaction->id]) }}" style="font-weight:600; overflow-wrap:anywhere;">{{ $transaction->transid }} <i class="fa fa-arrow-right" aria-hidden="true"></i></a>@else<strong>{{ $transaction->transid }}</strong>@endif</div>
    </div>
    <form action="{{ route('conference.participants.admin.update', ['edition'=>$edition->id, 'id'=>$transaction->id]) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        <div class="registration-editor__grid">
            <div class="registration-editor__panel">
                <h4>Registration details</h4>
                <p>Update this conference registration and its accommodation and service point assignments. Changing gender updates hostel eligibility.</p>
                <div class="row">
                            @include('includes.dashboard.edit_plan_fields')

                            <div class="col-md-6">
                                <fieldset class="form-group @error('passport')is-invalid @enderror">
                                    <label for="passport">Change Passport</label>
                                    <input type= "file"  accept="image/*" class="form-control" name="passport" id="passport">
                                </fieldset>
                            </div>
                            <div class="col-md-6">
                                <fieldset class="form-group">
                                    <label for="conference_plan_id">Conference Registration Plan</label>
                                    <select class="form-control" name="conference_plan_id" id="conference_plan_id" required>
                                        {{-- //include chapter --}}
                                        <option value="">--Select Plan -- </option>
                                        @foreach($plans as $plan)
                                        <option value="{{ $plan->id }}" {{ isset( $transaction->conference_plan_id) && $transaction->conference_plan_id == $plan->id ? 'selected' : ''}}>{{ $plan->title }}</option>
                                        @endforeach
                                    </select>
                                </fieldset>
                            </div>

                            <div class="col-md-6">
                                <fieldset class="form-group">
                                    <label for="hostel_id">Hostel</label>
                                    <select class="form-control" name="hostel_id" id="hostel_id">
                                        <option value="">Select</option>
                                        @foreach($hostels as $hostel)
                                        @if($hostel->capacity > $hostel->allocation || $hostel->id == $transaction->hostel_id)
                                        <option value="{{ $hostel->id ?? $transaction->hostel_id }}" {{ $transaction->hostel_id == $hostel->id ? 'selected' : '' }}>{{ $hostel->name. ' ('.($hostel->capacity - $hostel->allocation). ' participant(s) left) | '.$hostel->type. ' | '. $hostel?->conferencePlan?->title }} ({{ $hostel?->conferencePlan?->level }})</option>
                                        @endif
                                        @endforeach

                                    </select>
                                </fieldset>
                            </div>
                            <div class="col-md-6">
                                <fieldset class="form-group">
                                    <label for="food_id">Service Point</label>
                                    <select class="form-control" name="food_id" id="food_id">
                                        <option value="">Select</option>
                                        @foreach($foods as $food)
                                            @if($food->capacity > $food->allocation || $food->id == $transaction->food_id)
                                            <option value="{{ $food->id ?? $transaction->food_id }}" {{ $transaction->food_id == $food->id ? 'selected' : '' }}>{{ $food->name. ' ('.($food->capacity - $food->allocation). ' participant(s) left) | '.$food->level }}</option>

                                            @endif
                                        @endforeach
                                    </select>
                                </fieldset>
                            </div>
                            <div class="col-md-6">
                                <fieldset class="form-group">
                                    <label for="password">Password</label><small class="text-muted"><i style="color:red"> (Leave blank except you want to reset participant's password)</i></small>
                                    <input type="text" class="form-control" name="password" id="password" value="{{ old('password') }}" placeholder="Enter password">
                                </fieldset>
                            </div>


                </div>
                <div class="registration-editor__footer"><a class="btn btn-outline-secondary" href="{{ $participantListUrl }}">Cancel</a><button class="btn btn-primary" type="submit">Save changes</button></div>
            </div>
            <aside class="registration-editor__panel">
                <h4>Payment details</h4>
                <dl class="registration-editor__details">
                    <div><dt>Provider</dt><dd>{{ $transaction->paymentprovider?->name ?? '—' }}</dd></div>
                    <div><dt>Registration amount</dt><dd>{!! currency_symbol() !!}{{ number_format($transaction->amount_paid, 2) }}</dd></div>
                    <div><dt>Provider charge</dt><dd>{!! currency_symbol() !!}{{ number_format($transaction->provider_charge, 2) }}</dd></div>
                    <div><dt>Registration type</dt><dd>{{ ucfirst($transaction->registration_user_type) }}</dd></div>
                    @if($transaction->moderator?->name)<div><dt>Uploaded by</dt><dd>{{ $transaction->moderator->name }}</dd></div>@endif
                    @if($transaction->registration_user_type === 'moderator')<div><dt>Slots / available</dt><dd>{{ $transaction->slot }} / {{ $transaction->slot - $transaction->slot_filled }}</dd></div>@endif
                </dl>
                <div class="d-flex flex-wrap mt-2" style="gap:8px;">
                    <button type="button" id="queryPaymentBtn" class="btn btn-outline-primary btn-sm">Query payment</button>
                    @if($transaction->status !== 'Complete')<button type="button" id="resolvePaymentBtn" class="btn btn-primary btn-sm">Resolve payment</button>@endif
                </div>
                <details id="paymentDiagnostics"><summary>Provider response</summary><div id="paymentResponseBox"><pre>{{ json_encode($transaction->api_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></div></details>
            </aside>
        </div>
    </form>
</div>
                                <script>
                                    $(document).ready(function () {
                                        const $queryBtn = $('#queryPaymentBtn');
                                        const $resolveBtn = $('#resolvePaymentBtn');
                                        const $box = $('#paymentResponseBox');
                                        const transId = '{{ $transaction->transid ?? "" }}'; // replace as needed

                                        function showLoading(message = 'Processing...') {
                                            document.getElementById('paymentDiagnostics').open = true;
                                            $box.html('<div class="text-center py-3"><i class="fa fa-spinner fa-spin"></i> ' + message + '</div>');
                                        }

                                        function formatJSON(json) {
                                            try {
                                                return $('<pre>').text(JSON.stringify(json, null, 2));
                                            } catch (e) {
                                                return '<span class="text-warning">Invalid JSON response</span>';
                                            }
                                        }

                                        function handleAjax(url, message) {
                                            showLoading(message);

                                            $.ajax({
                                                url: url,
                                                type: 'POST',
                                                data: {
                                                    transid: transId,
                                                    _token: '{{ csrf_token() }}'
                                                },
                                                success: function (response) {
                                                    $box.html(formatJSON(response.message));
                                                    $box.scrollTop($box[0].scrollHeight);
                                                },
                                                error: function (xhr) {
                                                    $box.html('<span class="text-danger">Error: ' + xhr.statusText + '</span>');
                                                }
                                            });
                                        }

                                        $queryBtn.on('click', function () {
                                            handleAjax('{{ route("conference.queryPayment") }}', 'Querying payment...');
                                        });

                                        $resolveBtn.on('click', function () {
                                            handleAjax('{{ route("conference.queryPayment") }}', 'Resolving payment...');
                                        });
                                    });
                                </script>
@endsection
