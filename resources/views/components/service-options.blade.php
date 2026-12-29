@props(['selected' => null])
<option value="">Select a service</option>
@foreach (once(fn () => App\Support\BookingOptions::all()) as $service)
<option value="{{ $service }}" @selected($service === $selected)>{{ $service }}</option>
@endforeach
