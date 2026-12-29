@php($offers = old('offers', $department->offers))
<x-admin.form :title="$department->exists ? 'Edit service' : 'Add service'" :action="$department->exists ? route('admin.services.update', $department) : route('admin.services.store')" :back="route('admin.services.index')" :editing="$department->exists" :version="$department->exists ? $department->version() : null" :saveLabel="$department->exists ? 'Save changes' : 'Add service'">
    <x-admin.photo-field :of="$department"/>
    <x-admin.field name="name" label="Name"><input id="f-name" name="name" value="{{ old('name', $department->name) }}" maxlength="60" required data-empty="Please add a name."></x-admin.field>
    <x-admin.field name="summary" label="Short description"><textarea id="f-summary" name="summary" rows="3" maxlength="160" required data-empty="Please add a short description.">{{ old('summary', $department->summary) }}</textarea></x-admin.field>
    <fieldset class="field"><legend>What it offers</legend>
        <ul class="offer-rows" data-most="{{ App\Http\Controllers\Admin\ServiceController::MAX_OFFERS }}">
            @foreach ($offers ?: [''] as $offer)
                <li><input name="offers[]" value="{{ $offer }}" maxlength="80" aria-label="What this service offers"><button class="round needs-script" type="button" data-drop-offer aria-label="Remove {{ $offer ?: 'this line' }}"><x-icon name="x"/></button></li>
            @endforeach
            <noscript><li><input name="offers[]" maxlength="80" aria-label="One more thing it offers"></li></noscript>
        </ul>
        @error('offers')<span class="bad">{{ $message }}</span>@enderror
        @error('offers.*')<span class="bad">{{ $message }}</span>@enderror
        <button class="btn btn-quiet needs-script" type="button" data-add-offer @disabled(count($offers ?: ['']) >= App\Http\Controllers\Admin\ServiceController::MAX_OFFERS)><x-icon name="plus"/>Add line</button>
    </fieldset>
    <x-admin.flag name="is_visible" :on="$errors->any() ? old('is_visible') : $department->is_visible">Show on the website</x-admin.flag>
    @if ($department->exists && auth()->user()->can('delete', $department))
        <button class="text-danger needs-script" type="submit" form="delete-record"><x-icon name="trash-2"/>Delete service</button>
        <x-slot:after><form id="delete-record" method="post" action="{{ route('admin.services.destroy', $department) }}" data-send data-ask>@csrf @method('DELETE')</form></x-slot>
    @endif
</x-admin.form>
