@extends(auth()->check() ? 'layouts.dashboard' : 'layouts.stakeholderdashboard')
@section('title','Nomination setup')
@section('content')

<div class="content-body container-fluid py-3"><div class="card"><div class="card-body">
<h3>{{ $nomination->exists ? 'Edit' : 'Create' }} nomination edition</h3>
@if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<form method="POST" action="{{ $nomination->exists ? route('nominations.update',$nomination) : route('nominations.store') }}">@csrf @if($nomination->exists) @method('PUT') @endif
<div class="row">
@foreach(['title'=>'Title','slug'=>'Public link slug','year'=>'Edition year'] as $key=>$label)<div class="col-md-4 form-group"><label>{{ $label }}</label><input class="form-control" name="{{ $key }}" value="{{ old($key,$nomination->$key ?? ($key === 'year' ? now()->year : '')) }}" @required($key !== 'slug')>@if($key === 'slug')<small class="text-muted">Leave blank to generate from the title.</small>@endif</div>@endforeach
@foreach(['description'=>'Description','instructions'=>'Instructions'] as $key=>$label)<div class="col-md-6 form-group"><label>{{ $label }}</label><textarea class="form-control" name="{{ $key }}" rows="4">{{ old($key,$nomination->$key) }}</textarea></div>@endforeach
@foreach(['opens_at'=>'Open from','closes_at'=>'Close on'] as $key=>$label)<div class="col-md-4 form-group"><label>{{ $label }}</label><input type="datetime-local" class="form-control" name="{{ $key }}" value="{{ old($key,$nomination->$key?->format('Y-m-d\TH:i')) }}" required></div>@endforeach
<div class="col-md-4 form-group"><label>Status</label><select name="status" class="form-control">@foreach(['draft','published','closed','archived'] as $status)<option @selected(old('status',$nomination->status)===$status)>{{ $status }}</option>@endforeach</select></div>
<div class="col-md-12 form-group"><label>Eligible campaigns (select one or more)</label><select name="campaign_ids[]" class="form-control" multiple required size="5">@foreach($campaigns as $campaign)<option value="{{ $campaign->id }}" @selected(in_array($campaign->id,old('campaign_ids',$nomination->campaigns->pluck('id')->all())))>{{ $campaign->title }}</option>@endforeach</select><small>Optional protection: if any linked campaign has “Issue nomination credentials” enabled, a registration code is required. Otherwise the nomination form is open to the public; no campaign registration or email is required.</small></div>
</div>
<h4>Which groups are we nominating for?</h4>
<p>Select the groups taking part in this nomination. Their current office holders are also the people who can be nominated. Each current office holder becomes an office entry, including their designation, field or zone, name and photo. Select assistant groups too where they have a separate role.</p>
<div class="row mb-4">
@foreach($groups as $group)
<div class="col-md-4 mb-2"><label class="border rounded p-3 d-block"><input type="checkbox" name="office_role_ids[]" value="{{ $group->id }}" @checked(in_array($group->id,old('office_role_ids',$nomination->office_role_ids ?? [])))> {{ $group->name }} <small class="text-muted">({{ $groupCounts[$group->id] ?? 0 }} people)</small></label></div>
@endforeach
</div>
@if($nomination->exists)<p class="text-muted">Saving refreshes the office holders and nominee pool from the selected groups. Existing choices are preserved; offices removed from the form remain in the results.</p>@endif
<button class="btn btn-primary">Save nomination</button> <a href="{{ route('nominations.index') }}">Back</a>
</form></div></div></div>

@endsection
