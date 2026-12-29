@php
    $phone = config('clinic.phone');
    $slides = [
        ['hero-waiting', 1900, 1357, 'Two smiling women in the waiting area, one in Chanse uniform', ['Your', 'neighborhood', 'health partner'], 'Friendly and professional medical services, dedicated to our local community, day and night.'],
        ['hero-team', 1700, 1333, 'Five members of the Chanse team at reception', ['Expert', 'medical', 'professionals'], 'Experienced doctors, nurses and lab staff, dedicated to your well-being.'],
        ['hero-care', 1900, 1268, 'A Chanse nurse caring for a patient in bed', ['Nurturing your', 'well-being', ''], 'Supporting your health journey with preventive care and personal attention.'],
    ];
    $strengths = [
        ['shield', 'Trusted facility', 'Care delivered with skill, honesty and integrity.'],
        ['baby', 'Pediatrics', 'Compassionate care from newborns to adolescents: growth, development and wellness.'],
        ['cardio', 'Advanced technology', 'Modern medical equipment and a fully equipped laboratory on site.'],
        ['care', 'Patient-centered care', 'Personal treatment plans, explained clearly and kindly.'],
    ];
    $rooms = [
        ['storefront', 1400, 1050, 'The front of Chanse Clinic', 'pin', 'The clinic', 'On Kampala–Entebbe Road in Namulanda. The door is open day and night.'],
        ['reception-wide', 1900, 1268, 'A team member at the reception desk', 'phone', 'Reception', 'Your first stop. We take your details and guide you to the right person.'],
        ['sample', 900, 1260, 'A blood sample being prepared for testing', 'microscope', 'Laboratory', 'Samples are taken and tested here, in the same building.'],
        ['hero-care', 1900, 1268, 'A nurse caring for a patient in bed', 'care', 'Patient care', 'Our nurses stay close by, through your treatment and after it.'],
        ['pharmacy', 1000, 1100, 'A team member in the pharmacy', 'capsule', 'Pharmacy', 'Collect your medicine before you go home.'],
    ];
    $quotes = [
        'Ronny Adams' => 'The care I received at Chanse Clinic was exceptional. The doctors and staff were professional, caring, and made me feel like family throughout my treatment journey.',
        'Kamugisha Collin' => 'The personalized care approach exceeded my expectations, and I’m grateful for the comprehensive support throughout my journey.',
        'Mukasa Godfrey' => 'They made my children feel comfortable and explained everything clearly. Their gentle approach and medical expertise give me complete confidence in their care.',
        'David Okello' => 'When I needed emergency care, Chanse Clinic was there immediately. The response time and quality of care were outstanding.',
        'Lisa Marinya' => 'My maternity experience at Chanse Clinic was beautiful. The staff was supportive, caring, and made my pregnancy journey memorable and safe.',
        'Robert Mugabe' => 'I appreciate their attention to detail and follow-up care. They truly understand the importance of preventive healthcare.',
    ];
