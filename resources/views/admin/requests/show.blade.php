@php
    use App\Enums\TimeSlot;
    use App\Enums\VisitStatus;
    use App\Support\ClinicClock;

    $asked = $visit->created_at->timezone(config('clinic.timezone'));
    $steps = match ($visit->status) {
        VisitStatus::Requested => [
            ...($visit->needsDay() ? [] : [[VisitStatus::Confirmed, 'Confirm visit', 'btn-main', 'check']]),
            ...($visit->needsDay() && $visit->isMessage() ? [[VisitStatus::Completed, 'Mark completed', 'btn-main', 'check']] : []),
            [VisitStatus::Cancelled, $visit->isMessage() ? 'Dismiss' : 'Cancel visit', 'btn-quiet', 'x'],
        ],
        VisitStatus::Confirmed => [[VisitStatus::Completed, 'Mark completed', 'btn-main', 'check'], [VisitStatus::Cancelled, 'Cancel visit', 'btn-quiet', 'x'], [VisitStatus::Requested, 'Call again', 'btn-quiet', 'undo-2']],
        VisitStatus::Completed => $visit->visit_date ? [[VisitStatus::Confirmed, 'Back to confirmed', 'btn-quiet', 'undo-2']] : [[VisitStatus::Requested, 'Back to call list', 'btn-quiet', 'undo-2']],
        VisitStatus::Cancelled => [[VisitStatus::Requested, 'Back to call list', 'btn-quiet', 'undo-2']],
    };
@endphp
<x-admin.drawer :title="$visit->name">
    <header class="drawer-top"><x-admin.close :to="route('admin.requests.index')"/><div class="doorway"><x-picture :name="$visit->picture()"/></div><x-admin.status :status="$visit->status"/><h2 id="drawer-title">{{ $visit->name }}</h2><a class="tel" href="tel:{{ $visit->phone }}">{{ $visit->displayPhone() }}</a><div class="actions"><x-admin.call-links :$visit/></div></header>
    <div class="drawer-body">
        @if ($visit->notes)<h3>What the patient wrote</h3><blockquote>{!! nl2br(e($visit->notes)) !!}</blockquote>@endif
        @if ($visit->status->isOpen())
            <h3>Agreed visit</h3>
            <form method="post" action="{{ route('admin.requests.schedule', $visit) }}" data-send data-autosave>
                @csrf @method('PATCH')
                <input type="hidden" name="from_date" value="{{ $visit->visit_date?->toDateString() }}"><input type="hidden" name="from_slot" value="{{ $visit->time_slot?->value }}">
                @if ($visit->status === VisitStatus::Requested && $visit->needsDay() && ! $visit->isMessage())<p class="hint-day">The day they asked for has passed. Agree a new one, then confirm.</p>@endif
                <div class="two">
                    <label class="field" for="v-day">Day<select id="v-day" name="visit_date" required>
                        @unless ($visit->visit_date)<option value="">Choose a day</option>@endunless
                        @foreach ($days as $day)<option value="{{ $day->toDateString() }}" @selected($day->toDateString() === $visit->visit_date?->toDateString())>{{ ClinicClock::dayName($day) }}</option>@endforeach
                    </select></label>
                    <label class="field" for="v-slot">Time<select id="v-slot" name="time_slot">
                        <option value="">Any time</option>
                        @foreach (TimeSlot::cases() as $slot)<option value="{{ $slot->value }}" @selected($slot === $visit->time_slot)>{{ $slot->label() }}</option>@endforeach
                    </select></label>
                </div>
                <p class="saved" role="status"></p>
                <noscript><button class="btn btn-quiet">Save the agreed visit</button></noscript>
            </form>
        @endif
        <dl>
            @unless ($visit->status->isOpen())<div><dt>Visit</dt><dd>{{ $visit->timing() }}</dd></div>@endunless
            <div><dt>Service</dt><dd>{{ $visit->service }}</dd></div>
            @if ($visit->email)<div><dt>Email</dt><dd><a href="mailto:{{ $visit->email }}">{{ $visit->email }}</a></dd></div>@endif
            <div><dt>Asked</dt><dd>{{ ClinicClock::dayName($asked) }}, {{ $asked->format('g:i A') }}</dd></div>
            @if ($visit->handled_at)<div><dt>Handled by</dt><dd>{{ $visit->handler?->name ?? 'A former colleague' }}, {{ ClinicClock::age($visit->handled_at) }} ago</dd></div>@endif
        </dl>
        @can('delete', $visit)<x-admin.delete id="delete-visit" :action="route('admin.requests.destroy', $visit)">Delete this request</x-admin.delete>@endcan
    </div>
    <footer class="drawer-foot"><div class="actions">
        @foreach ($steps as [$to, $label, $look, $symbol])
            <x-admin.move-visit :$visit :$to class="btn {{ $look }}"><x-icon :name="$symbol"/>{{ $label }}</x-admin.move-visit>
        @endforeach
    </div></footer>
</x-admin.drawer>
