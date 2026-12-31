@extends('layouts.stakeholderdashboard')

@section('title', 'My Chapters')

@section('active')
<li class="breadcrumb-item">My Chapters</li>
@endsection

@section('extra_styles')
<style>
    .my-chapters { color:#23334c; }
    .my-chapters__hero { display:flex; align-items:flex-end; justify-content:space-between; gap:20px; margin-bottom:22px; padding:26px 28px; border-radius:16px; color:#fff; background:linear-gradient(120deg,#14375d,#17627a); }
    .my-chapters__eyebrow { display:block; margin-bottom:7px; color:#f1d27b; font-size:10px; font-weight:800; letter-spacing:.13em; text-transform:uppercase; }
    .my-chapters__hero h1 { margin:0 0 5px; color:#fff; font-size:25px; font-weight:750; }
    .my-chapters__hero p { margin:0; color:rgba(255,255,255,.78); font-size:13px; }
    .my-chapters__count { flex:0 0 auto; padding:10px 14px; border:1px solid rgba(255,255,255,.2); border-radius:10px; background:rgba(255,255,255,.1); text-align:center; }
    .my-chapters__count strong,.my-chapters__count span { display:block; }
    .my-chapters__count strong { font-size:20px; }
    .my-chapters__count span { color:rgba(255,255,255,.72); font-size:9px; font-weight:750; letter-spacing:.08em; text-transform:uppercase; }
    .my-chapters__panel { overflow:hidden; border:1px solid #e1e8ef; border-radius:14px; background:#fff; box-shadow:0 8px 24px rgba(19,48,78,.05); }
    .my-chapters__panel-head { padding:18px 21px; border-bottom:1px solid #edf1f5; }
    .my-chapters__panel-head h2 { margin:0 0 3px; color:#193554; font-size:16px; font-weight:750; }
    .my-chapters__panel-head p { margin:0; color:#7c8999; font-size:11px; }
    .my-chapters__table { min-width:760px; margin:0; }
    .my-chapters__table th { padding:13px 16px; color:#78869a; background:#f8fafc; font-size:9px; font-weight:850; letter-spacing:.07em; text-transform:uppercase; }
    .my-chapters__table td { padding:16px; border-top:1px solid #edf1f5; vertical-align:middle; }
    .my-chapters__name { display:block; color:#1b3655; font-size:13px; font-weight:800; }
    .my-chapters__meta { display:block; margin-top:4px; color:#8692a2; font-size:10px; }
    .my-chapters__detail { display:block; color:#43546b; font-size:11px; line-height:1.55; overflow-wrap:anywhere; }
    .my-chapters__detail + .my-chapters__detail { margin-top:3px; }
    .my-chapters__stats { display:flex; flex-wrap:wrap; gap:6px; }
    .my-chapters__stat { padding:5px 8px; border-radius:7px; color:#496078; background:#f1f5f9; font-size:10px; white-space:nowrap; }
    .my-chapters__stat strong { color:#173d68; }
    .my-chapters__actions { display:flex; flex-wrap:wrap; gap:6px; }
    .my-chapters__action { display:inline-flex; align-items:center; gap:6px; padding:8px 10px; border:1px solid #dbe5ef; border-radius:7px; color:#245580; background:#fff; font-size:10px; font-weight:750; white-space:nowrap; }
    .my-chapters__action:hover { border-color:#245580; color:#fff; background:#245580; }
    .my-chapters__empty { padding:38px 20px; color:#77869a; text-align:center; }
    .my-chapters__empty i { display:block; margin-bottom:9px; color:#9aabba; font-size:24px; }
    @media(max-width:600px) { .my-chapters__hero { align-items:flex-start; flex-direction:column; padding:21px; }.my-chapters__count { align-self:stretch; text-align:left; }.my-chapters__count strong,.my-chapters__count span { display:inline; }.my-chapters__count span { margin-left:7px; } }
</style>
@endsection

@section('content')
<div class="content-body my-chapters">
    @include('includes.alerts')

    <header class="my-chapters__hero">
        <div>
            <span class="my-chapters__eyebrow"><i class="fa fa-map-marker mr-1" aria-hidden="true"></i> Zone workspace</span>
            <h1>My Chapters</h1>
            <p>Review chapter details and open a chapter profile to make updates.</p>
        </div>
        <div class="my-chapters__count"><strong>{{ $chapters->count() }}</strong><span>Chapters in {{ $user->zone?->name ?? 'your zone' }}</span></div>
    </header>

    <section class="my-chapters__panel">
        <div class="my-chapters__panel-head">
            <h2>Chapters in {{ $user->zone?->name ?? 'your zone' }}</h2>
            <p>Each edit link opens chapter contact, account, profile and meeting details.</p>
        </div>

        @if($chapters->isNotEmpty())
            <div class="table-responsive">
                <table class="table my-chapters__table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Chapter</th>
                            <th>Chapter representative</th>
                            <th>Contact details</th>
                            <th>Membership</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($chapters as $chapter)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <span class="my-chapters__name">{{ $chapter->name }}</span>
                                    <span class="my-chapters__meta">{{ $chapter->field?->name ?? 'Field not set' }} · {{ $chapter->slug }}</span>
                                </td>
                                <td>
                                    <span class="my-chapters__detail">{{ $chapter->stakeholder?->name ?? 'No representative assigned' }}</span>
                                    @if($chapter->stakeholder?->phone)<span class="my-chapters__meta">{{ $chapter->stakeholder->phone }}</span>@endif
                                </td>
                                <td>
                                    @if($chapter->email)<span class="my-chapters__detail"><i class="fa fa-envelope-o mr-1" aria-hidden="true"></i>{{ $chapter->email }}</span>@endif
                                    @if($chapter->phone)<span class="my-chapters__detail"><i class="fa fa-phone mr-1" aria-hidden="true"></i>{{ $chapter->phone }}</span>@endif
                                    @if($chapter->address)<span class="my-chapters__meta">{{ $chapter->address }}</span>@endif
                                    @if(!$chapter->email && !$chapter->phone && !$chapter->address)<span class="my-chapters__meta">No contact details</span>@endif
                                </td>
                                <td>
                                    <div class="my-chapters__stats">
                                        <span class="my-chapters__stat"><strong>{{ number_format($chapter->members_count) }}</strong> members</span>
                                        <span class="my-chapters__stat"><strong>{{ number_format($chapter->alumni_count) }}</strong> alumni</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="my-chapters__actions">
                                        <a class="my-chapters__action" href="{{ route('stakeholders.chapters.edit', $chapter->id) }}"><i class="fa fa-pencil" aria-hidden="true"></i> Edit details</a>
                                        <a class="my-chapters__action" href="{{ route('campus.single', $chapter->slug) }}" target="_blank" rel="noopener"><i class="fa fa-external-link" aria-hidden="true"></i> Portal</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="my-chapters__empty"><i class="fa fa-university" aria-hidden="true"></i>No chapters are currently assigned to your zone.</div>
        @endif
    </section>
</div>
@endsection
