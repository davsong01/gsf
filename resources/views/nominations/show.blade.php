@extends('frontend.site.layout')
@section('title',$nomination->title)
@push('head')
<meta name="referrer" content="no-referrer">
<link rel="stylesheet" href="{{ asset('app-assets/vendors/css/forms/select/select2.min.css') }}">
<style>
.nomination-form { max-width:1240px; margin:auto; padding:40px 20px 60px; color:var(--ink); }
.nomination-form h1 { color:var(--forest-950); margin-bottom:18px; }
.nomination-form input:not([type="checkbox"]),.nomination-form select { width:100%; padding:12px; border:1px solid var(--line); border-radius:8px; margin:10px 0; background:var(--paper); color:var(--ink); }
.nomination-form button { padding:12px 24px; border:0; border-radius:8px; color:white; background:var(--forest-800); cursor:pointer; }
.nomination-form label { display:block; font-weight:700; margin-top:12px; }
.nomination-search { margin:24px 0 20px; padding:18px 20px; border:1px solid var(--line); border-radius:14px; background:var(--paper); }
.nomination-search label { margin:0; }
.nomination-search small { color:var(--ink-soft); }
.nomination-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:20px; }
.nomination-grid > .col-md-6 { width:100%; max-width:100%; padding:0; }
.nomination-card { height:100%; padding:22px; border:1px solid var(--line); border-radius:16px; background:var(--paper); box-shadow:0 6px 22px rgba(20,38,66,.04); }
.nomination-card__heading { display:flex; align-items:flex-start; gap:12px; margin-bottom:16px; }
.nomination-card__number { display:grid; place-items:center; min-width:34px; height:34px; border-radius:10px; background:var(--forest-950); color:white; font-size:13px; font-weight:800; }
.nomination-card h3 { margin:3px 0 0; font-size:18px; line-height:1.4; }
.nomination-portraits { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:18px; }
.nomination-person { margin:0; padding:14px 9px; text-align:center; border:1px solid var(--line); border-radius:12px; background:var(--cream); }
.nomination-person__label { display:block; margin-bottom:10px; font-size:11px; font-weight:700; color:var(--ink-soft); text-transform:uppercase; letter-spacing:.04em; }
.nomination-person__photo { position:relative; width:86px; height:86px; margin:0 auto 10px; overflow:hidden; border-radius:50%; background:var(--paper); border:2px solid var(--line); }
.nomination-person__photo img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; }
.nomination-person__photo { display:grid; place-items:center; background:linear-gradient(145deg,#e4ebf4,#c6d5e7); }
.nomination-person__photo::before { content:''; position:absolute; width:64px; height:64px; border:1px solid rgba(18,63,122,.12); border-radius:50%; box-shadow:0 0 0 13px rgba(255,255,255,.2),0 0 0 25px rgba(255,255,255,.1); }
.nomination-person__placeholder { position:relative; z-index:1; display:grid; place-items:center; width:54px; height:54px; border-radius:50%; color:var(--white); background:var(--forest-700); font-family:Georgia,serif; font-size:21px; }
.nomination-person__photo img { z-index:2; }
.nomination-person strong { display:block; font-size:13px; line-height:1.5; overflow-wrap:anywhere; }
.nomination-form .nomination-existing { display:flex; align-items:center; gap:9px; margin:0 0 14px; padding:10px 12px; border:1px solid var(--line); border-radius:8px; font-size:13px; cursor:pointer; }
.nomination-existing input { width:17px; height:17px; margin:0; accent-color:var(--forest-800); flex-shrink:0; }
.nomination-card .select2-container { width:100%!important; }
.nomination-card .select2-selection--single { height:44px; border:1px solid var(--line); border-radius:8px; background:var(--paper); }
.nomination-card .select2-selection__rendered { padding:7px 30px 7px 12px!important; color:var(--ink)!important; }
.nomination-card .select2-selection__arrow { top:8px!important; }
.nomination-save { margin-top:24px; padding:18px 0; }
.nomination-save p { margin:10px 0 0; font-size:13px; color:var(--ink-soft); }
.nomination-success { margin:20px 0; padding:16px 20px; border:1px solid #a8d7bb; border-radius:12px; color:#185236; background:#edf9f1; font-weight:600; }
.nomination-empty { padding:24px; text-align:center; color:var(--ink-soft); }
[hidden] { display:none!important; }
@media(max-width:767px) { .nomination-grid { grid-template-columns:1fr; }.nomination-card { padding:18px; } }
</style>
@endpush
@section('content')
<section class="site-container nomination-form">
<h1>{{ $nomination->title }}</h1><p>{{ $nomination->description }}</p><p style="white-space:pre-line">{{ $nomination->instructions }}</p>
<p>Open from {{ $nomination->opens_at->format('d M Y, h:i A') }} · Closes {{ $nomination->closes_at->format('d M Y, h:i A') }}</p>
@if(session('message'))<div class="nomination-success" role="status">{{ session('message') }}</div>@endif
@if($errors->any())<div role="alert">{{ $errors->first() }}</div>@endif
@if($requiresCredentials && !$credential)
<form method="GET" action="{{ route('nominations.public',$nomination->slug) }}"><label for="code">Your nomination access code</label><input id="code" name="code" required autocomplete="off"><button>Continue</button></form>
@else
@if($credential)
<p>Nominating as <strong>{{ $credential->participant_label }}</strong>.</p>
@if(!$requiresCredentials)<p>Keep your return code to revisit your choices on another device: <strong>{{ $credential->secret }}</strong>. Open <a href="{{ route('nominations.public',['slug'=>$nomination->slug,'code'=>$credential->secret]) }}">your personal return link</a>.</p>@endif
@endif
@if(!$nomination->isOpen())<p role="status">Nominations are currently closed. Your saved choices are read-only.</p>@endif
<form method="POST" action="{{ route('nominations.submit',$nomination->slug) }}">@csrf
@if(!$credential && !$requiresCredentials && $nomination->isOpen())<label for="participant-name">Your full name</label><input id="participant-name" name="participant_name" value="{{ old('participant_name') }}" required maxlength="255">
{{-- <p>Your name and choices are visible to authorized reviewers.</p> --}}
@endif
<div class="nomination-search">
    <label for="office-search">Find an office</label>
    <input type="search" id="office-search" placeholder="Search office, field, zone or current occupant…" autocomplete="off" aria-controls="nomination-offices">
    <small id="office-search-count" aria-live="polite">{{ $offices->count() }} offices</small>
</div>
<div class="nomination-grid" id="nomination-offices">
@foreach($offices as $office)
@php
    $selected = old('choices.'.$office->id, $credential?->choices?->firstWhere('office_id', $office->id)?->candidate_id);
    $selectedPerson = $candidates->firstWhere('id', (int) $selected);
    $selectedPhoto = $selectedPerson?->avatar ?: $selectedPerson?->user?->avatar;
    $canUseExisting = $office->incumbent_id && in_array((int) $office->incumbent_id, array_map('intval', $office->candidate_ids ?? []), true);
@endphp
<div class="col-md-6 nomination-office" data-search="{{ mb_strtolower($office->title.' '.$office->incumbent_name) }}">
    <article class="nomination-card" aria-labelledby="office-title-{{ $office->id }}">
        <header class="nomination-card__heading"><span class="nomination-card__number">{{ $loop->iteration }}</span><h3 id="office-title-{{ $office->id }}">{{ $office->title }}</h3></header>
        <div class="nomination-portraits">
            <figure class="nomination-person">
                <figcaption class="nomination-person__label">Current occupant</figcaption>
                <div class="nomination-person__photo"><span class="nomination-person__placeholder" aria-hidden="true">{{ avatarInitials($office->incumbent_name) }}</span>@if($office->incumbent_photo)<img src="{{ asset($office->incumbent_photo) }}" alt="{{ $office->incumbent_name }}" onerror="this.hidden=true">@endif</div>
                <strong>{{ $office->incumbent_name ?: 'Vacant' }}</strong>
            </figure>
            <figure class="nomination-person">
                <figcaption class="nomination-person__label">Your nominee</figcaption>
                <div class="nomination-person__photo"><span class="nomination-person__placeholder" aria-hidden="true">{{ $selectedPerson ? avatarInitials($selectedPerson->name) : '—' }}</span><img onerror="this.hidden=true" id="photo-{{ $office->id }}" @if($selectedPhoto) src="{{ asset($selectedPhoto) }}" @else hidden @endif alt="Selected nominee"></div>
                <strong id="nominee-name-{{ $office->id }}">{{ $selectedPerson?->name ?: 'Not selected' }}</strong>
            </figure>
        </div>
        @if($canUseExisting)
        <label class="nomination-existing"><input type="checkbox" class="use-existing" data-select="office-{{ $office->id }}" value="{{ $office->incumbent_id }}" @checked((string) $selected === (string) $office->incumbent_id) @disabled(!$nomination->isOpen())> Nominate current occupant</label>
        @endif
        <label for="office-{{ $office->id }}">Choose your nominee</label>
        <select id="office-{{ $office->id }}" name="choices[{{ $office->id }}]" class="nominee-select" data-photo="photo-{{ $office->id }}" data-name="nominee-name-{{ $office->id }}" @disabled(!$nomination->isOpen())>
            <option value="">No nomination</option>
            @foreach($candidates->whereIn('id', $office->candidate_ids) as $candidate)
            <option value="{{ $candidate->id }}" data-initials="{{ avatarInitials($candidate->name) }}" data-image="{{ ($candidate->avatar ?: $candidate->user?->avatar) ? asset($candidate->avatar ?: $candidate->user?->avatar) : '' }}" @selected($selected == $candidate->id)>{{ $candidate->name }}</option>
            @endforeach
        </select>
    </article>
</div>
@endforeach
</div>
<p class="nomination-empty" id="office-search-empty" hidden>No offices match your search.</p>
@if($nomination->isOpen())<div class="nomination-save"><button type="submit">Save nominations</button><p>You can change your choices until nominations close.</p></div>@endif
</form>
@endif
</section>
@push('scripts')
<script src="{{ asset('app-assets/js/core/libraries/jquery.min.js') }}"></script>
<script src="{{ asset('app-assets/vendors/js/forms/select/select2.full.min.js') }}"></script>
<script>
function updateNominee(select) {
    const option = select.selectedOptions[0];
    const img = document.getElementById(select.dataset.photo);
    const src = option?.dataset.image || '';
    img.parentElement.querySelector('.nomination-person__placeholder').textContent = select.value ? (option.dataset.initials || 'NA') : '—';
    img.hidden = !src;
    if (src) img.src = src; else img.removeAttribute('src');
    document.getElementById(select.dataset.name).textContent = select.value ? option.textContent : 'Not selected';
    const existing = select.closest('.nomination-card').querySelector('.use-existing');
    if (existing) existing.checked = select.value === existing.value;
}
$('.nominee-select').select2({width:'100%',placeholder:'Search eligible nominees'}).on('change',function(){ updateNominee(this); });
// Keep this form's dropdowns below their fields on open, search and scroll.
$('.nominee-select').each(function () {
    const dropdown = $(this).data('select2').dropdown;
    dropdown._positionDropdown = function () {
        const field = this.$container.offset();
        let parent = this.$dropdownParent;
        if (parent.css('position') === 'static') parent = parent.offsetParent();
        const origin = parent.offset() || {top:0,left:0};
        this.$dropdown.removeClass('select2-dropdown--above').addClass('select2-dropdown--below');
        this.$container.removeClass('select2-container--above').addClass('select2-container--below');
        this.$dropdownContainer.css({
            top: field.top + this.$container.outerHeight(false) - origin.top,
            left: field.left - origin.left
        });
    };
});
document.querySelectorAll('.use-existing').forEach(checkbox => checkbox.addEventListener('change',function(){
    const select = document.getElementById(this.dataset.select);
    $(select).val(this.checked ? this.value : '').trigger('change');
}));
const officeSearch = document.getElementById('office-search');
if (officeSearch) officeSearch.addEventListener('input',function(){
    const terms = this.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
    const cards = Array.from(document.querySelectorAll('.nomination-office'));
    let shown = 0;
    cards.forEach(card => { card.hidden = !terms.every(term => card.dataset.search.includes(term)); if (!card.hidden) shown++; });
    document.getElementById('office-search-count').textContent = shown + ' of ' + cards.length + ' offices';
    document.getElementById('office-search-empty').hidden = shown > 0;
});
</script>
@endpush
@endsection
