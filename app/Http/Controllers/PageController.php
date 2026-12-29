<?php

namespace App\Http\Controllers;

use App\Enums\StaffGroup;
use App\Models\Department;
use App\Models\StaffMember;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PageController extends Controller
{
    private const FEATURED = 3;

    public function home(): View
    {
        $departments = Department::published()->limit(self::FEATURED + 4)->get();

        return view('pages.home', [
            'featured' => $departments->take(self::FEATURED),
            'more' => $departments->skip(self::FEATURED),
        ]);
    }

    public function services(): View
    {
        $departments = Department::published()->get();

        return view('pages.services', [
            'featured' => $departments->take(self::FEATURED),
            'more' => $departments->skip(self::FEATURED),
        ]);
    }

    public function doctors(): View
    {
        $groups = array_column(StaffGroup::cases(), 'value');
        $staff = StaffMember::published()->get()
            ->sortBy(fn (StaffMember $member) => array_search($member->staff_group->value, $groups, true))->values();
        $specialists = $staff->where('staff_group', StaffGroup::Doctors)->take(self::FEATURED);

        return view('pages.doctors', ['specialists' => $specialists, 'colleagues' => $staff->diff($specialists)]);
    }

    public function robots(): Response
    {
        $rules = app()->isProduction()
            ? "User-agent: *\nDisallow: /admin\n\nSitemap: ".route('sitemap')."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($rules)->header('Content-Type', 'text/plain');
    }

    public function sitemap(): Response
    {
        $pages = array_map(route(...), ['home', 'about', 'services', 'doctors', 'contact', 'visits.create', 'privacy']);

        return response()->view('sitemap', ['pages' => $pages])->header('Content-Type', 'application/xml');
    }
}
