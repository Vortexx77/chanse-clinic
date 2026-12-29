@props(['action', 'id'])
<form id="{{ $id }}" method="post" action="{{ $action }}" data-send data-ask>@csrf @method('DELETE')</form>
<button class="text-danger needs-script" type="submit" form="{{ $id }}"><x-icon name="trash-2"/>{{ $slot }}</button>
