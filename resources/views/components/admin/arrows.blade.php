@props(['action', 'name', 'first', 'last'])
<div class="arrows">
    @foreach ([[-1, 'arrow-up', 'earlier', $first], [1, 'arrow-down', 'later', $last]] as [$steps, $symbol, $direction, $atEnd])
        <form method="post" action="{{ $action }}" data-send>@csrf @method('PATCH')<input type="hidden" name="steps" value="{{ $steps }}"><button class="round" data-key="{{ $action }}/{{ $direction }}" aria-label="Move {{ $name }} {{ $direction }}" @disabled($atEnd)><x-icon :name="$symbol"/></button></form>
    @endforeach
</div>
