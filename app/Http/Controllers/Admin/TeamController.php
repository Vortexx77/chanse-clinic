<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffGroup;
use App\Models\StaffMember;
use App\Support\SitePhotos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeamController extends AdminController
{
    public function index(): View
    {
        return view('admin.team.index', ['members' => StaffMember::arranged()->get()->groupBy(fn (StaffMember $member) => $member->staff_group->value)]);
    }

    public function create(): View
    {
        return view('admin.team.form', ['member' => new StaffMember(['staff_group' => StaffGroup::Doctors])]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $member = new StaffMember($this->validated($request));
        $member->photo = $request->hasFile('photo') ? SitePhotos::store($request->file('photo')) : null;
        $member->placeLast();
        $member->save();

        return $this->saved(route('admin.team.index'), "{$member->name} is saved.");
    }

    public function edit(StaffMember $member): View
    {
        return view('admin.team.form', ['member' => $member]);
    }

    public function update(Request $request, StaffMember $member): JsonResponse|RedirectResponse
    {
        return $this->editRecord($request, $member, function () use ($request, $member) {
            $before = Arr::only($member->getRawOriginal(), ['name', 'job_title', 'staff_group', 'is_visible']);
            $oldPhoto = $member->photo;
            $member->fill($this->validated($request));

            $newGroup = $member->isDirty('staff_group');
            if ($newGroup) {
                $member->placeLast();
            }
            if ($request->hasFile('photo')) {
                $member->photo = SitePhotos::store($request->file('photo'));
            }
            $member->save();

            $newPhoto = $member->photo !== $oldPhoto;
            if ($newPhoto) {
                DB::afterCommit(fn () => SitePhotos::discard($oldPhoto));
            }

            return $this->saved(
                route('admin.team.index'),
                "{$member->name} is saved.",
                // Undo can't bring back a deleted photo or a place in the old group.
                $newPhoto || $newGroup ? null : $this->undoWith('PUT', route('admin.team.update', $member), [...$before, 'version' => $member->version()]),
            );
        });
    }

    public function updateVisibility(Request $request, StaffMember $member): JsonResponse|RedirectResponse
    {
        $member->update(['is_visible' => $request->boolean('on')]);

        return $this->saved(
            route('admin.team.index'),
            $member->name.($member->is_visible ? ' is on the website.' : ' is hidden from the website.'),
            $this->undoWith('PATCH', route('admin.team.visibility', $member), ['on' => ! $member->is_visible]),
        );
    }

    public function updatePosition(Request $request, StaffMember $member): JsonResponse|RedirectResponse
    {
        $member->shift((int) $request->validate(['steps' => ['required', 'integer', 'in:-1,1']])['steps']);

        return $this->saved(route('admin.team.index', ['arrange' => 1]));
    }

    public function destroy(Request $request, StaffMember $member): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $member);
        $member->delete();
        SitePhotos::discard($member->photo);
        Log::notice('staff_member.deleted', ['staff_member_id' => $member->id, 'user_id' => $request->user()->id]);

        return $this->saved(route('admin.team.index'), "{$member->name} is deleted.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $details = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'job_title' => ['required', 'string', 'max:80'],
            'staff_group' => ['required', Rule::enum(StaffGroup::class)],
            'photo' => SitePhotos::RULES,
        ], [
            'name.required' => 'Please add a name.',
            'job_title.required' => 'Please add a job title.',
            ...SitePhotos::MESSAGES,
        ]);

        return [...Arr::except($details, 'photo'), 'is_visible' => $request->boolean('is_visible')];
    }
}
