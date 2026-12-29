@props(['arranging'])
<a class="btn btn-quiet" href="{{ url()->current() }}{{ $arranging ? '' : '?arrange=1' }}" data-swap data-key="arrange"><x-icon :name="$arranging ? 'check' : 'move'"/>{{ $arranging ? 'Done' : 'Arrange' }}</a>
