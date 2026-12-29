@props(['name', 'on', 'locked' => false])
<label class="switch wide"><em>{{ $slot }}</em><input type="checkbox" role="switch" name="{{ $name }}" value="1" @checked($on) @disabled($locked)><span></span></label>
