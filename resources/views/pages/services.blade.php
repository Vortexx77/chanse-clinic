<x-layout title="Medical services" description="Physician, laboratory, pediatrics, maternity, immunization, gynecology, ECG and ECHO at Chanse Clinic in Namulanda, open 24 hours.">
    <x-page-top>
        <h1>Our <span class="grad">medical services</span></h1>
        <p>Comprehensive healthcare services delivered with expertise and compassion.</p>
        <x-slot:photo><x-site-image name="hero-care" alt="A Chanse nurse caring for a patient in bed" width="1900" height="1268" class="focus-hero-care"/></x-slot>
    </x-page-top>
    <section class="section wrap">
        <div class="head split"><h2>Our <span class="grad">featured services</span></h2><p class="lead">Discover a comprehensive range of medical services designed to meet your healthcare needs.</p></div>
        <x-department-cards :departments="$featured" booking/>
    </section>
    @if ($more->isNotEmpty())
        <section class="section wrap continued">
            <div class="head"><h2>More <span class="grad">services</span></h2></div>
            <div class="rows">
                @foreach ($more as $department)
                    <article id="{{ $department->slug }}">
                        @if ($department->photo)<img src="{{ App\Support\SitePhotos::url($department->photo) }}" alt="" width="1100" height="825" loading="lazy">@else<span></span>@endif
                        <div><x-picture :name="$department->picture"/><h3>{{ $department->name }}</h3><p>{{ $department->summary }}</p></div>
                        <x-ticks :items="$department->offers"/>
                        <a class="link" href="{{ route('visits.create', ['service' => $department->bookingChoice()]) }}" data-book="{{ $department->bookingChoice() }}" aria-label="Book {{ $department->name }}">Book <x-go/></a>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
    <x-emergency-strip/>
</x-layout>
