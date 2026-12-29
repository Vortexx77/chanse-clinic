@props(['member'])
@if ($member->photo)
<img src="{{ App\Support\SitePhotos::url($member->photo) }}" {{ $attributes->merge(['alt' => $member->name, 'width' => 480, 'height' => 520]) }}>
@else
<span class="no-photo" aria-hidden="true">{{ mb_substr(Str::initials(preg_replace('/^Dr\.?\s+/u', '', $member->name ?? ''), true), 0, 2) }}</span>
@endif
