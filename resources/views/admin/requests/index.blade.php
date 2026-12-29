@php
    use App\Enums\VisitStatus;
    use App\Support\ClinicClock;

    $query = array_filter(['find' => $find, 'when' => $when]);
    $tabs = [...array_map(fn ($tab) => [$tab->value, $tab->label(), (int) $totals->get($tab->value, 0), $tab === $status], VisitStatus::cases()), ['all', 'All', (int) $totals->sum(), $status === null]];
@endphp
<x-admin.layout title="Visit requests">
    <div class="title"><h1>Visit <span class="grad">requests</span></h1></div>
    <form class="tools" method="get" action="{{ route('admin.requests.index') }}" data-filter>
        <div class="tabs" role="group" aria-label="Status" data-region="tabs">
            <input type="hidden" name="status" value="{{ $status?->value ?? 'all' }}">
            @foreach ($tabs as [$tab, $label, $total, $chosen])
                <a href="{{ route('admin.requests.index', ['status' => $tab, ...$query]) }}" data-swap data-key="tab-{{ $tab }}" @if ($chosen) aria-current="true" @endif>{{ $label }}<span>{{ $total }}</span></a>
            @endforeach
        </div>
        <label class="find"><x-icon name="search"/><input type="search" name="find" value="{{ $find }}" maxlength="120" placeholder="Name or phone" aria-label="Search by name or phone number"></label>
        <label class="pick"><span class="hide">Visit day</span><select name="when">
            @foreach (['' => 'Any day', 'today' => 'Today', 'week' => 'Next 7 days', 'past' => 'Past days'] as $period => $label)
                <option value="{{ $period }}" @selected($period === $when)>{{ $label }}</option>
            @endforeach
        </select></label>
        <noscript><button class="btn btn-quiet">Show</button></noscript>
    </form>
    <section class="panel list" aria-label="Requests" data-region="list" data-refresh>
        @if ($requests->isNotEmpty())
            <table>
                <thead><tr><th scope="col">Patient</th><th scope="col">Visit</th><th scope="col">Status</th><th scope="col">Asked</th><th scope="col"><span class="hide">Contact</span></th></tr></thead>
                <tbody>
                    @foreach ($requests as $visit)
                        <tr data-move="visit-{{ $visit->id }}">
                            <td><a class="row-link" href="{{ route('admin.requests.show', $visit) }}" data-drawer data-key="open-{{ $visit->id }}"><span class="disc"><x-picture :name="$visit->picture()"/></span><span class="who"><b>{{ $visit->name }}</b><span>{{ $visit->displayPhone() }}</span></span></a></td>
                            <td><b>{{ $visit->timing() }}</b><span>{{ $visit->service }}</span></td>
                            <td><x-admin.status :status="$visit->status"/></td>
                            <td class="asked">{{ ClinicClock::age($visit->created_at) }} ago</td>
                            <td><a class="round call" href="tel:{{ $visit->phone }}" data-key="call-{{ $visit->id }}" aria-label="Call {{ $visit->name }}"><x-icon name="phone"/></a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="list-foot"><span>{{ $requests->firstItem() }} to {{ $requests->lastItem() }} of {{ $requests->total() }} {{ Str::plural('request', $requests->total()) }}</span>
                @if ($requests->hasPages())
                    <nav class="actions" aria-label="Pages of requests">
                        @if ($requests->previousPageUrl())<a class="btn btn-quiet" href="{{ $requests->previousPageUrl() }}" data-swap data-key="previous">Previous</a>@endif
                        @if ($requests->nextPageUrl())<a class="btn btn-quiet" href="{{ $requests->nextPageUrl() }}" data-swap data-key="following">Next</a>@endif
                    </nav>
                @endif
            </div>
        @else
            <div class="empty">
                <x-picture :name="$find !== '' ? 'vision' : 'care'"/>
                @if ($find !== '')
                    <h2>No one by that name or number</h2><p>Check the spelling, or look in all requests.</p>
                @else
                    <h2>{{ $status === VisitStatus::Requested && $when === '' ? 'Everyone has been called' : 'Nothing here yet' }}</h2><p>New requests from the website appear under “Needs a call”.</p>
                @endif
                @if ($status || $query)<a class="btn btn-quiet" href="{{ route('admin.requests.index', ['status' => 'all']) }}" data-swap="clear" data-key="clear">See all requests</a>@endif
            </div>
        @endif
    </section>
</x-admin.layout>
