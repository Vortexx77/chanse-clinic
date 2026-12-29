@props(['title'])
{{-- Reads nothing from the database, which may be what failed. --}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | Chanse Clinic</title>
    <x-theme-start/>
    <link rel="icon" href="{{ asset('images/logo.webp') }}">
    @vite(['resources/css/site.css'])
</head>
<body>
<x-sprite/>
<main class="wrap notice">
    <a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/logo.webp') }}" alt="" width="380" height="303"><span><b>Chanse</b><span>Physician &amp; Children’s Clinic</span></span></a>
    <h1>{{ $title }}</h1>
    <p class="lead">{{ $slot }}</p>
    <div class="actions"><a class="btn btn-main" href="tel:+{{ config('clinic.phone') }}"><x-icon name="phone"/> Call {{ App\Support\PhoneNumber::display(config('clinic.phone')) }}</a><a class="btn btn-line" href="{{ route('home') }}">Go to the home page</a></div>
</main>
</body>
</html>
