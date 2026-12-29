@props(['title', 'script'])
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | Chanse Clinic admin</title>
    <x-theme-start/>
    <link rel="icon" href="{{ asset('images/logo.webp') }}">
    @vite(['resources/css/admin.css', $script])
</head>
