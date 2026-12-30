@extends('layouts.conference')
@section('title', isset($conferencePlan) ? 'Edit Conference Plan' : 'Create Conference Plan')

@section('content2')
<div class="content-body">
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">{{ isset($conferencePlan) ? 'Edit Conference Plan' : 'Add Conference Plan' }}</h4>
            @include('includes.alerts')

        </div>
        <div class="card-body">
            <form action="{{ isset($conferencePlan) ? route('conference_plans.update', ['conferencePlan' => $conferencePlan->id, 'edition' => $edition]) : route('conference_plans.store',['edition' => $edition]) }}" method="POST">
                @csrf
                @if(isset($conferencePlan))
                    @method('PUT')
                @endif

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group mb-2">
                            <label for="title">Plan Name</label>
                            <input type="text" name="title" id="title" value="{{ old('title', $conferencePlan->title ?? '') }}" class="form-control" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group mb-2">
                            <label for="price">Plan Price</label>
                            <input type="number" min="1" name="price" id="price" value="{{ old('price', $conferencePlan->price ?? '') }}" class="form-control">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group mb-2">
                            <label for="type">Type</label>
                            <select name="type" id="type" class="form-control" required>
                                <option value="">-- Select Type --</option>
                                <option value="single" {{ old('type', $conferencePlan->type ?? '') == 'single' ? 'selected' : '' }}>Single</option>
                                <option value="multiple" {{ old('type', $conferencePlan->type ?? '') == 'multiple' ? 'selected' : '' }}>Multiple</option>
                                <option value="donation" {{ old('type', $conferencePlan->type ?? '') == 'donation' ? 'selected' : '' }}>Donation</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group mb-2">
                            <label for="level">Participant Level</label>
                            <select name="level" id="level" class="form-control" required>
                                <option value="">-- Select Level --</option>
                                <option value="Participant" {{ old('level', $conferencePlan->level ?? '') == 'Participant' ? 'selected' : '' }}>Participant</option>
                                <option value="President" {{ old('level', $conferencePlan->level ?? '') == 'President' ? 'selected' : '' }}>President</option>
                                <option value="Moderator" {{ old('level', $conferencePlan->level ?? '') == 'Moderator' ? 'selected' : '' }}>Moderator</option>
                                <option value="Alumni" {{ old('level', $conferencePlan->level ?? '') == 'Alumni' ? 'selected' : '' }}>Alumni</option>
                                <option value="GSF Nec" {{ old('level', $conferencePlan->level ?? '') == 'GSF Nec' ? 'selected' : '' }}>GSF Nec</option>
                                <option value="GYF Nec" {{ old('level', $conferencePlan->level ?? '') == 'GYF Nec' ? 'selected' : '' }}>GYF Nec</option>
                                <option value="Choir" {{ old('level', $conferencePlan->level ?? '') == 'Choir' ? 'selected' : '' }}>Choir</option>
                                <option value="Official" {{ old('level', $conferencePlan->level ?? '') == 'Official' ? 'selected' : '' }}>Official</option>
                                <option value="Medical" {{ old('level', $conferencePlan->level ?? '') == 'Medical' ? 'selected' : '' }}>Medical</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group mb-2">
                            <label for="status">Status</label>
                            <select name="status" id="status" class="form-control" required>
                                <option value="">-- Select Status --</option>
                                <option value="1" {{ old('status', $conferencePlan->status ?? '') == 1 ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ old('status', $conferencePlan->status ?? '') == 0 ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group mb-2">
                            <label for="registration_fields">Registration Fields</label>
                            <small class="text-muted d-block mb-2">
                                Select the fields registrants must complete for this plan. Add a new ministry field in another tab, set its usage to Registration or Both and its status to Active, then refresh the choices here.
                                <a href="{{ route('ministries.fields.create', $edition->ministry_id) }}" target="_blank" rel="noopener">Add a new field</a> ·
                                <button type="button" class="btn btn-link p-0 align-baseline" id="refresh-registration-fields" data-fields-url="{{ route('conference_plans.registration-fields', $edition->id) }}">Refresh field choices</button>
                            </small>
                            <small id="registration-fields-status" class="text-muted d-block" role="status" aria-live="polite"></small>
                            <select name="registration_fields[]" id="registration_fields" class="form-control" required multiple>
                                @php
                                    $selectedFields = old('registration_fields', isset($conferencePlan->registration_fields) ? $conferencePlan->registration_fields : []);
                                @endphp

                                @foreach($registration_fields as $field)
                                    <option value="{{ $field->id }}" {{ in_array($field->id, $selectedFields) ? 'selected' : '' }}>
                                        {{ $field->label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group mb-2">
                            <label for="items">What this plan includes <small class="text-muted">(optional)</small></label>
                            <small id="items-help" class="form-text text-muted d-block mb-2">
                                List the benefits or services included with this registration plan, such as meals or accommodation. Each line or comma-separated entry becomes a bullet shown beneath this plan on the public conference page. This does not add questions to the registration form or change the plan price. Leave blank if there are no inclusions to list.
                            </small>
                            <textarea name="items" id="items" rows="4" class="form-control" aria-describedby="items-help" placeholder="For example: Meals included&#10;Conference materials&#10;Accommodation">{{ old('items', isset($conferencePlan->items) ? (is_array($conferencePlan->items) ? implode("\n", $conferencePlan->items) : str_replace(',', "\n", $conferencePlan->items)) : '') }}</textarea>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary mt-3">
                    {{ isset($conferencePlan) ? 'Update Plan' : 'Create Plan' }}
                </button>
            </form>
        </div>
    </div>
</div>
@push('scripts')
<script>
document.getElementById('refresh-registration-fields')?.addEventListener('click', async function () {
    const button = this;
    const select = document.getElementById('registration_fields');
    const status = document.getElementById('registration-fields-status');
    const selected = new Set(Array.from(select.selectedOptions, option => option.value));
    button.disabled = true;
    status.textContent = 'Loading available fields…';

    try {
        const response = await fetch(button.dataset.fieldsUrl, { headers: { 'Accept': 'application/json' } });
        if (!response.ok) throw new Error('Could not load fields.');
        const fields = await response.json();
        select.replaceChildren(...fields.map(field => {
            const option = new Option(field.label, field.id, false, selected.has(String(field.id)));
            return option;
        }));
        if (window.jQuery && jQuery.fn.select2 && jQuery(select).hasClass('select2-hidden-accessible')) {
            jQuery(select).trigger('change');
        }
        status.textContent = fields.length ? `${fields.length} active registration fields available.` : 'No active registration fields are available.';
    } catch (error) {
        status.textContent = 'Could not refresh fields. Please try again.';
    } finally {
        button.disabled = false;
    }
});
</script>
@endpush
@endsection
