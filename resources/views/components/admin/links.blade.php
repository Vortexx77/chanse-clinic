@props(['waitingCount'])
@php
    $pages = ['today' => ['Today', 'sun'], 'requests.index' => ['Requests', 'calendar-check'], 'team.index' => ['Team', 'users-round'], 'services.index' => ['Services', 'stethoscope'], 'accounts.index' => ['Accounts', 'key-round']];
@endphp
<ul>
    @foreach ($pages as $page => [$label, $symbol])
        @continue($page === 'accounts.index' && auth()->user()->cannot('viewAny', App\Models\User::class))
        <li><a href="{{ route("admin.{$page}") }}" @if (request()->routeIs('admin.'.Str::before($page, '.index').'*')) aria-current="page" @endif><x-icon :name="$symbol"/><span>{{ $label }}</span>@if ($page === 'requests.index')<b class="count" data-waiting aria-label="{{ $waitingCount }} waiting for a call" @if (! $waitingCount) hidden @endif>{{ $waitingCount }}</b>@endif</a></li>
    @endforeach
</ul>
