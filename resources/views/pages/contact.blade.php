@php
    $phone = config('clinic.phone');
    $alternative = config('clinic.phone_alternative');
@endphp
<x-layout title="Contact">
    <x-page-top>
        <h1>Get in <span class="grad">touch</span></h1>
        <p>We’re here to help. Contact us with any questions, or to schedule an appointment.</p>
        <x-slot:photo><x-site-image name="reception" alt="A smiling receptionist at the Chanse Clinic desk" width="1100" height="1400" class="focus-reception"/></x-slot>
    </x-page-top>
    <section class="section wrap reach">
        <div>
            <h2>Talk to us, <span class="grad">any hour</span></h2>
            <dl>
                <div><dt><x-picture name="phone"/>Phone</dt><dd><a href="tel:+{{ $phone }}">{{ App\Support\PhoneNumber::display($phone) }}</a>@if ($alternative)<br><a href="tel:+{{ $alternative }}">{{ App\Support\PhoneNumber::display($alternative) }}</a>@endif</dd></div>
                <div><dt><x-picture name="pin"/>Address</dt><dd>Kampala–Entebbe Road, Namulanda, next to Kisubi Schools</dd></div>
                <div><dt><x-picture name="clock"/>Working hours</dt><dd>Monday to Sunday, 24 hours</dd></div>
                <div><dt><x-picture name="mail"/>Email</dt><dd><a href="mailto:{{ config('clinic.email') }}">{{ config('clinic.email') }}</a></dd></div>
            </dl>
        </div>
        <div class="panel" id="message">
            <form method="post" action="{{ route('messages.store') }}" data-sends @if (session('message_sent')) hidden @endif>
                <x-form-key/>
                <h3 class="form-title">Send us a message</h3>
                <div class="fields">
                    <x-field id="c-first" name="first_name" label="First name"><input id="c-first" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" maxlength="59" required data-empty="Please add your first name."></x-field>
                    <x-field id="c-last" name="last_name" label="Last name"><input id="c-last" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" maxlength="59" required data-empty="Please add your last name."></x-field>
                    <x-field id="c-email" name="email" label="Email address" optional><input id="c-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" data-problem="Please check this email address."></x-field>
                    <x-field id="c-phone" name="phone" label="Phone number"><x-phone-input id="c-phone"/></x-field>
                    <x-field id="c-message" name="message" label="Message" full><textarea id="c-message" name="message" rows="5" maxlength="2000" required data-empty="Please write your message.">{{ old('message') }}</textarea></x-field>
                </div>
                <p class="failed" role="alert" hidden></p>
                <button class="btn btn-main">Send message <x-go/></button>
                <p class="consent">We use these details only to answer you. <a href="{{ route('privacy') }}">Privacy</a></p>
            </form>
            <div class="sent" @unless (session('message_sent')) hidden @endunless><span class="disc"><x-icon name="check"/></span><h3 tabindex="-1">Thank you for your message.</h3><p>We’ll get back to you as soon as we can.</p></div>
        </div>
    </section>
    <section class="map" aria-label="Map">
        <iframe title="Map to Chanse Clinic" loading="lazy" referrerpolicy="no-referrer" src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3989.8037829358536!2d32.54382857507038!3d0.15466949984382872!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xa402688c78fa48cf%3A0x8208d3af97c16221!2sCHANSE%20PHYSICIAN%20AND%20CHILDREN&#39;S%20CLINIC!5e0!3m2!1sen!2sug!4v1750792611951!5m2!1sen!2sug"></iframe>
        <div class="panel"><h2>Find us on the map</h2><p>On the main road in Namulanda, with ample parking for our patients.</p><a class="btn btn-main" href="{{ config('clinic.map_url') }}"><x-icon name="navigation"/> Get directions</a></div>
    </section>
</x-layout>
