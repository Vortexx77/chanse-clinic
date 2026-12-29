<x-layout title="Our doctors" description="Meet the doctors, nurses, lab technicians and front desk of Chanse Clinic in Namulanda.">
    <x-page-top>
        <h1>Meet our <span class="grad">doctors</span></h1>
        <p>Our team of experienced medical professionals is dedicated to providing the best healthcare for you and your family.</p>
        <x-slot:photo><div class="trio"><x-site-image name="t-angella" alt="Angella, a midwife" width="480" height="520"/><x-site-image name="doctor-desk" alt="Dr. Kevin Nandawula at work" width="1100" height="1247"/><x-site-image name="t-muhumuza" alt="Desire, a lab technician, at a microscope" width="480" height="520"/></div></x-slot>
    </x-page-top>
    @if ($specialists->isNotEmpty())
        <section class="section wrap">
            <div class="head"><h2>Our <span class="grad">specialists</span></h2></div>
            <div class="leads slide" role="group" aria-label="Specialists" tabindex="0">
                @foreach ($specialists as $member)
                    <article><div class="arch"><x-portrait :$member width="640" height="760"/></div><h3>{{ $member->name }}</h3><p>{{ $member->job_title }}</p></article>
                @endforeach
            </div>
        </section>
    @endif
    <section class="section tinted"><div class="wrap">
        <div class="head"><h2>More <span class="grad">staff members</span></h2></div>
        <div class="people">
            @foreach ($colleagues as $member)
                <article><x-portrait :$member loading="lazy"/><h3>{{ $member->name }}</h3><p>{{ $member->job_title }}</p></article>
            @endforeach
            <article class="invite"><x-picture name="care"/><h3>Not sure who to see?</h3><p>Tell us what’s wrong and we’ll guide you.</p><a class="btn btn-main" href="{{ route('visits.create') }}" data-book>Book a visit</a></article>
        </div>
    </div></section>
    <x-emergency-strip/>
</x-layout>
