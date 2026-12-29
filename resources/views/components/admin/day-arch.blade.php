@props(['visits', 'clinicNow' => null])
@php
    // The day as the arch from the clinic's logo: 6 am on the left, round to 6 am on the right.
    $radius = 150;
    $at = function (float $hour, float $radius = 150): array {
        $angle = M_PI * (1 - ($hour - 6) / 24);

        return [round(200 + $radius * cos($angle), 1), round(200 - $radius * sin($angle), 1)];
    };
    $stretch = fn (float $from, float $to) => 'M'.implode(',', $at($from))."A{$radius} {$radius} 0 0 1 ".implode(',', $at($to));
    $hour = $clinicNow ? $clinicNow->hour + $clinicNow->minute / 60 : null;
    $hour = $hour !== null && $hour < 6 ? $hour + 24 : $hour;
    $perSlot = $visits->countBy(fn ($visit) => $visit->time_slot?->value ?? '');
@endphp
<svg class="day-arch" viewBox="0 0 400 236" aria-hidden="true">
    <g class="tracks">
        @foreach (App\Enums\TimeSlot::cases() as $slot)
            @php([$from, $to] = [$slot->span()[0] + .45, $slot->span()[1] - .45])
            <path d="{{ $stretch($from, $to) }}"/>
            @if ($hour > $from)<path class="passed" d="{{ $stretch($from, min($to, $hour)) }}"/>@endif
        @endforeach
    </g>
    <g class="hours">
        @foreach ([12 => '12 pm', 17 => '5 pm', 22 => '10 pm'] as $mark => $label)
            <text x="{{ $at($mark, 183)[0] }}" y="{{ $at($mark, 183)[1] }}">{{ $label }}</text>
        @endforeach
        <text x="50" y="226">6 am</text><text x="350" y="226">6 am</text>
    </g>
    <g class="counts">
        @foreach (App\Enums\TimeSlot::cases() as $slot)
            @if ($total = $perSlot->get($slot->value))
                @php([$x, $y] = $at(array_sum($slot->span()) / 2))
                <g><circle cx="{{ $x }}" cy="{{ $y }}" r="15"/><text x="{{ $x }}" y="{{ $y }}">{{ $total }}</text></g>
            @endif
        @endforeach
    </g>
    @if ($hour !== null)
        <g class="sky {{ $hour >= 18.75 ? 'moon' : 'sunny' }}" transform="translate({{ implode(' ', $at($hour)) }})"><circle class="aura" r="25"/><circle class="orb" r="19"/>
            @if ($hour >= 18.75)<path d="M5 -9.500A10.500 10.500 0 1 0 9.500 5 8.500 8.500 0 0 1 5 -9.500z"/>@else<circle r="7.500"/><path class="rays" d="M0-15v3.500M0 11.500V15M-15 0h3.500M11.500 0H15M-10.600-10.600l2.500 2.500M8.100 8.100l2.500 2.500M-10.600 10.600l2.500-2.500M8.100-8.100l2.500-2.500"/>@endif
        </g>
    @endif
</svg>
