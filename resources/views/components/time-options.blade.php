@props(['selected' => null])
<option value="">Any time</option>
@foreach (App\Enums\TimeSlot::cases() as $slot)
<option value="{{ $slot->value }}" @selected($slot->value === $selected)>{{ $slot->label() }}</option>
@endforeach
