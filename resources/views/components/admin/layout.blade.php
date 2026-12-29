@props(['title'])
@php
    $clinicNow = App\Support\ClinicClock::now();
    $me = auth()->user();
    // Someone who chose to stay signed in on this computer is not signed out for being away.
    $idleMinutes = request()->hasCookie(Auth::getRecallerName()) ? null : config('session.lifetime');
@endphp
<!doctype html>
<html lang="en">
<x-admin.head :$title script="resources/js/admin.js"/>
<body @if ($idleMinutes) data-idle="{{ $idleMinutes }}" @endif>
<x-sprite/>
<a class="skip" href="#main">Skip to content</a>
<aside class="side">
    <x-admin.arcs/>
    <a class="brand" href="{{ route('admin.today') }}"><img src="{{ asset('images/logo.webp') }}" alt="" width="380" height="303"><span><b>Chanse</b><span>Clinic admin</span></span></a>
    <nav aria-label="Admin"><x-admin.links :$waitingCount/></nav>
    <div class="side-foot">
        <a class="side-link" href="{{ route('home') }}" target="_blank" rel="noopener"><x-icon name="external-link"/>View website</a>
        <div class="me"><span class="face">{{ mb_substr(Str::initials($me->name, true), 0, 2) }}</span><span><b>{{ $me->name }}</b><span>{{ $me->role->label() }}</span></span><form method="post" action="{{ route('admin.logout') }}">@csrf<button aria-label="Sign out"><x-icon name="log-out"/></button></form></div>
    </div>
</aside>
<div class="page">
    <header class="bar">
        <a class="brand small" href="{{ route('admin.today') }}" aria-label="Today"><img src="{{ asset('images/logo.webp') }}" alt="" width="380" height="303"></a>
        <p class="now"><b data-day>{{ $clinicNow->format('l j F') }}</b><span data-time>{{ $clinicNow->format('g:i A') }} in Namulanda</span></p>
        <x-theme-switch/>
        <form class="only-small" method="post" action="{{ route('admin.logout') }}">@csrf<button class="round" aria-label="Sign out"><x-icon name="log-out"/></button></form>
    </header>
    <main id="main" tabindex="-1">
{{ $slot }}
    </main>
</div>
<nav class="dock" aria-label="Admin sections"><span class="glass"></span><x-admin.links :$waitingCount/></nav>
<dialog class="drawer" aria-labelledby="drawer-title"></dialog>
<div @class(['toast', 'show' => session('toast') || $errors->any()]) role="status" aria-live="polite">{{ session('toast') ?? $errors->first() }}</div>
</body>
</html>
