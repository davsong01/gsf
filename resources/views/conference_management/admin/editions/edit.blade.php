@extends('layouts.conference')
@section('title', 'Create Conference edition')
@section('active')
<li class="breadcrumb-item">Create Conference Edition</li>
@endsection
@section('content2')
<style>
    .badge-settings-toggle { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; }
    .badge-settings-switch { position: relative; display: inline-flex; flex: 0 0 48px; width: 48px; height: 26px; margin: 0; cursor: pointer; }
    .badge-settings-switch input { position: absolute; width: 1px; height: 1px; opacity: 0; }
    .badge-settings-switch span { position: absolute; inset: 0; border-radius: 20px; background: #aeb7c2; transition: background .15s ease; }
    .badge-settings-switch span::after { position: absolute; top: 3px; left: 3px; width: 20px; height: 20px; border-radius: 50%; background: #fff; content: ''; transition: transform .15s ease; }
    .badge-settings-switch input:checked + span { background: #392080; }
    .badge-settings-switch input:checked + span::after { transform: translateX(22px); }
    .badge-settings-switch input:focus-visible + span { outline: 3px solid rgba(57, 32, 128, .3); outline-offset: 2px; }
    .badge-settings-label { display: inline-block; width: auto; max-width: calc(100% - 60px); margin: 0; line-height: 1.5; cursor: pointer; }
    .badge-settings-help { display: block; margin-top: 8px; line-height: 1.5; }
</style>
<div class="content-body">
    <section id="input-with-icons">
        <script src="https://cdn.ckeditor.com/4.24.0/standard/ckeditor.js"></script>
        <div class="row match-height">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">{{ $edition->conference_theme }}</h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body">
                            <form action="{{ route('conferenceeditions.update', $edition->id) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                @method('PATCH')
                                <div class="row">
                                    <div class="col-sm-6 col-md-6">
                                        <label for="enable_conference">Status</label>
                                        <fieldset class="form-group ">
                                            <select class="form-control" name="status" id="status" required>
                                                <option value="">Select...</option>
                                                <option value="active" {{ $edition->status == 'active'?'selected':'' }}>Active</option>
                                                <option value="inactive"  {{ $edition->status == 'inactive'?'selected':'' }}>Inactive</option>
                                            </select>
                                        </fieldset>
                                    </div>
                                    <div class="col-sm-6 col-md-6">
                                        <label for="conference_theme">Conference theme</label>
                                        <fieldset class="form-group ">
                                            <input type="text" class="form-control" name="conference_theme" value="{{ old('conference_theme') ?? $edition->conference_theme }}" id="conference_theme">

                                        </fieldset>
                                    </div>
                                    <div class="col-sm-6 col-md-6">
                                        <label for="slug">Conference slug(Will be used on ID cards)</label>
                                        <fieldset class="form-group ">
                                            <input type="text" class="form-control" name="slug" value="{{ old('slug') ?? $edition->slug}}" id="conference_theme">

                                        </fieldset>
                                    </div>

                                    <div class="col-sm-6 col-md-6">
                                        <label for="official_email">Official Email</label>
                                        <fieldset class="form-group ">
                                            <input type="text" class="form-control" name="official_email" value="{{ old('official_email') ?? $edition->official_email }}" id="official_email">


                                        </fieldset>
                                    </div>
                                    <div class="col-sm-6 col-md-6">
                                        <label for="official_phone">Official Phone</label>
                                        <fieldset class="form-group">
                                            <input type="tel" class="form-control" name="official_phone" value="{{ old('official_phone', $edition->official_phone) }}" id="official_phone" autocomplete="tel">
                                            <small class="text-muted">Shown as the conference contact number on the registration page.</small>
                                        </fieldset>
                                    </div>

                                    {{-- {{dd($edition)}} --}}
                                    <div class="col-sm-6 col-md-6">
                                        <label for="start_date">Conference Start Date</label>

                                        <fieldset class="form-group ">
                                            <input type="date" class="form-control" name="start_date" value="{{ old('start_date') ?? date('Y-m-d', strtotime($edition->start_date)) }}" id="start_date">

                                        </fieldset>
                                    </div>
                                    <div class="col-sm-6 col-md-6">
                                        <label for="end_date">Conference End Date</label>
                                        <fieldset class="form-group ">
                                            <input type="date" class="form-control" name="end_date" value="{{ old('end_date') ?? date('Y-m-d', strtotime($edition->end_date)) }}" id="end_date">
                                        </fieldset>
                                    </div>
                                    <div class="col-sm-6 col-md-6">
                                        <label for="conference_year">Conference year</label>
                                        <fieldset class="form-group">
                                            <input type="number" class="form-control" name="conference_year" id="conference_year" min="1900" max="2200" value="{{ old('conference_year', $edition->conference_year) }}" placeholder="Defaults to the start date year">
                                        </fieldset>
                                    </div>
                                    <div class="col-sm-6 col-md-6">
                                        <label for="start_registration">Registration Start date</label>
                                        <fieldset class="form-group">
                                            <input type="date" class="form-control" name="start_registration" value="{{ old('start_registration', $edition->start_registration ? \Carbon\Carbon::parse($edition->start_registration)->format('Y-m-d') : '') }}" id="start_registration">
                                        </fieldset>
                                    </div>

                                    <div class="col-sm-6 col-md-6">
                                        <label for="close_registration">Registration Close date</label>
                                        <fieldset class="form-group">
                                            <input type="date" class="form-control" name="close_registration" value="{{ old('close_registration') ?? $edition->close_registration }}" id="close_registration">
                                        </fieldset>
                                    </div>
                                    <div class="col-sm-6 col-md-6">
                                        <label for="registration_tickers_enabled">Registration tickers</label>
                                        <fieldset class="form-group">
                                            <select class="form-control" name="registration_tickers_enabled" id="registration_tickers_enabled" required>
                                                <option value="1" {{ old('registration_tickers_enabled', $edition->registration_tickers_enabled ?? true) ? 'selected' : '' }}>Enabled</option>
                                                <option value="0" {{ !old('registration_tickers_enabled', $edition->registration_tickers_enabled ?? true) ? 'selected' : '' }}>Disabled</option>
                                            </select>
                                            <small class="text-muted">Show brief registration confirmations from completed registrants on this conference page.</small>
                                        </fieldset>
                                    </div>
                                    @unless($hasActivePlans)
                                        <div class="col-12">
                                            <div class="alert alert-warning mb-3" role="alert">
                                                <strong>No active registration plans are available for this conference.</strong>
                                                The Register buttons on the public conference page will not have a destination until an active plan is added.
                                                <a href="{{ route('conference_plans.index', $edition->id) }}" class="alert-link">Manage registration plans</a>.
                                            </div>
                                        </div>
                                    @endunless

                                    <div class="col-sm-6 col-md-6">
                                        <label for="ministry_id">Ministry</label>
                                        <fieldset class="form-group">
                                            <select class="form-control" name="ministry_id" id="ministry_id" required>
                                                <option value="">Select Ministry...</option>
                                                @foreach ($ministries as $ministry)
                                                    <option value="{{ $ministry->id }}" {{ $edition->ministry_id == $ministry->id ? 'selected':'' }}>
                                                        {{ $ministry->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </fieldset>
                                    </div>


                                    <div class="col-sm-6 col-md-6" id="hostelAssignmentWrapper">
                                        <label for="hostel_assignment_type">Hostel Assignment Type</label>
                                        <fieldset class="form-group">
                                            <select class="form-control" name="hostel_assignment_type" id="hostel_assignment_type">
                                                <option value="">Select...</option>
                                                @foreach (hostelAssignmentTypes() as $key => $value)
                                                    <option value="{{ $key }}" {{ old('hostel_assignment_type', $edition->hostel_assignment_type ?? '') == $key ? 'selected' : '' }}>{{ $value }}</option>
                                                @endforeach
                                            </select>
                                        </fieldset>
                                    </div>

                                    <div class="col-sm-6 col-md-6" id="servicePointWrapper">
                                        <label for="service_point_assignment_type">Service Point Assignment Type</label>
                                        <fieldset class="form-group">
                                            <select class="form-control" name="service_point_assignment_type" id="service_point_assignment_type">
                                                <option value="">Select...</option>
                                                @foreach (servicePointAssignmentTypes() as $key => $value)
                                                    <option value="{{ $key }}" {{ old('service_point_assignment_type', $edition->service_point_assignment_type ?? '') == $key ? 'selected' : '' }}>{{ $value }}</option>
                                                @endforeach
                                            </select>
                                        </fieldset>
                                    </div>


                                    {{-- <div class="col-sm-6 col-md-6">
                                        <label for="random_hostel">Enable mass registration</label>
                                        <fieldset class="form-group ">
                                            <select class="form-control" name="mass_registration" id="mass_registration" required>
                                                <option value="">Select...</option>
                                                <option value="yes" {{ $edition->mass_registration == 'yes'?'selected':'' }}>Yes</option>
                                                <option value="no"  {{ $edition->mass_registration == 'no'?'selected':'' }}>No</option>
                                            </select>

                                        </fieldset>
                                    </div> --}}
                                    <div class="col-sm-6 col-md-6">
                                        <label for="reg_prefix">Registration Prefix</label>
                                        <fieldset class="form-group ">
                                            <input type="text" class="form-control" name="reg_prefix" value="{{ old('reg_prefix') ?? $edition->reg_prefix }}" id="reg_prefix">
                                            <div class="form-control-position">
                                                {{-- &#128231; --}}
                                            </div>
                                        </fieldset>
                                    </div>

                                    @include('conference_management.admin.editions._banner-upload', ['bannerUrl' => !empty($edition->banner) ? asset($edition->banner) : null])

                                    <div class="col-sm-12 col-md-12">
                                        <label for="hero_description">Hero description</label><small> Short copy shown below the conference date in the page hero.</small>
                                        <fieldset class="form-group">
                                            <textarea class="form-control" id="hero_description" name="hero_description" rows="3">{{ old('hero_description', $edition->hero_description) }}</textarea>
                                        </fieldset>
                                    </div>
                                    <div class="col-sm-12 col-md-12">
                                        <label for="conference_overview">Conference Overview</label><small> You can use html tags here</small>
                                        <fieldset class="form-group ">
                                            <textarea class="form-control" id="conference_overview" rows="3" name="conference_overview" rows="10" cols="200">
                                                {!! $edition->conference_overview !!}
                                            </textarea>
                                            <div class="form-control-position">
                                            &#9745;
                                            </div>
                                        </fieldset>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-sm-12 col-md-12">
                                    <h3>Social Media Settings</h3>
                                    </div>
                                    <div class="col-sm-6 col-md-6">
                                        <label for="facebook_page">Facebook Page</label>
                                        <fieldset class="form-group ">
                                            <input type="text" class="form-control" name="facebook_page" value="{{ old('facebook_page') ?? $edition->facebook_page}}" id="facebook_page">
                                        </fieldset>
                                    </div>
                                    <div class="col-sm-6 col-md-6">
                                        <label for="telegram">Telegram Page</label>
                                        <fieldset class="form-group ">
                                            <input type="text" class="form-control" name="telegram" value="{{ old('telegram') ?? $edition->telegram}}" id="telegram">
                                        </fieldset>
                                    </div>
                                    <div class="col-sm-6 col-md-6">
                                        <label for="telegram">Instagram Page</label>
                                        <fieldset class="form-group ">
                                            <input type="text" class="form-control" name="instagram" value="{{ old('instagram') ?? $edition->instagram}}" id="instagram">
                                        </fieldset>
                                    </div>
                                    <div class="col-sm-6 col-md-6">
                                        <label for="telegram">Facebook Event Page</label>
                                        <fieldset class="form-group ">
                                            <input type="text" class="form-control" name="facebook_event_page" value="{{ old('facebook_event_page') ?? $edition->facebook_event_page}}" id="facebook_event_page">
                                        </fieldset>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-sm-12 col-md-12">
                                    <h3> Payment Settings</h3>
                                    </div>
                                    <div class="col-sm-6 col-md-6">
                                        <label for="payment_provider_id">Payment Provider</label>
                                        <fieldset class="form-group ">
                                            <select class="form-control" name="payment_provider_id" id="payment_provider_id" required>
                                                <option value="">Select...</option>
                                                @foreach($paymentproviders as $provider)
                                                <option value="{{ $provider->id }}" {{ $provider->id == $edition->payment_provider_id ? 'selected' : ''}}>{{ $provider->name }}</option>
                                                @endforeach
                                            </select>
                                        </fieldset>
                                    </div>
                                    <div class="col-sm-6 col-md-6">
                                        <label for="lock_online_payment">Online Payment</label>
                                        <fieldset class="form-group">
                                            <select class="form-control" name="lock_online_payment" id="lock_online_payment" required>
                                                <option value="no" {{ old('lock_online_payment', $edition->lock_online_payment) == 'no' ? 'selected' : '' }}>Online payment enabled</option>
                                                <option value="yes" {{ old('lock_online_payment', $edition->lock_online_payment) == 'yes' ? 'selected' : '' }}>Onsite payment only</option>
                                            </select>
                                            <small class="text-muted">Onsite payment only keeps people out of online checkout and asks them to pay at the venue.</small>
                                        </fieldset>
                                    </div>

                                    <input type="hidden" name="id" value="{{ $edition->id }}">
                                </div>
                                <div class="row">
                                    <div class="col-12">
                                        <h3>FAQ Settings</h3>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="faq_section_status">Faq Section Status</label>
                                        <fieldset class="form-group">
                                            <select class="form-control" name="faq_section_status" id="faq_section_status" required>
                                                <option value="">Select...</option>
                                                <option value="1" {{ $edition->faq_section_status == '1' ? 'selected' : ''}}>Active</option>
                                                <option value="0" {{ $edition->faq_section_status == '0' ? 'selected' : ''}}>Inactive</option>
                                            </select>
                                        </fieldset>
                                    </div>
                                    <div class="col-12 mb-2">
                                        <label class="form-label fw-bold">Select Applicable FAQs</label>
                                        <div class="row">

                                            @forelse($faqs as $faq)
                                                <div class="col-md-6 col-sm-6">
                                                    <div class="form-check">
                                                        <input
                                                            type="checkbox"
                                                            class="form-check-input"
                                                            id="faq_{{ $faq->id }}"
                                                            name="faq_ids[]"
                                                            value="{{ $faq->id }}"
                                                            {{ isset($edition) && in_array($faq->id, $edition->faq_ids ?? []) ? 'checked' : '' }}
                                                        >
                                                        <label class="form-check-label" for="faq_{{ $faq->id }}">
                                                            {{ $faq->question }}
                                                        </label>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="col-12">
                                                    <p class="text-muted">No active speakers available.</p>
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>

                                    <input type="hidden" name="id" value="{{ $edition->id }}">
                                </div>

                                <div class="row">
                                    <div class="col-12">
                                        <h3>Conference Speakers Settings</h3>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="speaker_section_status">Speaker Section Status</label>
                                        <fieldset class="form-group">
                                            <select class="form-control" name="speaker_section_status" id="speaker_section_status" required>
                                                <option value="">Select...</option>
                                                <option value="1" {{ $edition->speaker_section_status == '1' ? 'selected' : ''}}>Active</option>
                                                <option value="0" {{ $edition->speaker_section_status == '0' ? 'selected' : ''}}>Inactive</option>
                                            </select>
                                        </fieldset>
                                    </div>
                                    <div class="col-12 mb-2">
                                        <label class="form-label fw-bold">Select Applicable Speakers</label>
                                        <div class="row">

                                            @forelse($speakers as $speaker)
                                                <div class="col-md-6 col-sm-6">
                                                    <div class="form-check">
                                                        <input
                                                            type="checkbox"
                                                            class="form-check-input"
                                                            id="speaker_{{ $speaker->id }}"
                                                            name="speaker_ids[]"
                                                            value="{{ $speaker->id }}"
                                                            {{ isset($edition) && in_array($speaker->id, $edition->speaker_ids ?? []) ? 'checked' : '' }}
                                                        >
                                                        <label class="form-check-label" for="speaker_{{ $speaker->id }}">
                                                            {{ $speaker->name }}
                                                        </label>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="col-12">
                                                    <p class="text-muted">No active FAQs available.</p>
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>

                                    <input type="hidden" name="id" value="{{ $edition->id }}">
                                </div>

                                {{-- certificate --}}
                                <?php
                                    $service = new App\Services\DynamicImageGeneratorService;
                                    $template_settings = $edition->template_settings ?? [];
                                    $badgesEnabled = (bool) old('badge_enabled', $edition->badge_enabled ?? true);
                                ?>
                                <div class="row">
                                    <div class="col-sm-12 col-md-12">
                                        <h3>Badge Settings</h3>
                                    </div>

                                    <div class="col-12 mb-3">
                                        <input type="hidden" name="badge_enabled" value="0">
                                        <div class="badge-settings-toggle">
                                            <label class="badge-settings-switch" for="badge_enabled">
                                            <input type="checkbox" id="badge_enabled" name="badge_enabled" value="1" {{ $badgesEnabled ? 'checked' : '' }}>
                                                <span aria-hidden="true"></span>
                                            </label>
                                            <label class="badge-settings-label" for="badge_enabled">Enable conference badges for participants</label>
                                        </div>
                                        <small class="text-muted badge-settings-help">When disabled, participants will not see or be able to open badge downloads.</small>
                                    </div>

                                    <div id="badge-configuration" class="col-12" @unless($badgesEnabled) hidden @endunless>
                                    <div class="row">
                                    <div class="col-sm-6 col-md-6">
                                        <label for="template">
                                            @if(isset($template_settings['template']))
                                                Replace Template
                                            @else
                                                Upload Template
                                            @endif
                                        </label>
                                        <fieldset class="form-group">
                                            <input type="file" name="template" class="form-control" id="template">
                                        </fieldset>
                                    </div>

                                    @if(!empty($template_settings['settings']))
                                        @php $template_counter = 1; @endphp
                                        <div id="template-holder" class="col-md-12">
                                            @foreach($template_settings['settings'] as $setting)
                                                @php $counter = $template_counter++; @endphp
                                                <div class="row" id="oldtemplate-{{ $counter }}" style="border-top: 1px solid #000; margin-top: 15px; padding-top: 15px;">
                                                    <div class="col-md-4">
                                                        <label>Text Type</label>
                                                        <fieldset class="form-group">
                                                            {{-- {{dd($setting)}} --}}
                                                            <select name="template_text_type[]" class="form-control" required>
                                                                @foreach ($service::textType() as $key=>$option)
                                                                    <option value="{{ $key }}" {{ $setting['template_text_type'] && $setting['template_text_type'] == $key ? 'selected' : ''}}>{{ $option }}</option>
                                                                @endforeach
                                                            </select>
                                                        </fieldset>
                                                    </div>

                                                    <div class="col-md-4">
                                                        <label>Font Type Face</label>
                                                        <fieldset class="form-group">
                                                            <select name="template_text_type_face[]" class="form-control">
                                                                @foreach($service::templateFontType() as $key => $value)
                                                                    <option value="{{ $key }}" {{ $setting['template_text_type_face'] == $key ? 'selected' : '' }}>{{ $value }}</option>
                                                                @endforeach
                                                            </select>
                                                        </fieldset>
                                                    </div>

                                                    <div class="col-md-4">
                                                        <label>Font Size</label>
                                                        <fieldset class="form-group">
                                                            <input type="number" min="0" class="form-control" name="template_font_size[]" value="{{ $setting['template_font_size'] }}">
                                                        </fieldset>
                                                    </div>

                                                    <div class="col-md-4">
                                                        <label>Top Offset</label>
                                                        <fieldset class="form-group">
                                                            <input type="number" min="0" class="form-control" name="template_top_offset[]" value="{{ $setting['template_top_offset'] }}">
                                                        </fieldset>
                                                    </div>

                                                    <div class="col-md-4">
                                                        <label>Left Offset</label>
                                                        <fieldset class="form-group">
                                                            <input type="number" min="0" class="form-control" name="template_left_offset[]" value="{{ $setting['template_left_offset'] }}">
                                                        </fieldset>
                                                    </div>

                                                    <div class="col-sm-6 col-md-2">
                                                        <label>Color ({{ $setting['template_color'] ?? '#000000' }})</label>
                                                        <fieldset class="form-group">
                                                            <input type="color" class="form-control" name="template_color[]" value="{{ $setting['template_color'] ?? '#000000' }}">
                                                        </fieldset>
                                                    </div>

                                                    <div class="col-md-2" style="">
                                                        <label for="" style="color:transparent">Hello</label> <br>
                                                        <button class="btn btn-danger remove-old-template" id="oldtemplate-{{ $counter }}" type="button">
                                                            <i class="fa fa-minus"></i> Remove
                                                        </button>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    {{-- Dynamic Row Container --}}
                                    <div id="templateRows" class="col-md-12"></div>

                                    <div class="col-sm-12 col-md-12">
                                        <button type="button" class="btn btn-success btn-sm" id="addRowButton">
                                            <i class="fa fa-plus"></i> Add New Row
                                        </button>
                                        <button type="button" class="btn btn-info btn-sm" id="previewButton">
                                            <i class="fa fa-eye"></i> Preview
                                        </button>
                                        <span id="loadingSpinner" style="display: none; margin-left: 5px;">
                                            <i class="fa fa-spinner fa-spin"></i>
                                        </span>
                                    </div>
                                    </div>
                                    </div>
                                </div>

                                <button class="btn btn-primary" style="width:100%; margin-top:10px" type="submit">Update</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Basic Inputs end -->
</div>
<div class="modal" id="previewModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-body" style="max-height: 600px; overflow-y: auto;">
                <img style="width:474px;height:auto;" id="templatePreviewImage" src="" alt="Template Preview">
            </div>
        </div>
    </div>
</div>
<script>
    $(document).ready(function () {
        const badgeEnabledInput = document.getElementById('badge_enabled');
        const badgeConfiguration = document.getElementById('badge-configuration');

        function syncBadgeConfiguration() {
            const enabled = badgeEnabledInput.checked;
            badgeConfiguration.hidden = !enabled;
            badgeConfiguration.querySelectorAll('input, select, textarea, button').forEach(function (control) {
                control.disabled = !enabled;
            });
        }

        badgeEnabledInput.addEventListener('change', syncBadgeConfiguration);
        syncBadgeConfiguration();

        $('#addRowButton').on('click', function () {
            let lastChild = $("#templateRows").children().last();
            let lastId = $(lastChild).attr('id');
            let id = lastId ? parseInt(lastId.split('-')[1]) + 1 : 1;

            let newRow = `
                <div class="row added-row" style="border-top: black solid 1px;margin-bottom: 6px;padding-top: 15px;" id="template-${id}">
                    <div class="col-md-4">
                        <label>Text Type</label>
                        <select name="template_text_type[]" class="form-control" required>
                            <option value="">Select...</option>
                            @foreach ($service::textType() as $key=>$option)
                                <option value="{{ $key }}">{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Font Type Face</label>
                        <select name="template_text_type_face[]" class="form-control">
                            @foreach($service::templateFontType() as $key => $value)
                                <option value="{{ $key }}">{{ $value }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Font Size</label>
                        <input type="number" min="0" class="form-control" name="template_font_size[]">
                    </div>

                    <div class="col-md-4">
                        <label>Top Offset</label>
                        <input type="number" min="0" class="form-control" name="template_top_offset[]">
                    </div>
                    <div class="col-md-4">
                        <label>Left Offset</label>
                        <input type="number" min="0" class="form-control" name="template_left_offset[]">
                    </div>
                    <div class="col-md-2">
                        <label>Color</label>
                        <input type="color" class="form-control" name="template_color[]">
                    </div>
                    <div class="col-sm-6 col-md-2">
                        <label style="color: transparent">Color</label> <br>

                        <button type="button" class="btn btn-danger btn-sm removeRowButton" style="width: 100%;">
                            <i class="fa fa-minus"></i> Remove
                        </button>
                    </div>
                </div>`;
            $('#templateRows').append(newRow);
        });

        // Remove row
        $(document).on('click', '.removeRowButton', function () {
            $(this).closest('.added-row').remove();
        });

        // Preview handling
        $('#previewButton').on('click', function (e) {
            e.preventDefault();
            $('#loadingSpinner').show();
            let formData = new FormData();

            $('select[name="template_text_type[]"]').each(function () {
                formData.append('template_text_type[]', $(this).val());
            });

            $('select[name="template_text_type_face[]"]').each(function () {
                formData.append('template_text_type_face[]', $(this).val());
            });

            $('input[name="template_font_size[]"]').each(function () {
                formData.append('template_font_size[]', $(this).val());
            });

            $('input[name="template_top_offset[]"]').each(function () {
                formData.append('template_top_offset[]', $(this).val());
            });

            $('input[name="template_left_offset[]"]').each(function () {
                formData.append('template_left_offset[]', $(this).val());
            });

            $('input[name="template_color[]"]').each(function () {
                formData.append('template_color[]', $(this).val());
            });

            const fileInput = $('#template')[0].files[0];
            if (fileInput) {
                formData.append('template', fileInput);
            }

            $.ajax({
                url: "{{ route('template.preview', $edition->id) }}",
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function (response) {

                    $('#loadingSpinner').hide();
                    if (response.preview_image_path) {
                        $('#templatePreviewImage').attr('src', response.preview_image_path);
                        $('#previewModal').modal('show');

                    } else {
                        alert('Failed to generate preview: ' + response.error);
                    }
                },
                error: function (xhr, status, error) {
                    $('#loadingSpinner').hide();
                    alert('An error occurred: ' + error);
                }
            });
        });

        $("#template-holder").on('click', '.remove-old-template', function() {
            // Get the ID of the clicked element
            var removeId = $(this).attr('id');

            // Check if the ID is not empty
            if (removeId) {
                // Remove the element with the corresponding ID
                $("#" + removeId).remove();
            } else {
                console.warn("No ID found to remove.");
            }
        });

    });

    CKEDITOR.replace( 'conference_overview' );

    var currentEditor; // selected / focused editor
    var currentFormats; // save the current formattings

    createEditor("#editor1");
    createEditor("#editor2");

    function createEditor(selector)
    {
        let quill = new Quill(selector, { });

        quill.on("editor-change", (eventName, ...args) =>
        {
            currentEditor = quill;
            updateButtons();
        });
    }

    // get current formattings to style the toolbar buttons
    function updateButtons()
    {
        if(currentEditor.getSelection())
        {
            currentFormats = currentEditor.getFormat();

            if(currentFormats.bold)
            {
                bold.classList.add("active");
            }
            else
            {
                bold.classList.remove("active");
            }
        }
    }

    // if selected text is bold => unbold it - if it isn't => bold it
    function onBoldClick()
    {
        if(!currentFormats || !currentEditor)
        {
            return;
        }

        if(currentFormats.bold)
        {
            currentEditor.format("bold", false);
        }
        else
        {
            currentEditor.format("bold", true);
        }
    }


</script>
@endsection
