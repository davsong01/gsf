@extends('frontend.site.layout')

@section('title', "Contact GSF — GOFAMINT Students' Fellowship")
@section('mainClass', 'public-page')
@section('activeSection', 'about')

@section('content')
<section class="inner-hero inner-hero--strategies">
    <div class="inner-hero__pattern" aria-hidden="true"></div>
    <div class="site-container inner-hero__grid">
        <div class="inner-hero__copy">
            <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="{{ route('home.index') }}">Home</a><span>·</span><span>About GSF</span></nav>
            <div class="eyebrow eyebrow--light"><span></span> Contact Us</div>
            <h1>Let’s stay <em>connected.</em></h1>
            <p>Have a question about the Fellowship, a campus, a conference or your account? Send us a message.</p>
        </div>
    </div>
</section>

<section class="site-info">
    <div class="site-container site-info__grid">
        <div class="site-info__intro">
            <div class="eyebrow"><span></span> Get in Touch</div>
            <h2>We’d love to hear from you.</h2>
            <p>Use the form and the GSF team will receive your message. For campus-specific questions, you can also contact the fellowship through its campus page.</p>
            @php($contactEmail = $siteSettings?->site_contact_email ?: $siteSettings?->official_email)
            @if(filled($contactEmail))
                <a class="site-info__email" href="mailto:{{ $contactEmail }}">{{ $contactEmail }} <span aria-hidden="true">↗</span></a>
            @endif
            <div class="site-info__links">
                <a href="{{ route('people.campuses') }}">Find a campus <span aria-hidden="true">→</span></a>
                <a href="{{ route('conferences.index') }}">Explore conferences <span aria-hidden="true">→</span></a>
                <a href="{{ route('site.privacy') }}">Privacy questions <span aria-hidden="true">→</span></a>
            </div>
        </div>

        <div class="site-contact-card">
            <h2>Send a message</h2>
            <p>Tell us how we can help, and include the details we need to respond.</p>
            @if(session('contact_success'))<div class="site-contact-card__feedback" role="status">{{ session('contact_success') }}</div>@endif
            @if(session('contact_error'))<div class="site-contact-card__feedback site-contact-card__feedback--error" role="alert">{{ session('contact_error') }}</div>@endif
            @if($errors->any())<div class="site-contact-card__feedback site-contact-card__feedback--error" role="alert"><strong>Please check these fields:</strong><ul>@foreach(['name' => 'Your name', 'email' => 'Email address', 'subject' => 'Subject', 'message' => 'Message', 'security_answer' => 'Security question'] as $field => $label)@if($errors->has($field))<li>{{ $label }}: {{ $errors->first($field) }}</li>@endif @endforeach</ul></div>@endif
            <form action="{{ route('about.contact.submit') }}" method="POST">
                @csrf
                <div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden;" tabindex="-1">
                    <label for="contact-website">Leave this field empty</label>
                    <input id="contact-website" name="website" type="text" value="" autocomplete="off" tabindex="-1">
                </div>
                <div class="site-contact-card__row">
                    <div><label for="contact-name">Your name</label><input id="contact-name" name="name" value="{{ old('name') }}" maxlength="120" autocomplete="name" required @class(['is-invalid' => $errors->has('name')]) @if($errors->has('name'))aria-invalid="true" aria-describedby="contact-name-error"@endif>@error('name')<small id="contact-name-error" class="site-contact-card__error">{{ $message }}</small>@enderror</div>
                    <div><label for="contact-email">Email address</label><input id="contact-email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required @class(['is-invalid' => $errors->has('email')]) @if($errors->has('email'))aria-invalid="true" aria-describedby="contact-email-error"@endif>@error('email')<small id="contact-email-error" class="site-contact-card__error">{{ $message }}</small>@enderror</div>
                </div>
                <label for="contact-subject">Subject</label><input id="contact-subject" name="subject" value="{{ old('subject') }}" maxlength="160" placeholder="How can we help?" required @class(['is-invalid' => $errors->has('subject')]) @if($errors->has('subject'))aria-invalid="true" aria-describedby="contact-subject-error"@endif>@error('subject')<small id="contact-subject-error" class="site-contact-card__error">{{ $message }}</small>@enderror
                <label for="contact-message">Message</label><textarea id="contact-message" name="message" rows="6" maxlength="5000" required @class(['is-invalid' => $errors->has('message')]) @if($errors->has('message'))aria-invalid="true" aria-describedby="contact-message-error"@endif>{{ old('message') }}</textarea>@error('message')<small id="contact-message-error" class="site-contact-card__error">{{ $message }}</small>@enderror
                <label for="contact-security-answer">Security question: What is {{ $securityQuestion }}?</label><input id="contact-security-answer" name="security_answer" type="number" inputmode="numeric" autocomplete="off" value="{{ old('security_answer') }}" required @class(['is-invalid' => $errors->has('security_answer')]) @if($errors->has('security_answer'))aria-invalid="true" aria-describedby="contact-security-answer-error"@endif>@error('security_answer')<small id="contact-security-answer-error" class="site-contact-card__error">{{ $message }}</small>@enderror
                <button class="button button--blue" type="submit">Send message <span aria-hidden="true">→</span></button>
                <p class="site-contact-card__privacy">Your details are used to respond to this message. <a href="{{ route('site.privacy') }}">Read our privacy policy.</a></p>
            </form>
        </div>
    </div>
</section>
@endsection

@push('scripts')
    @if($errors->any())
        <script>
            document.querySelector('.site-contact-card__feedback--error')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            document.querySelector('.site-contact-card [aria-invalid="true"]')?.focus({ preventScroll: true });
        </script>
    @endif
@endpush
