<?php

namespace App\Http\Controllers\Admin;

use App\Models\Department;
use App\Support\SitePhotos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ServiceController extends AdminController
{
    public const MAX_OFFERS = 8;

    public function index(): View
    {
        return view('admin.services.index', ['departments' => Department::arranged()->get()]);
    }

    public function create(): View
    {
        return view('admin.services.form', ['department' => new Department(['offers' => ['']])]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $department = new Department($this->validated($request));
        $department->slug = $this->freeSlug($department->name);
        $department->photo = $request->hasFile('photo') ? SitePhotos::store($request->file('photo')) : null;
        $department->placeLast();
        $department->save();

        return $this->saved(route('admin.services.index'), "{$department->name} is saved.");
    }

    public function edit(Department $department): View
    {
        return view('admin.services.form', ['department' => $department]);
    }

    /** The slug stays as it was, so links to the service keep working. */
    public function update(Request $request, Department $department): JsonResponse|RedirectResponse
    {
        return $this->editRecord($request, $department, function () use ($request, $department) {
            $before = $department->only(['name', 'summary', 'offers', 'is_visible']);
            $oldPhoto = $department->photo;
            $department->fill($this->validated($request));

            if ($request->hasFile('photo')) {
                $department->photo = SitePhotos::store($request->file('photo'));
            }
            $department->save();

            $newPhoto = $department->photo !== $oldPhoto;
            if ($newPhoto) {
                DB::afterCommit(fn () => SitePhotos::discard($oldPhoto));
            }

            return $this->saved(
                route('admin.services.index'),
                "{$department->name} is saved.",
                $newPhoto ? null : $this->undoWith('PUT', route('admin.services.update', $department), [...$before, 'version' => $department->version()]),
            );
        });
    }

    public function updateVisibility(Request $request, Department $department): JsonResponse|RedirectResponse
    {
        $department->update(['is_visible' => $request->boolean('on')]);

        return $this->saved(
            route('admin.services.index'),
            $department->name.($department->is_visible ? ' is on the website.' : ' is hidden from the website.'),
            $this->undoWith('PATCH', route('admin.services.visibility', $department), ['on' => ! $department->is_visible]),
        );
    }

    public function updatePosition(Request $request, Department $department): JsonResponse|RedirectResponse
    {
        $department->shift((int) $request->validate(['steps' => ['required', 'integer', 'in:-1,1']])['steps']);

        return $this->saved(route('admin.services.index', ['arrange' => 1]));
    }

    public function destroy(Request $request, Department $department): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $department);
        $department->delete();
        SitePhotos::discard($department->photo);
        Log::notice('department.deleted', ['department_id' => $department->id, 'user_id' => $request->user()->id]);

        return $this->saved(route('admin.services.index'), "{$department->name} is deleted.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        if (is_array($request->input('offers'))) {
            $request->merge(['offers' => array_values(array_filter($request->input('offers'), filled(...)))]);
        }

        $details = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'summary' => ['required', 'string', 'max:160'],
            'offers' => ['required', 'array', 'max:'.self::MAX_OFFERS],
            'offers.*' => ['string', 'max:80'],
            'photo' => SitePhotos::RULES,
        ], [
            'name.required' => 'Please add a name.',
            'summary.required' => 'Please add a short description.',
            'offers.max' => 'Please keep it to '.self::MAX_OFFERS.' lines.',
            'offers.required' => 'Please add at least one line.',
            'offers.*.max' => 'Please keep each line to 80 characters.',
            ...SitePhotos::MESSAGES,
        ]);

        return [...Arr::except($details, 'photo'), 'is_visible' => $request->boolean('is_visible')];
    }

    private function freeSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 50, '') ?: 'service';
        $slug = $base;

        for ($number = 2; Department::withTrashed()->where('slug', $slug)->exists(); $number++) {
            $slug = "{$base}-{$number}";
        }

        return $slug;
    }
}
