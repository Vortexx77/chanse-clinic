@props(['title', 'action', 'back', 'editing' => false, 'version' => null, 'saveLabel' => 'Save changes'])
<x-admin.drawer :$title>
    <header class="drawer-title"><h2 id="drawer-title">{{ $title }}</h2><x-admin.close :to="$back"/></header>
    <form class="drawer-form" method="post" action="{{ $action }}" enctype="multipart/form-data" data-send data-checked>
        @csrf
        @if ($editing) @method('PUT') @endif
        @if ($version)<input type="hidden" name="version" value="{{ old('version', $version) }}">@endif
        <div class="drawer-body">{{ $slot }}</div>
        <footer class="drawer-foot"><div class="actions"><button class="btn btn-main">{{ $saveLabel }}</button><a class="btn btn-quiet" href="{{ $back }}" data-close>Cancel</a></div></footer>
    </form>
    {{ $after ?? '' }}
</x-admin.drawer>
