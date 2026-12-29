@props(['title', 'description' => 'Chanse Physician & Children’s Clinic on Kampala–Entebbe Road in Namulanda. Doctors, laboratory and emergency care, open 24 hours every day.', 'indexed' => true, 'booking' => true])
@php
    $phone = config('clinic.phone');
    $shownPhone = App\Support\PhoneNumber::display($phone);
    $pages = ['home' => ['Home', 'house'], 'about' => ['About', 'hospital'], 'services' => ['Services', 'stethoscope'], 'doctors' => ['Doctors', 'users-round'], 'contact' => ['Contact', 'phone-call']];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | Chanse Physician &amp; Children’s Clinic</title>
    <meta name="description" content="{{ $description }}">
    @if ($indexed)
        <link rel="canonical" href="{{ url()->current() }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ $title }} | Chanse Clinic">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:image" content="{{ asset('images/storefront.webp') }}">
        <meta name="twitter:card" content="summary_large_image">
    @else
        <meta name="robots" content="noindex">
    @endif
    <x-theme-start/>
    <link rel="icon" href="{{ asset('images/logo.webp') }}">
    @vite(['resources/css/site.css', 'resources/js/site.js'])
    {{ $head ?? '' }}
</head>
<body>
<x-sprite/>
<a class="skip" href="#main">Skip to content</a>
<nav class="nav" aria-label="Main">
    <span class="glass"></span>
    <a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/logo.webp') }}" alt="" width="380" height="303"><span><b>Chanse</b><span>Physician &amp; Children’s Clinic</span></span></a>
    <div class="dock">
        <span class="glass"></span>
        <ul>
            <li class="lens" aria-hidden="true"></li>
            @foreach ($pages as $page => [$label, $line])
                <li><a href="{{ route($page) }}" @if (request()->routeIs($page)) aria-current="page" @endif>@include("lines.{$line}")<span>{{ $label }}</span></a></li>
            @endforeach
        </ul>
    </div>
    <x-theme-switch/>
    <a class="btn btn-main" href="{{ route('visits.create') }}" data-book>Book<span class="wide"> Appointment</span></a>
</nav>
<main id="main">
    {{ $slot }}
</main>
<footer class="dark">
    <svg class="arcs" viewBox="0 0 560 420" aria-hidden="true">
        @foreach ([270, 226, 182, 138] as $ring => $radius)
            <path d="M{{ 280 - $radius }} 420V{{ $radius + 20 + $ring * 44 }}a{{ $radius }} {{ $radius }} 0 0 1 {{ 2 * $radius }} 0V420" stroke="{{ $ring % 2 ? '#6be3a2' : '#8cc4ff' }}" stroke-opacity="{{ .5 - $ring * .08 }}"/>
        @endforeach
    </svg>
    <div class="wrap foot">
        <div>
            <a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/logo.webp') }}" alt="" width="380" height="303" loading="lazy"><span><b>Chanse</b><span>Physician &amp; Children’s Clinic</span></span></a>
            <p>Providing quality healthcare services with compassion and excellence.</p>
            <ul class="foot-contact">
                <li><a href="tel:+{{ $phone }}"><x-icon name="phone"/> {{ $shownPhone }}</a></li>
                <li><a href="{{ config('clinic.map_url') }}"><x-icon name="map-pin"/> Kampala–Entebbe Road, Namulanda</a></li>
                <li><x-icon name="clock"/> Open 24 hours, every day</li>
            </ul>
        </div>
        <div>
            <h2>Quick links</h2>
            <ul>
                @foreach ($pages as $page => [$label])
                    <li><a href="{{ route($page) }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h2>Services</h2>
            <ul>
                @foreach ($footerServices as $department)
                    <li><a href="{{ route('services') }}#{{ $department->slug }}">{{ $department->name }}</a></li>
                @endforeach
            </ul>
        </div>
        <div id="newsletter">
            <h2>Newsletter</h2>
            <p>Subscribe for updates and health tips.</p>
            <form class="news-form" method="post" action="{{ route('newsletter.store') }}">
                @csrf
                <div class="trap" aria-hidden="true"><label>Leave this empty<input name="company_website" tabindex="-1" autocomplete="off"></label></div>
                <input id="news-email" name="newsletter_email" type="email" required maxlength="255" autocomplete="email" placeholder="Enter your email" aria-label="Your email" value="{{ $errors->newsletter->any() ? old('newsletter_email') : '' }}">
                <button aria-label="Subscribe"><x-icon name="send"/></button>
            </form>
            <p role="status">{{ session('newsletter') ?? $errors->newsletter->first() }}</p>
        </div>
    </div>
    <div class="wrap legal"><span>© {{ now()->year }} Chanse Clinic. All rights reserved. <a href="{{ route('privacy') }}">Privacy</a></span><span>Designed &amp; developed by Vortexx</span></div>
    <a class="chat" href="https://wa.me/{{ config('clinic.whatsapp') }}" aria-label="Chat on WhatsApp"><x-icon name="message-circle"/></a>
    <a class="to-top" href="#main" aria-label="Back to top"><span class="glass"></span><svg class="ring-progress" viewBox="0 0 60 60" aria-hidden="true"><circle cx="30" cy="30" r="27"/><circle class="done" cx="30" cy="30" r="27" pathLength="1"/></svg><x-icon name="arrow-up"/><span class="percent" aria-hidden="true">0%</span></a>
</footer>
@if ($booking)
    <dialog id="booking" aria-labelledby="booking-title">
        <header><h2 id="booking-title">Book an <span class="grad">appointment</span></h2><button class="close" type="button" data-close aria-label="Close"><x-icon name="x"/></button></header>
        <x-booking-form/>
    </dialog>
@endif
</body>
</html>
