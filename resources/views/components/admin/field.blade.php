@props(['name', 'label', 'help' => null])
<label class="field" for="f-{{ $name }}">{{ $label }}{{ $slot }}@if ($help)<small>{{ $help }}</small>@endif @error($name)<span class="bad" id="f-{{ $name }}-problem">{{ $message }}</span>@enderror</label>
