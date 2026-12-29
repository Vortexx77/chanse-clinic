@props(['photo', 'stats' => null])
<header class="top dark"><div class="wrap"><div>{{ $slot }}@if ($stats)<div class="stats">{{ $stats }}</div>@endif</div><div class="arch">{{ $photo }}</div></div></header>
