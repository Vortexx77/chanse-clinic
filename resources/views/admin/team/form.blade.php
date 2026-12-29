<x-admin.form :title="$member->exists ? 'Edit person' : 'Add person'" :action="$member->exists ? route('admin.team.update', $member) : route('admin.team.store')" :back="route('admin.team.index')" :editing="$member->exists" :version="$member->exists ? $member->version() : null" :saveLabel="$member->exists ? 'Save changes' : 'Add person'">
    <x-admin.photo-field :of="$member"/>
    <x-admin.field name="name" label="Full name"><input id="f-name" name="name" value="{{ old('name', $member->name) }}" maxlength="120" required data-empty="Please add a name."></x-admin.field>
    <x-admin.field name="job_title" label="Job title"><input id="f-job_title" name="job_title" value="{{ old('job_title', $member->job_title) }}" maxlength="80" required data-empty="Please add a job title."></x-admin.field>
    <x-admin.field name="staff_group" label="Group"><select id="f-staff_group" name="staff_group">
        @foreach (App\Enums\StaffGroup::cases() as $group)<option value="{{ $group->value }}" @selected(old('staff_group', $member->staff_group->value) === $group->value)>{{ $group->label() }}</option>@endforeach
    </select></x-admin.field>
    <x-admin.flag name="is_visible" :on="$errors->any() ? old('is_visible') : $member->is_visible">Show on the website</x-admin.flag>
    @if ($member->exists && auth()->user()->can('delete', $member))
        <button class="text-danger needs-script" type="submit" form="delete-record"><x-icon name="trash-2"/>Remove from team</button>
        <x-slot:after><form id="delete-record" method="post" action="{{ route('admin.team.destroy', $member) }}" data-send data-ask>@csrf @method('DELETE')</form></x-slot>
    @endif
</x-admin.form>
