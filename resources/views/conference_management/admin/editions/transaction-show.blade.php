@extends('layouts.conference')

@section('title', 'Transaction '.$transaction->transid)
@section('active')
<li class="breadcrumb-item"><a href="{{ route('conference.transactions', $edition->id) }}">{{ $edition->conference_theme }} Transactions</a></li>
<li class="breadcrumb-item">{{ $transaction->transid }}</li>
@endsection

@section('content2')
<style>
.transaction-detail { padding:24px; background:#f6f8fb; }
.transaction-detail__header { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:20px; margin-bottom:22px; }
.transaction-detail__header h2 { margin:0 0 7px; color:#203a5c; font-size:25px; font-weight:600; }
.transaction-detail__header p { margin:0; color:#7a879b; font-size:13px; overflow-wrap:anywhere; }
.transaction-detail__eyebrow { display:block; margin-bottom:8px; color:#6480a0; font-size:10px; font-weight:700; letter-spacing:.1em; text-transform:uppercase; }
.transaction-detail__actions { display:flex; align-items:center; flex-wrap:wrap; gap:8px; }
.transaction-detail__actions form { margin:0; }
.transaction-detail__actions .btn { font-size:12px; padding:10px 13px; border-radius:7px; }
.transaction-detail__summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:22px; }
.transaction-detail__stat { padding:18px; border:1px solid #e2e9f2; border-radius:12px; background:white; }
.transaction-detail__stat > span:not(.badge) { display:block; color:#7a879b; font-size:12px; margin-bottom:10px; }
.transaction-detail__stat > strong { display:block; color:#28486f; font-size:17px; overflow-wrap:anywhere; }
.transaction-detail__grid { display:grid; grid-template-columns:minmax(0,1.6fr) minmax(300px,1fr); gap:20px; align-items:start; }
.transaction-detail__card { margin-bottom:20px; border:1px solid #e2e9f2; border-radius:12px; background:white; overflow:hidden; }
.transaction-detail__card h3 { margin:0; padding:19px 22px; border-bottom:1px solid #edf1f6; color:#29415f; font-size:17px; font-weight:600; }
.transaction-detail__body { padding:22px; }
.transaction-detail__rows { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:22px; }
.transaction-detail__item { min-width:0; }
.transaction-detail__item > span { display:block; margin-bottom:6px; color:#7a879b; font-size:12px; }
.transaction-detail__item strong { color:#30435e; font-size:14px; font-weight:500; overflow-wrap:anywhere; }
.transaction-detail__item--wide { grid-column:1 / -1; }
.transaction-detail__amount { display:flex; justify-content:space-between; gap:16px; padding:14px 0; border-bottom:1px solid #edf1f6; color:#7a879b; font-size:13px; }
.transaction-detail__amount strong { color:#30435e; white-space:nowrap; font-weight:500; }
.transaction-detail__amount--total { border-bottom:0; font-weight:600; color:#29415f; }
.transaction-detail__amount--total strong { color:#294b75; font-size:22px; font-weight:600; }
.transaction-detail__toolbar { display:flex; flex-wrap:wrap; gap:8px; margin-top:16px; }
.transaction-detail__toolbar .btn { font-size:12px; }
.transaction-detail__toolbar form { margin:0; }
.transaction-detail__empty { margin:0; color:#7a879b; font-size:13px; }
.transaction-detail__response { margin-bottom:0; }
.transaction-detail__response summary { display:flex; justify-content:space-between; align-items:center; gap:16px; padding:19px 22px; color:#29415f; cursor:pointer; font-size:14px; font-weight:600; list-style:none; }
.transaction-detail__response summary::after { content:'+'; font-size:22px; color:#7791b2; }
.transaction-detail__response[open] summary::after { content:'−'; }
.transaction-detail__response summary small { display:block; font-size:12px; font-weight:400; color:#7a879b; margin-top:5px; }
.transaction-detail pre { max-height:360px; margin:0; padding:16px; overflow:auto; border:1px solid #e5eaf1; border-radius:8px; background:#f6f8fb; color:#465c78; font-size:12px; line-height:1.6; white-space:pre-wrap; overflow-wrap:anywhere; }
@media(max-width:991px) { .transaction-detail__grid { grid-template-columns:1fr; } }
@media(max-width:575px) { .transaction-detail { padding:16px; } .transaction-detail__summary { grid-template-columns:repeat(2,minmax(0,1fr)); } .transaction-detail__rows { grid-template-columns:1fr; } .transaction-detail__header h2 { font-size:22px; } }
</style>

<div class="content-body transaction-detail">

    <header class="transaction-detail__header">
        <div>
            <span class="transaction-detail__eyebrow">Conference payment</span>
            <h2>{{ $transaction->name ?: 'Transaction details' }}</h2>
            <p>Reference {{ $transaction->transid }} · {{ $transaction->created_at?->format('d M Y, g:i a') }}</p>
        </div>
        <div class="transaction-detail__actions">
            <a class="btn btn-outline-secondary" href="{{ route('conference.transactions', $edition->id) }}"><i class="fa fa-arrow-left mr-1" aria-hidden="true"></i>Back to transactions</a>
            @if(auth()->user()->role == 1 && $transaction->status === 'Complete' && $transaction->user_id)
                <a class="btn btn-outline-primary" href="{{ route('conference.participants.edit', ['id' => $transaction->id, 'edition' => $edition->id]) }}"><i class="fa fa-user mr-1" aria-hidden="true"></i>View registration</a>
            @endif
            <a class="btn btn-primary" href="{{ route('conference.transactions.receipt', [$edition->id, $transaction->id]) }}"><i class="fa fa-download mr-1" aria-hidden="true"></i>Download receipt</a>
            @if(auth()->user()->conference_role === 'superadmin' && $transaction->status !== 'Complete')
                <button class="btn btn-info" type="button" data-toggle="modal" data-target="#editTransactionModal">Update transaction</button>
            @endif
            @if(auth()->user()->conference_role === 'superadmin' && $transaction->status !== 'Complete')
                <form method="POST" action="{{ route('conference.transactions.resolve', [$edition->id, $transaction->id]) }}" onsubmit="return confirm('Resolve this transaction and complete its registration if the provider confirms payment?')">
                    @csrf
                    <button class="btn btn-success" type="submit">Resolve transaction</button>
                </form>
            @endif
        </div>
    </header>

    <div class="transaction-detail__summary">
        <div class="transaction-detail__stat"><span>Payment status</span><span class="badge {{ $transaction->status === 'Complete' ? 'badge-light-success' : 'badge-light-warning' }}">{{ $transaction->status }}</span></div>
        <div class="transaction-detail__stat"><span>Registration status</span><strong>{{ $transaction->registration_status ?: '—' }}</strong></div>
        <div class="transaction-detail__stat"><span>Total paid</span><strong>{!! currency_symbol() !!}{{ number_format((float) ($transaction->total_amount ?? $transaction->amount_paid), 2) }}</strong></div>
        <div class="transaction-detail__stat"><span>Registration plan</span><strong>{{ $transaction->conferenceplan?->title ?? $transaction->level ?? '—' }}</strong></div>
    </div>
    <div class="transaction-detail__grid">
        <div>
            <section class="transaction-detail__card">
                <h3>Registrant details</h3>
                <div class="transaction-detail__body transaction-detail__rows">
                    <div class="transaction-detail__item"><span>Registrant</span><strong>{{ $transaction->name ?: '—' }}</strong>
                    </div>
                    <div class="transaction-detail__item"><span>Email</span><strong>{{ $transaction->email ?: '—' }}</strong></div>
                    <div class="transaction-detail__item"><span>Phone</span><strong>{{ $transaction->phone ?: '—' }}</strong></div>
                    <div class="transaction-detail__item"><span>Registration plan</span><strong>{{ $transaction->conferenceplan->title ?? '—' }}</strong></div>
                    <div class="transaction-detail__item"><span>Participant level</span><strong>{{ $transaction->level ?: '—' }}</strong></div>
                    <div class="transaction-detail__item"><span>Registration type</span><strong>{{ ucfirst($transaction->registration_user_type ?? '—') }}</strong></div>
                    <div class="transaction-detail__item"><span>Payment location</span><strong>{{ $transaction->location ?: 'Online' }}</strong></div>
                    <div class="transaction-detail__item"><span>Conference edition</span><strong>{{ $edition->conference_theme }}</strong></div>
                    @if($transaction->remarks)
                        <div class="transaction-detail__item transaction-detail__item--wide"><span>Additional notes</span><strong>{{ $transaction->remarks }}</strong></div>
                    @endif
                </div>
            </section>

            <section class="transaction-detail__card">
                <h3>Conference registration fields</h3>
                <div class="transaction-detail__body transaction-detail__rows">
                    @forelse($transaction->allocationFields as $field)
                        @php
                            $fieldValue = $field->value;
                            if (in_array(strtolower($field->key), ['chapter', 'chapter_id'], true) && $chapterName) {
                                $fieldValue = $chapterName;
                            }
                        @endphp
                        <div class="transaction-detail__item">
                            <span>{{ \Illuminate\Support\Str::headline($field->key) }}</span>
                            <strong>{{ $fieldValue ?: '—' }}</strong>
                        </div>
                    @empty
                        <p class="transaction-detail__empty">No additional registration fields were recorded.</p>
                    @endforelse
                </div>
            </section>


        </div>

        <aside>
            <section class="transaction-detail__card">
                <h3>Payment breakdown</h3>
                <div class="transaction-detail__body">
                    <div class="transaction-detail__item"><span>Provider</span><strong>{{ $transaction->paymentprovider->name ?? '—' }}</strong></div>
                    <div class="transaction-detail__item" style="margin-top:16px"><span>Provider reference</span><strong>{{ $transaction->provider_reference ?: 'Not available' }}</strong></div>
                    <div class="transaction-detail__amount" style="margin-top:14px"><span>Registration amount</span><strong>{!! currency_symbol() !!}{{ number_format((float) $transaction->amount_paid, 2) }}</strong></div>
                    <div class="transaction-detail__amount"><span>Provider charge</span><strong>{!! currency_symbol() !!}{{ number_format((float) $transaction->provider_charge, 2) }}</strong></div>
                    <div class="transaction-detail__amount transaction-detail__amount--total"><span>Total paid</span><strong>{!! currency_symbol() !!}{{ number_format((float) ($transaction->total_amount ?? $transaction->amount_paid), 2) }}</strong></div>

                    @if($isOnlinePayment && auth()->user()->conference_role === 'superadmin')
                        <div class="transaction-detail__toolbar">
                            <form id="provider-requery-form" method="POST" action="{{ route('conference.transactions.requery-provider', [$edition->id, $transaction->id]) }}">
                                @csrf
                                <button id="provider-requery-button" class="btn btn-info" type="submit">Requery provider</button>
                            </form>
                        </div>
                        <small class="text-muted d-block mt-2">Retrieve the latest payment verification response.</small>
                    @elseif(strtolower($transaction->location ?? 'online') === 'on site')
                        <small class="text-muted d-block mt-2">Provider requery is unavailable for on-site payments.</small>
                    @endif
            <details id="provider-response-panel" class="transaction-detail__card transaction-detail__response mt-2" open>
                <summary><div>Provider response<small>View the recorded payment verification details.</small></div></summary>
                <div class="transaction-detail__body">
                    @if($transaction->api_response)
                        <pre id="provider-response-json" aria-live="polite">{{ json_encode($transaction->api_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    @else
                        <pre id="provider-response-json" aria-live="polite" hidden></pre>
                        <p id="provider-response-empty" class="transaction-detail__empty">No provider response has been recorded.</p>
                    @endif
                </div>
            </details>
                </div>
            </section>

            @if($transaction->resolved_at)
                <section class="transaction-detail__card">
                    <h3>Resolution record</h3>
                    <div class="transaction-detail__body transaction-detail__rows">
                        <div class="transaction-detail__item"><span>Resolved by</span><strong>{{ $transaction->resolvedBy->fullname ?? 'System' }}</strong></div>
                        <div class="transaction-detail__item"><span>Resolved at</span><strong>{{ $transaction->resolved_at->format('d M Y, g:i a') }}</strong></div>
                    </div>
                </section>
            @endif
        </aside>
    </div>

</div>

@if(auth()->user()->conference_role === 'superadmin' && $transaction->status !== 'Complete')
    <div class="modal fade" id="editTransactionModal" tabindex="-1" role="dialog" aria-labelledby="editTransactionModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <form method="POST" action="{{ route('conference.transactions.update', $transaction->id) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="editTransactionModalTitle">Update transaction</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3"><label for="edit-name">Name</label><input id="edit-name" class="form-control" type="text" name="name" value="{{ $transaction->name }}"></div>
                            <div class="col-md-6 mb-3"><label for="edit-email">Email</label><input id="edit-email" class="form-control" type="email" name="email" value="{{ $transaction->email }}"></div>
                            <div class="col-md-6 mb-3"><label for="edit-phone">Phone</label><input id="edit-phone" class="form-control" type="text" name="phone" value="{{ $transaction->phone }}"></div>
                            <div class="col-md-6 mb-3"><label for="edit-transid">Transaction ID</label><input id="edit-transid" class="form-control" type="text" name="transid" value="{{ $transaction->transid }}"></div>
                            <div class="col-md-6 mb-3"><label for="edit-amount-paid">Registration amount</label><input id="edit-amount-paid" class="form-control" type="number" step="0.01" name="amount_paid" value="{{ $transaction->amount_paid }}"></div>
                            <div class="col-md-6 mb-3"><label for="edit-total-amount">Total amount</label><input id="edit-total-amount" class="form-control" type="number" step="0.01" name="total_amount" value="{{ $transaction->total_amount }}"></div>
                            <div class="col-md-6 mb-3"><label for="edit-provider-charge">Provider charge</label><input id="edit-provider-charge" class="form-control" type="number" step="0.01" name="provider_charge" value="{{ $transaction->provider_charge }}"></div>
                            <div class="col-md-6 mb-3"><label for="edit-slot">Slots</label><input id="edit-slot" class="form-control" type="number" min="1" name="slot" value="{{ $transaction->slot }}"></div>
                            <div class="col-md-6 mb-3">
                                <label for="edit-registration-type">Registration user type</label>
                                <select id="edit-registration-type" name="registration_user_type" class="form-control">
                                    <option value="participant" @selected($transaction->registration_user_type === 'participant')>Participant</option>
                                    <option value="moderator" @selected($transaction->registration_user_type === 'moderator')>Moderator</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" type="submit">Save transaction</button>
                        <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('provider-requery-form');
    if (!form) return;

    const button = document.getElementById('provider-requery-button');
    const output = document.getElementById('provider-response-json');
    const empty = document.getElementById('provider-response-empty');
    const responsePanel = document.getElementById('provider-response-panel');

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        responsePanel.open = true;
        output.hidden = false;
        output.textContent = 'Querying provider…';
        if (empty) empty.hidden = true;
        button.disabled = true;
        button.textContent = 'Querying provider…';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value
                },
                body: new FormData(form)
            });
            const result = await response.json();

            output.hidden = false;
            output.textContent = JSON.stringify(
                result.provider_response ?? { message: result.message || 'The provider returned no response.' },
                null,
                2
            );
            if (empty) empty.hidden = true;
        } catch (error) {
            output.hidden = false;
            output.textContent = JSON.stringify({ message: 'The provider query could not be completed. Please try again.' }, null, 2);
            if (empty) empty.hidden = true;
        } finally {
            button.disabled = false;
            button.textContent = 'Requery provider';
        }
    });
});
</script>
@endpush
@endsection
