<x-admin.layout title="Accounts">
    <div class="title"><h1>Staff <span class="grad">accounts</span></h1><div class="actions"><a class="btn btn-main" href="{{ route('admin.accounts.create') }}" data-drawer data-key="new"><x-icon name="plus"/>Add account</a></div></div>
    <div class="panel people" data-region="people"><ul>
        @foreach ($accounts as $account)
            @php($isMe = $account->is(auth()->user()))
            <li @class(['hidden-one' => ! $account->is_active]) data-move="account-{{ $account->id }}">
                <a class="row-link" href="{{ route('admin.accounts.edit', $account) }}" data-drawer data-key="edit-{{ $account->id }}"><span class="face">{{ mb_substr(Str::initials($account->name, true), 0, 2) }}</span><span class="who"><b>{{ $account->name }} @if ($isMe)<small>You</small>@endif</b><span>{{ $account->email }}</span></span></a>
                <span class="role {{ $account->role->value }}">{{ $account->role->label() }}</span>
                <x-admin.toggle :action="route('admin.accounts.access', $account)" :on="$account->is_active" name="Let {{ $account->name }} sign in" :words="['Can sign in', 'Locked']" :locked="$isMe"/>
            </li>
        @endforeach
    </ul></div>
    <div class="roles">
        <div><x-picture name="stethoscope"/><div><h2>Front desk</h2><p>Calls patients, confirms visits, and keeps the team and services up to date.</p></div></div>
        <div><x-picture name="shield"/><div><h2>Administrator</h2><p>Everything the front desk can do, plus accounts and deleting records for good.</p></div></div>
        <div><x-picture name="mail"/><div><h2>Newsletter</h2><p>{{ $subscribers === 1 ? '1 person has' : "{$subscribers} people have" }} signed up on the website.</p>@if ($subscribers)<a class="btn btn-quiet" href="{{ route('admin.newsletter') }}"><x-icon name="download"/>Download the list</a>@endif</div></div>
    </div>
</x-admin.layout>
