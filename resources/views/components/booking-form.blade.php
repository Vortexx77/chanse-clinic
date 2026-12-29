@php
    use App\Enums\TimeSlot;
    use App\Support\BookingOptions;
    use App\Support\ClinicClock;

    // The quick form on the home page sends its answers here when scripts are off.
    $answer = fn (string $name) => old($name, is_string(request()->query($name)) ? request()->query($name) : null);
@endphp
<form method="post" action="{{ route('visits.store') }}" data-sends>
    <x-form-key/>
    <div class="fields">
        <x-field id="b-name" name="name" label="Full name"><input id="b-name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required data-empty="Please tell us your name."></x-field>
        <x-field id="b-phone" name="phone" label="Phone number"><x-phone-input id="b-phone"/></x-field>
        <x-field id="b-service" name="service" label="Service" full>
            <select id="b-service" name="service" required data-empty="Please choose a service."><x-service-options :selected="$answer('service')"/></select>
        </x-field>
        <x-field id="b-date" name="visit_date" label="Preferred date"><input id="b-date" name="visit_date" type="date" value="{{ $answer('visit_date') }}" min="{{ ClinicClock::today()->toDateString() }}" max="{{ ClinicClock::lastBookableDay()->toDateString() }}" required data-empty="Please choose a day." data-problem="Please choose a day from today to {{ ClinicClock::lastBookableDay()->format('j F') }}."></x-field>
        <x-field id="b-time" name="time_slot" label="Preferred time">
            <select id="b-time" name="time_slot"><x-time-options :selected="$answer('time_slot')"/></select>
        </x-field>
        <x-field id="b-notes" name="notes" label="Notes" optional full><textarea id="b-notes" name="notes" rows="3" maxlength="500">{{ old('notes') }}</textarea></x-field>
    </div>
    <p class="failed" role="alert" hidden></p>
    <button class="btn btn-main">Book Appointment <x-go/></button>
    <p class="consent">We use these details only to arrange your visit. <a href="{{ route('privacy') }}">Privacy</a></p>
</form>
<div class="sent" hidden>
    <span class="disc"><x-icon name="check"/></span>
    <h3 tabindex="-1">Thank you. We’ll call you to confirm.</h3>
    <p>If it’s urgent, don’t wait. Call <a href="tel:+{{ config('clinic.phone') }}">{{ App\Support\PhoneNumber::display(config('clinic.phone')) }}</a> at any hour.</p>
</div>
