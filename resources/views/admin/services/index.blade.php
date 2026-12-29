@php($arranging = request()->boolean('arrange'))
<x-admin.layout title="Services">
    <div class="title"><h1>Clinic <span class="grad">services</span></h1><div class="actions" data-region="title-actions"><x-admin.arrange :$arranging/><a class="btn btn-main" href="{{ route('admin.services.create') }}" data-drawer data-key="new"><x-icon name="plus"/>Add service</a></div></div>
    <p class="lead-note">The first three on the website are shown as featured services.</p>
    <div class="offers" data-region="offers">
        @forelse ($departments as $department)
            <article @class(['panel', 'hidden-one' => ! $department->is_visible]) data-move="service-{{ $department->id }}">
                <a class="photo" href="{{ route('admin.services.edit', $department) }}" data-drawer data-key="edit-{{ $department->id }}" aria-label="Edit {{ $department->name }}"><x-portrait :member="$department" alt="" loading="lazy"/><span class="round"><x-icon name="pencil"/></span></a>
                <div><x-picture :name="$department->picture"/><h2>{{ $department->name }}</h2><p>{{ $department->summary }}</p>
                    @if ($arranging)
                        <x-admin.arrows :action="route('admin.services.position', $department)" :name="$department->name" :first="$loop->first" :last="$loop->last"/>
                    @else
                        <x-admin.toggle :action="route('admin.services.visibility', $department)" :on="$department->is_visible" name="Show {{ $department->name }} on the website" :words="['On website', 'Hidden']"/>
                    @endif
                </div>
            </article>
        @empty
            <div class="panel empty"><x-picture name="stethoscope"/><h2>No services yet</h2><p>Add the first one and it appears on the website.</p></div>
        @endforelse
    </div>
</x-admin.layout>
