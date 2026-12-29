@props(['items'])
<ul class="ticks">@foreach ($items as $item)<li><x-icon name="check"/>{{ $item }}</li>@endforeach</ul>
