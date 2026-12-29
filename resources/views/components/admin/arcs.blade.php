<svg class="arcs" viewBox="0 0 400 300" aria-hidden="true">
    @foreach ([190, 158, 126, 94, 62] as $ring => $radius)
        <path d="M{{ 200 - $radius }} 300V{{ $radius + 8 + $ring * 30 }}a{{ $radius }} {{ $radius }} 0 0 1 {{ 2 * $radius }} 0V300" stroke="{{ $ring % 2 ? '#8cc4ff' : '#6be3a2' }}"/>
    @endforeach
</svg>
