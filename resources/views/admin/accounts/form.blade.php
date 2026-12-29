@php($isMe = $account->is(auth()->user()))
<x-admin.form :title="$account->exists ? 'Edit account' : 'Add account'" :action="$account->exists ? route('admin.accounts.update', $account) : route('admin.accounts.store')" :back="route('admin.accounts.index')" :editing="$account->exists" :saveLabel="$account->exists ? 'Save changes' : 'Add account'">
    <x-admin.field name="name" label="Name"><input id="f-name" name="name" value="{{ old('name', $account->name) }}" maxlength="80" autocomplete="off" required data-empty="Please add a name."></x-admin.field>
    <x-admin.field name="email" label="Email"><input id="f-email" name="email" type="email" value="{{ old('email', $account->email) }}" maxlength="255" autocomplete="off" required data-empty="Please add an email." data-problem="Please check this email address."></x-admin.field>
    <x-admin.field name="role" label="Role" :help="$isMe ? 'You can’t change your own role.' : null"><select id="f-role" name="role" @disabled($isMe)>
        @foreach (App\Enums\UserRole::cases() as $role)<option value="{{ $role->value }}" @selected(old('role', $account->role->value) === $role->value)>{{ $role->label() }}</option>@endforeach
    </select></x-admin.field>
    <x-admin.field name="password" :label="$account->exists ? 'New password' : 'Password'" :help="$account->exists ? 'Leave empty to keep the current one.' : 'At least 12 characters.'"><input id="f-password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" @required(! $account->exists) data-empty="Please set a password." data-problem="Please use at least 12 characters."></x-admin.field>
    <x-admin.flag name="is_active" :on="$errors->any() && ! $isMe ? old('is_active') : $account->is_active" :locked="$isMe">Can sign in</x-admin.flag>
    @if ($account->exists && ! $isMe)
        <button class="text-danger needs-script" type="submit" form="delete-record"><x-icon name="trash-2"/>Delete account</button>
        <x-slot:after><form id="delete-record" method="post" action="{{ route('admin.accounts.destroy', $account) }}" data-send data-ask>@csrf @method('DELETE')</form></x-slot>
    @endif
</x-admin.form>
