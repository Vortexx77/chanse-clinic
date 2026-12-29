@props(['id', 'name', 'label', 'optional' => false, 'full' => false])
<label @class(['field', 'full' => $full]) for="{{ $id }}">{{ $label }} @if ($optional)<small>(optional)</small>@endif
{{ $slot }}@error($name)<span class="bad" id="{{ $id }}-problem">{{ $message }}</span>@enderror</label>
