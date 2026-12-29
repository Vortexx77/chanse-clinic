<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VisitRequest;
use App\Support\ClinicClock;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TodayController extends Controller
{
    /** One call card and a list short enough to read; the rest are one click away. */
    private const QUEUE = 13;

    public function __invoke(Request $request): View
    {
        $week = array_map(fn (int $ahead) => ClinicClock::workingDay()->addDays($ahead), range(0, 6));
        $asked = $request->query('day');
        $chosen = collect($week)->first(fn ($day) => $day->toDateString() === $asked) ?? $week[0];

        $agreed = VisitRequest::agreed()
            ->whereDate('visit_date', '>=', $week[0]->toDateString())
            ->whereDate('visit_date', '<=', $week[6]->toDateString());

        return view('admin.today', [
            'clinicNow' => ClinicClock::now(),
            'week' => $week,
            'chosen' => $chosen,
            'queue' => VisitRequest::waiting()->limit(self::QUEUE)->get(),
            'waitingTotal' => VisitRequest::waiting()->count(),
            'totals' => (clone $agreed)->toBase()->selectRaw('date(visit_date) as day, count(*) as total')->groupByRaw('date(visit_date)')->pluck('total', 'day'),
            'visits' => $agreed->whereDate('visit_date', $chosen->toDateString())->orderBy('created_at')->get(),
        ]);
    }
}
