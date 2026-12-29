@php($arranging = request()->boolean('arrange'))
<x-admin.layout title="Team">
    <div class="title"><h1>The <span class="grad">team</span></h1><div class="actions" data-region="title-actions"><x-admin.arrange :$arranging/><a class="btn btn-main" href="{{ route('admin.team.create') }}" data-drawer data-key="new"><x-icon name="plus"/>Add person</a></div></div>
    <div class="groups" data-region="groups">
        @foreach (App\Enums\StaffGroup::cases() as $group)
            @php($here = $members->get($group->value, collect()))
            <section><h2>{{ $group->label() }}<span>{{ $here->count() }}</span></h2>
                @if ($here->isNotEmpty())
                    <div class="faces">
                        @foreach ($here as $member)
                            <article @class(['hidden-one' => ! $member->is_visible]) data-move="member-{{ $member->id }}">
                                <a class="photo" href="{{ route('admin.team.edit', $member) }}" data-drawer data-key="edit-{{ $member->id }}" aria-label="Edit {{ $member->name }}"><x-portrait :$member alt="" loading="lazy"/><span class="round"><x-icon name="pencil"/></span></a>
                                <h3>{{ $member->name }}</h3><p>{{ $member->job_title }}</p>
                                @if ($arranging)
                                    <x-admin.arrows :action="route('admin.team.position', $member)" :name="$member->name" :first="$loop->first" :last="$loop->last"/>
                                @else
                                    <x-admin.toggle :action="route('admin.team.visibility', $member)" :on="$member->is_visible" name="Show {{ $member->name }} on the website" :words="['On website', 'Hidden']"/>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @else
                    <p class="quiet">No one here yet.</p>
                @endif
            </section>
        @endforeach
    </div>
</x-admin.layout>
