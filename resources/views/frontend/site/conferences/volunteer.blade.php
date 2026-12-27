@extends('frontend.site.layout')

@section('title', 'Call for Conference Volunteers | GSF National')
@section('description', 'Apply to serve with the media team at the 22nd GSF Biennial Conference, The Kingdom Ambassadors.')
@section('mainClass', 'conference-volunteers')
@section('activeSection', 'conferences')
@section('hideDirectoryNetwork', '1')

@php
    $posterPath = 'site/images/community/conference-volunteers.jpg';
    $posterUrl = asset($posterPath);
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('app-assets/vendors/css/forms/select/select2.min.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('site/css/conference-volunteers.css') }}">
    <link rel="canonical" href="{{ route('conference.volunteers.create') }}">
    <meta property="og:title" content="Call for Conference Volunteers | GSF National">
    <meta property="og:description" content="Join the media team for The Kingdom Ambassadors, the 22nd GSF Biennial Conference.">
    <meta property="og:image" content="{{ $posterUrl }}">
    <meta property="og:url" content="{{ route('conference.volunteers.create') }}">
@endpush

@section('content')
    <section class="volunteer-hero" aria-labelledby="volunteer-title">
        <div class="site-container volunteer-hero__layout">
            <div class="volunteer-hero__copy">
                <p class="volunteer-hero__edition">22nd GSF Biennial Conference</p>
                <h1 id="volunteer-title">Call for conference <em>volunteers</em></h1>
                <p class="volunteer-hero__lead">Help tell the story of <strong>The Kingdom Ambassadors</strong>. Share your creative skills with the GSF conference media team.</p>
                <a class="volunteer-button volunteer-button--gold" href="#volunteer-application">Apply to volunteer <span aria-hidden="true">↓</span></a>
            </div>

            <figure class="volunteer-hero__poster">
                <img src="{{ $posterUrl }}" width="1000" height="1250" fetchpriority="high"
                     alt="GSF National Secretariat media volunteer poster for The Kingdom Ambassadors, the 22nd Biennial Conference.">
            </figure>
        </div>
    </section>

    <section class="volunteer-apply" id="volunteer-application" aria-labelledby="volunteer-form-title">
        <div class="site-container volunteer-apply__layout">
            <div class="volunteer-apply__intro">
                <h2 id="volunteer-form-title">Volunteer application</h2>
                <p>Tell us where you’d like to serve and share a link to your work if you have one.</p>
            </div>

            <div class="volunteer-card">
                @if(session('volunteer_success'))
                    <div class="volunteer-feedback" role="status" tabindex="-1">
                        <h3>Application received</h3>
                        <p>Thank you for offering to serve with the GSF conference media team.</p>
                        @if($whatsappInviteUrl)
                            <a class="volunteer-button volunteer-feedback__action" href="{{ $whatsappInviteUrl }}" target="_blank" rel="noopener noreferrer">
                                Join the WhatsApp community <span aria-hidden="true">↗</span>
                            </a>
                        @endif
                    </div>
                @else
                    <form action="{{ route('conference.volunteers.store') }}" method="POST" class="volunteer-form">
                        @csrf
                        @if($errors->any())
                            <p class="volunteer-error-summary" role="alert" tabindex="-1">Please review the highlighted fields and submit again.</p>
                        @endif

                        @foreach($fields as $key => $field)
                            @php
                                $fieldId = 'volunteer-'.$key;
                                $fieldError = $errors->first($key) ?: $errors->first($key.'.*');
                                $description = trim((isset($field['hint']) ? $fieldId.'-help ' : '').($fieldError ? $fieldId.'-error' : ''));
                                $label = $field['question'] ?? $field['label'];
                                $value = old($key);
                            @endphp
                            @if(isset($field['options']))
                                <fieldset class="volunteer-form__wide"
                                    @if($description !== '') aria-describedby="{{ $description }}" @endif
                                    @if($fieldError) aria-invalid="true" @endif>
                                    <legend>{{ $label }}</legend>
                                    @if(isset($field['hint']))
                                        <p id="{{ $fieldId }}-help" class="volunteer-help">{{ $field['hint'] }}</p>
                                    @endif
                                    <div class="volunteer-form__choices">
                                        @foreach($field['options'] as $option => $optionLabel)
                                            <label class="volunteer-choice">
                                                @if($field['type'] === 'checkbox')
                                                    <input type="checkbox" name="{{ $key }}[]" value="{{ $option }}" @checked(in_array($option, (array) $value, true))>
                                                @else
                                                    <input type="radio" name="{{ $key }}" value="{{ $option }}" @required($field['required']) @checked($value === $option)>
                                                @endif
                                                <span>{{ $optionLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    @if($fieldError)
                                        <p class="volunteer-field-error" id="{{ $fieldId }}-error">{{ $fieldError }}</p>
                                    @endif
                                </fieldset>
                            @elseif($field['type'] === 'chapter')
                                <div class="volunteer-chapter-picker" data-volunteer-chapter>
                                    <label id="{{ $fieldId }}-label" for="{{ $fieldId }}">{{ $label }}</label>
                                    <select class="volunteer-input" id="{{ $fieldId }}" name="{{ $key }}"
                                        data-chapter-select @required($field['required'])
                                        aria-describedby="{{ $description }}"
                                        @if($fieldError) aria-invalid="true" @endif>
                                        <option value="">Search chapters</option>
                                        @foreach($chapters as $chapterId => $chapterName)
                                            <option value="{{ $chapterId }}" @selected((string) $chapterId === $value)>{{ $chapterName }}</option>
                                        @endforeach
                                        <option value="other" @selected($value === 'other')>Other</option>
                                    </select>
                                    <p id="{{ $fieldId }}-help" class="volunteer-help">{{ $field['hint'] }}</p>
                                    @if($fieldError)
                                        <p class="volunteer-field-error" id="{{ $fieldId }}-error">{{ $fieldError }}</p>
                                    @endif
                                    <div class="volunteer-chapter-picker__other" data-other-assembly>
                                        <label for="{{ $fieldId }}-other">Assembly name</label>
                                        <input class="volunteer-input" id="{{ $fieldId }}-other" name="{{ $key }}_other" type="text"
                                            value="{{ is_string(old($key.'_other')) ? old($key.'_other') : '' }}" maxlength="{{ $field['max'] }}"
                                            @error($key.'_other') aria-invalid="true" aria-describedby="{{ $fieldId }}-other-error" @enderror>
                                        @error($key.'_other')
                                            <p class="volunteer-field-error" id="{{ $fieldId }}-other-error">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            @else
                                <div @class(['volunteer-form__wide' => $field['type'] === 'url'])>
                                    <label for="{{ $fieldId }}">
                                        {{ $label }} @unless($field['required']) <span class="volunteer-optional">(optional)</span> @endunless
                                    </label>
                                    <input class="volunteer-input" id="{{ $fieldId }}" name="{{ $key }}" type="{{ $field['type'] }}"
                                        value="{{ is_string($value) ? $value : '' }}" maxlength="{{ $field['max'] }}"
                                        @required($field['required'])
                                        @if(isset($field['autocomplete'])) autocomplete="{{ $field['autocomplete'] }}" @endif
                                        @if($description !== '') aria-describedby="{{ $description }}" @endif
                                        @if($fieldError) aria-invalid="true" @endif>
                                    @if(isset($field['hint']))
                                        <p id="{{ $fieldId }}-help" class="volunteer-help">{{ $field['hint'] }}</p>
                                    @endif
                                    @if($fieldError)
                                        <p class="volunteer-field-error" id="{{ $fieldId }}-error">{{ $fieldError }}</p>
                                    @endif
                                </div>
                            @endif
                        @endforeach

                        <div class="volunteer-form__actions">
                            <button class="volunteer-button" type="submit">Submit application <span aria-hidden="true">→</span></button>
                            <a href="{{ route('site.privacy') }}">Privacy policy</a>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </section>
@endsection

@if($errors->any() || session('volunteer_success'))
    @push('scripts')
        <script>
            document.querySelector('.volunteer-error-summary, .volunteer-feedback')?.focus();
        </script>
    @endpush
@endif

@push('scripts')
    <script src="{{ asset('app-assets/js/core/libraries/jquery.min.js') }}" defer></script>
    <script src="{{ asset('app-assets/vendors/js/forms/select/select2.full.min.js') }}" defer></script>
    <script src="{{ versionedAsset('site/js/conference-volunteers.js') }}" defer></script>
@endpush
