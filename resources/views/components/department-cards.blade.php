@props(['departments', 'booking' => false])
<div class="cards slide" role="group" aria-label="Featured services" tabindex="0">
    @foreach ($departments as $department)
        <article class="card" id="{{ $department->slug }}">
            <figure>@if ($department->photo)<img src="{{ App\Support\SitePhotos::url($department->photo) }}" alt="" width="1000" height="1100" loading="lazy">@endif</figure>
            <span class="badge"><x-picture :name="$department->picture"/></span>
            <h3>{{ $department->name }}</h3>
            <p>{{ $department->summary }}</p>
            <x-ticks :items="$department->offers"/>
            @if ($booking)
                <a class="link" href="{{ route('visits.create', ['service' => $department->bookingChoice()]) }}" data-book="{{ $department->bookingChoice() }}" aria-label="Book {{ $department->name }}">Book this service <x-go/></a>
            @else
                <a class="link" href="{{ route('services') }}#{{ $department->slug }}" aria-label="Learn more about {{ $department->name }}">Learn more <x-go/></a>
            @endif
        </article>
    @endforeach
</div>
