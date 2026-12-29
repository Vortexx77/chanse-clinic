@props(['title'])
{{-- The admin script asks for the panel alone and opens it over the page. Anyone else gets a page of its own. --}}
@if (request()->hasHeader('X-Drawer'))
{{ $slot }}
@else
<x-admin.layout :$title><div class="panel standalone">{{ $slot }}</div></x-admin.layout>
@endif
