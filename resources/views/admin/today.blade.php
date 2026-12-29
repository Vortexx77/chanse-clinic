@php
    use App\Enums\TimeSlot;
    use App\Enums\VisitStatus;
    use App\Support\ClinicClock;

    $next = $queue->first();
    $rest = $queue->skip(1);
    $isToday = $chosen->isSameDay($week[0]);
    $slots = [...array_map(fn ($slot) => [$slot, $slot->label(), $slot->hours()], TimeSlot::cases()), [null, 'Any time', '']];
@endphp
<x-admin.layout title="Today">
    <h1>Good <span class="grad">{{ match (true) { $clinicNow->hour < 5 => 'night', $clinicNow->hour < 12 => 'morning', $clinicNow->hour < 17 => 'afternoon', default => 'evening' } }}</span></h1>
    <div class="today" data-region="today" data-refresh>
        <section class="calls" aria-label="Patients waiting for a call">
            @if ($next)
                <article class="next" data-move="visit-{{ $next->id }}">
                    <div class="doorway"><x-picture :name="$next->picture()"/></div>
                    <p class="waited">Waiting {{ ClinicClock::age($next->created_at) }}</p>
                    <h2>{{ $next->name }}</h2>
                    <p class="for">{{ $next->topic() }}</p>
                    @if ($next->notes)<blockquote>{{ $next->notes }}</blockquote>@endif
                    <a class="tel" href="tel:{{ $next->phone }}" data-key="number-{{ $next->id }}">{{ $next->displayPhone() }}</a>
                    <div class="actions">
                        <x-admin.call-links :visit="$next"/>
                        @if (! $next->needsDay())
                            <x-admin.move-visit :visit="$next" :to="VisitStatus::Confirmed" class="btn btn-quiet" data-key="next-step"><x-icon name="check"/>Confirm visit</x-admin.move-visit>
                        @elseif (! $next->isMessage())
                            <a class="btn btn-quiet" href="{{ route('admin.requests.show', $next) }}" data-drawer data-key="next-step"><x-icon name="calendar-check"/>Choose a new day</a>
                        @else
                            <x-admin.move-visit :visit="$next" :to="VisitStatus::Completed" class="btn btn-quiet" data-key="next-step"><x-icon name="check"/>Mark completed</x-admin.move-visit>
                        @endif
                    </div>
                    <a class="round more" href="{{ route('admin.requests.show', $next) }}" data-drawer data-key="open-{{ $next->id }}" aria-label="Details for {{ $next->name }}"><x-icon name="ellipsis"/></a>
                </article>
                @if ($rest->isNotEmpty())
                    <h2 class="after">Then call <span>{{ $waitingTotal - 1 }} more {{ $waitingTotal === 2 ? 'patient' : 'patients' }}</span></h2>
                    <ul class="queue">
                        @foreach ($rest as $visit)
                            <li data-move="visit-{{ $visit->id }}">
                                <a class="row-link" href="{{ route('admin.requests.show', $visit) }}" data-drawer data-key="open-{{ $visit->id }}"><span class="disc"><x-picture :name="$visit->picture()"/></span><span class="who"><b>{{ $visit->name }}</b><span>{{ $visit->topic() }}</span></span><span class="ago">{{ ClinicClock::age($visit->created_at) }}</span></a>
                                <a class="round call" href="tel:{{ $visit->phone }}" data-key="call-{{ $visit->id }}" aria-label="Call {{ $visit->name }}"><x-icon name="phone"/></a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($waitingTotal > $queue->count())
                        <a class="btn btn-quiet all" data-key="whole-list" href="{{ route('admin.requests.index') }}">See the whole call list</a>
                    @endif
                @endif
            @else
                <div class="panel empty"><x-picture name="care"/><h2>Everyone has been called</h2><p>New requests from the website appear here.</p><a class="btn btn-quiet" href="{{ route('admin.requests.index', ['status' => 'all']) }}" data-key="whole-list">See all requests</a></div>
            @endif
        </section>
        <section class="panel day" aria-label="Visits">
            <div class="arch-box"><x-admin.day-arch :$visits :clinicNow="$isToday ? $clinicNow : null"/><p><b>{{ $visits->count() }}</b>{{ Str::plural('visit', $visits->count()) }} {{ $isToday ? 'today' : ClinicClock::dayName($chosen, inline: true) }}</p></div>
            <div class="week" role="group" aria-label="Next 7 days">
                @foreach ($week as $day)
                    @php($total = (int) $totals->get($day->toDateString(), 0))
                    <a href="{{ route('admin.today', $loop->first ? [] : ['day' => $day->toDateString()]) }}" data-swap data-key="day-{{ $day->toDateString() }}" @if ($day->isSameDay($chosen)) aria-current="date" @endif aria-label="{{ ClinicClock::dayName($day) }}, {{ $total }} {{ Str::plural('visit', $total) }}"><span>{{ $day->format('D') }}</span><b>{{ $day->day }}</b><i @class(['none' => ! $total])></i></a>
                @endforeach
            </div>
            @if ($visits->isNotEmpty())
                <div class="slots">
                    @foreach ($slots as [$slot, $label, $hours])
                        @php($here = $visits->filter(fn ($visit) => $visit->time_slot === $slot))
                        @continue($here->isEmpty())
                        <section><h3>{{ $label }}<span>{{ $hours }}</span></h3><ul>
                            @foreach ($here as $visit)
                                <li data-move="visit-{{ $visit->id }}">
                                    <a class="row-link" href="{{ route('admin.requests.show', $visit) }}" data-drawer data-key="open-{{ $visit->id }}"><span class="who"><b>{{ $visit->name }}</b><span>{{ $visit->service }}</span></span>@if ($visit->status === VisitStatus::Completed)<span class="came"><x-icon name="check"/>Completed</span>@endif</a>
                                    @if ($visit->status === VisitStatus::Confirmed && $isToday)
                                        <x-admin.move-visit :$visit :to="VisitStatus::Completed" class="round" data-key="done-{{ $visit->id }}" aria-label="Mark {{ $visit->name }} completed"><x-icon name="check"/></x-admin.move-visit>
                                    @endif
                                </li>
                            @endforeach
                        </ul></section>
                    @endforeach
                </div>
            @else
                <p class="quiet">No confirmed visits for this day yet.</p>
            @endif
        </section>
    </div>
</x-admin.layout>