@endphp
<x-layout title="Most trusted partner for your health">
    <section class="hero dark" data-rotator aria-label="Welcome"><div class="wrap">
        <div class="hero-text">
            <div class="stack">
                @foreach ($slides as [, , , , [$before, $bright, $after], $text])
                    <div @class(['on' => $loop->first])>
                        @if ($loop->first)<h1>{{ $before }} <span class="grad">{{ $bright }}</span> {{ $after }}</h1>@else<h2>{{ $before }} <span class="grad">{{ $bright }}</span> {{ $after }}</h2>@endif
                        <p>{{ $text }}</p>
                    </div>
                @endforeach
            </div>
            <div class="actions"><a class="btn btn-white" href="{{ route('visits.create') }}" data-book>Book Appointment <x-go/></a><a class="btn btn-line" href="{{ route('services') }}">Our services</a></div>
            <div class="dots">
                @foreach ($slides as $slide)
                    <button type="button" data-go aria-label="Slide {{ $loop->iteration }}" aria-current="{{ $loop->first ? 'true' : 'false' }}"></button>
                @endforeach
                <button type="button" data-pause aria-label="Pause slides"><x-icon name="pause"/></button>
            </div>
        </div>
        <div class="arch">
            <i class="halo" aria-hidden="true"></i>
            <div class="chip chip-open"><span class="glass"></span><x-picture name="clock"/><span><b>Open now</b><span data-clock>24 hours a day</span></span></div>
            <div class="chip chip-care"><span class="glass"></span><x-picture name="cardio"/><span><b>24/7</b>Emergency care</span></div>
            <div class="stack">
                @foreach ($slides as [$photo, $width, $height, $alt])
                    @if ($loop->first)
                        <x-site-image :name="$photo" :$alt :$width :$height class="on focus-{{ $photo }}" fetchpriority="high"/>
                    @else
                        <x-site-image :name="$photo" :$alt :$width :$height class="focus-{{ $photo }}" loading="lazy"/>
                    @endif
                @endforeach
            </div>
        </div>
    </div></section>

    <form class="quick wrap" method="get" action="{{ route('visits.create') }}" aria-label="Quick booking">
        <label>What do you need?<select id="q-service" name="service"><x-service-options/></select></label>
        <label>Which day?<input id="q-date" name="visit_date" type="date" value="{{ App\Support\ClinicClock::today()->toDateString() }}" min="{{ App\Support\ClinicClock::today()->toDateString() }}" max="{{ App\Support\ClinicClock::lastBookableDay()->toDateString() }}"></label>
        <label>What time?<select id="q-time" name="time_slot"><x-time-options/></select></label>
        <button class="btn btn-main">Continue <x-go/></button>
    </form>

    <section class="section wrap welcome">
        <div>
            <h2>Most trusted partner for <span class="grad">your health</span></h2>
            <p class="lead">Experience healthcare with expert medical professionals who know you by name. We bring comprehensive services, modern equipment and compassionate care together under one roof in Namulanda.</p>
            <div class="actions"><a class="btn btn-main" href="{{ route('visits.create') }}" data-book>Book Appointment <x-go/></a><a class="btn btn-line" href="{{ route('about') }}">About the clinic</a></div>
            <div class="stats"><div><b>24/7</b>Emergency care</div><div><b>5+</b>Expert doctors</div><div><b>1k+</b>Happy patients</div></div>
        </div>
        <div class="arch"><x-site-image name="doctor-desk" alt="Dr. Kevin Nandawula working at a laptop" width="1100" height="1247" loading="lazy"/><div class="float"><x-picture name="stethoscope"/><span><b>Expert doctors</b>Available 24/7</span></div></div>
    </section>

    <section class="section plus"><div class="wrap bento">
        <div class="bento-head"><h2>Excellence in <span class="grad">healthcare</span></h2><p class="lead">We are committed to the highest quality of care, with a focus on your comfort from the moment you walk in.</p></div>
        <figure><x-site-image name="analyser" alt="A Chanse lab technician working with an analyser" width="900" height="1260" loading="lazy"/><figcaption class="chip"><span class="glass"></span><x-picture name="microscope"/><span><b>On-site laboratory</b>Tests done here</span></figcaption></figure>
        @foreach ($strengths as [$picture, $title, $text])
            <article class="tile"><x-picture :name="$picture"/><h3>{{ $title }}</h3><p>{{ $text }}</p></article>
        @endforeach
    </div></section>

    @if ($featured->isNotEmpty())
        <section class="section wrap" id="services">
            <div class="head split"><h2>Comprehensive <span class="grad">healthcare</span> solutions</h2><p class="lead">A wide range of medical services, so you and your family receive the best possible care in one place.</p></div>
            <x-department-cards :departments="$featured"/>
            @if ($more->isNotEmpty())
                <div class="more">
                    @foreach ($more as $department)
                        <a href="{{ route('services') }}#{{ $department->slug }}"><x-picture :name="$department->picture"/><span>{{ $department->name }}</span><x-icon name="arrow-up-right"/></a>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    <section class="section wrap inside" aria-labelledby="inside">
        <div class="head split"><h2 id="inside">Take a look <span class="grad">inside</span></h2><p class="lead">Five doors, one building. See where you’ll go when you visit us.</p></div>
        <ul class="doors slide" tabindex="0" aria-label="Rooms in the clinic">
            @foreach ($rooms as [$photo, $width, $height, $alt, $picture, $name, $text])
                <li @class(['open' => $loop->index === 1])>
                    <figure><x-site-image :name="$photo" :$alt :$width :$height class="focus-room-{{ $photo }}" loading="lazy"/></figure>
                    <div class="door-text"><span class="door-icon"><x-picture :name="$picture"/></span><div><h3>{{ $name }}</h3><p>{{ $text }}</p></div></div>
                    <button type="button" aria-label="Open {{ lcfirst($name) }}" aria-pressed="{{ $loop->index === 1 ? 'true' : 'false' }}"></button>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="section voices" data-rotator aria-label="Patient stories"><div class="wrap">
        <div class="arch"><x-site-image name="nurses" alt="Three smiling Chanse nurses in uniform" width="1080" height="771" loading="lazy"/></div>
        <div class="quote"><h2>What our <span class="grad">patients say</span></h2><div class="stack">
            @foreach ($quotes as $quote)
                <blockquote @class(['on' => $loop->first])>“{{ $quote }}”</blockquote>
            @endforeach
        </div></div>
        <ul>
            @foreach ($quotes as $name => $quote)
                <li><button type="button" data-go aria-current="{{ $loop->first ? 'true' : 'false' }}">{{ $name }}</button></li>
            @endforeach
        </ul>
    </div></section>

    <section class="sos dark" id="emergency">
        <svg class="beat" viewBox="0 0 1440 150" preserveAspectRatio="none" aria-hidden="true"><path pathLength="1" vector-effect="non-scaling-stroke" d="M0 80H250l22-24 22 24h34l16 26 30-100 32 134 20-60h40l24-30 26 30H760l22-24 22 24h34l16 26 30-100 32 134 20-60h40l24-30 26 30H1440"/></svg>
        <div class="wrap">
            <div class="sos-text">
                <x-picture name="ambulance"/><h2>24/7 emergency care</h2>
                <p class="lead">Our emergency team is here through the night, every night, with experienced medical professionals ready to provide immediate care when you need it most.</p>
                <a class="tel" href="tel:+{{ $phone }}">{{ App\Support\PhoneNumber::display($phone) }}</a>
                <div class="actions"><a class="btn btn-white" href="tel:+{{ $phone }}"><x-icon name="phone"/> Call now</a><a class="btn btn-line" href="{{ config('clinic.map_url') }}">Get directions</a></div>
            </div>
            <div class="arch"><x-site-image name="emergency" alt="A smiling member of the Chanse team at the desk" width="1125" height="723" loading="lazy"/></div>
        </div>
    </section>

    <section class="section wrap">
        <div class="head split"><h2>Chanse <span class="grad">updates</span></h2><p class="lead">The latest from the clinic: new services, new equipment and health programs for your family.</p></div>
        <div class="news">
            <article><figure><x-site-image name="ecg" alt="The clinic’s ECG machine" width="1200" height="900" loading="lazy"/></figure><div><time datetime="2025-04-05">April 5, 2025</time><h3>Cardiology services at Chanse Clinic</h3><p>Expert heart care, including ECG, ECHO, hypertension management and personalized treatment plans.</p></div></article>
            <div>
                <article><figure><x-site-image name="immunisation" alt="A patient receiving a vaccination" width="1100" height="733" loading="lazy"/></figure><div><time datetime="2025-04-10">April 10, 2025</time><h3>Children’s immunization</h3><p>The latest on our immunization program and safety protocols.</p></div></article>
                <article><figure><x-site-image name="room" alt="An examination room at the clinic" width="1100" height="1100" loading="lazy"/></figure><div><time datetime="2025-04-15">April 15, 2025</time><h3>New care unit opening</h3><p>We’re expanding our cardiac care facilities with new equipment and staff.</p></div></article>
            </div>
        </div>
    </section>
</x-layout>
