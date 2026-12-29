<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TimeSlot;
use App\Enums\VisitStatus;
use App\Models\VisitRequest;
use App\Support\ClinicClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RequestController extends AdminController
{
    private const PER_PAGE = 15;

    /** The day and time on the screen of whoever is making the change. */
    private const AGREED_BEFORE = ['from_date' => ['present', 'nullable', 'string'], 'from_slot' => ['present', 'nullable', 'string']];

    public function index(Request $request): View
    {
        // A hand-edited address can hold a list where one word is expected.
        [$chosen, $find, $when] = array_map(
            fn (string $name) => is_string($request->query($name)) ? trim($request->query($name)) : '',
            ['status', 'find', 'when'],
        );
        $status = $chosen === 'all' ? null : VisitStatus::tryFrom($chosen) ?? VisitStatus::Requested;
        $find = mb_substr($find, 0, 120);

        $matching = VisitRequest::query();
        $this->search($matching, $find);
        $this->inPeriod($matching, $when);

        $totals = (clone $matching)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $matching->when($status, fn (Builder $query) => $query->where('status', $status));
        $list = $this->inOrder($matching, $status);
        $requests = $list->paginate(self::PER_PAGE);

        // Dealing with the last request on a page empties it, while others still wait on the one before.
        if ($requests->isEmpty() && $requests->currentPage() > 1) {
            $requests = $list->paginate(self::PER_PAGE, page: $requests->lastPage());
        }
        $requests->withQueryString();

        return view('admin.requests.index', compact('requests', 'totals', 'status', 'find', 'when'));
    }

    public function show(VisitRequest $visit): View
    {
        return view('admin.requests.show', ['visit' => $visit->load('handler'), 'days' => $this->agreeableDays($visit)]);
    }

    public function updateStatus(Request $request, VisitRequest $visit): JsonResponse|RedirectResponse
    {
        $request->validate([
            'status' => ['required', Rule::enum(VisitStatus::class)],
            'from' => ['required', Rule::enum(VisitStatus::class)],
            ...self::AGREED_BEFORE,
        ]);
        $status = $request->enum('status', VisitStatus::class);
        $from = $request->enum('from', VisitStatus::class);

        $visit = DB::transaction(function () use ($request, $visit, $status, $from) {
            $current = VisitRequest::lockForUpdate()->findOrFail($visit->id);

            // Two people can be looking at the same call list.
            if ($current->status !== $from) {
                $who = $current->handler?->name ?? 'someone else';
                throw ValidationException::withMessages(['status' => "{$current->name} was already changed to “{$current->status->label()}” by {$who}."]);
            }

            $this->refuseIfMoved($request, $current, 'status');

            // Undoing “Call again” puts back a visit that was already agreed, even if its day has passed.
            $dayIsAgreed = $request->boolean('undo') ? $current->visit_date !== null : ! $current->needsDay();
            if ($status === VisitStatus::Confirmed && $from === VisitStatus::Requested && ! $dayIsAgreed) {
                throw ValidationException::withMessages(['status' => 'Choose the agreed day before confirming.']);
            }

            $current->moveTo($status, $request->user());

            return $current;
        });

        Log::info('visit.status_changed', ['visit_request_id' => $visit->id, 'user_id' => $request->user()->id, 'status' => $status->value]);

        return $this->saved(
            route('admin.requests.index'),
            $status->announcement($visit->name),
            $this->undoWith('PATCH', route('admin.requests.status', $visit), [
                'status' => $from->value,
                'from' => $status->value,
                'from_date' => $visit->visit_date?->toDateString(),
                'from_slot' => $visit->time_slot?->value,
                'undo' => true,
            ]),
        );
    }

    public function updateSchedule(Request $request, VisitRequest $visit): JsonResponse|RedirectResponse
    {
        $request->validate(self::AGREED_BEFORE);

        $visit = DB::transaction(function () use ($request, $visit) {
            $current = VisitRequest::lockForUpdate()->findOrFail($visit->id);

            if (! $current->status->isOpen()) {
                throw ValidationException::withMessages(['visit_date' => "This visit is {$current->status->value}, so its day can’t change."]);
            }
            $this->refuseIfMoved($request, $current, 'visit_date');

            $days = array_map(fn (CarbonImmutable $day) => $day->toDateString(), $this->agreeableDays($current));
            $current->update($request->validate([
                'visit_date' => ['required', 'string', Rule::in($days)],
                'time_slot' => ['nullable', 'string', Rule::enum(TimeSlot::class)],
            ], ['visit_date.*' => 'Choose one of the days in the list.', 'time_slot.*' => 'Choose a time of day.']));

            return $current;
        });

        Log::info('visit.rescheduled', ['visit_request_id' => $visit->id, 'user_id' => $request->user()->id]);

        return $this->saved(route('admin.requests.show', $visit), 'Saved: '.$visit->timing(inline: true).'.');
    }

    public function destroy(Request $request, VisitRequest $visit): JsonResponse|RedirectResponse
    {
        $visit->delete();
        Log::notice('visit.deleted', ['visit_request_id' => $visit->id, 'user_id' => $request->user()->id]);

        return $this->saved(route('admin.requests.index'), "{$visit->name} is deleted.");
    }

    /** Staff agree a day with the patient by phone, so nobody may act on a day a colleague has since changed. */
    private function refuseIfMoved(Request $request, VisitRequest $current, string $field): void
    {
        if ($request->input('from_date') !== $current->visit_date?->toDateString() || $request->input('from_slot') !== $current->time_slot?->value) {
            throw ValidationException::withMessages([$field => "Someone else just changed {$current->name}’s visit to {$current->timing(inline: true)}."]);
        }
    }

    /** @return list<CarbonImmutable> */
    private function agreeableDays(VisitRequest $visit): array
    {
        $days = ClinicClock::workingDay()->daysUntil(ClinicClock::lastBookableDay())->toArray();
        $current = $visit->visit_date;

        if ($current && ! collect($days)->contains(fn ($day) => $day->toDateString() === $current->toDateString())) {
            $days[] = $current;
            usort($days, fn ($a, $b) => $a->toDateString() <=> $b->toDateString());
        }

        return $days;
    }

    private function search(Builder $query, string $find): void
    {
        if ($find === '') {
            return;
        }

        // Staff type 0759…, while numbers are stored as +256759….
        $digits = preg_replace('/^(256|0)/', '', preg_replace('/\D/', '', $find));

        $query->where(fn (Builder $query) => $query
            ->whereLike('name', '%'.addcslashes($find, '\\%_').'%')
            ->when(strlen($digits) > 2, fn (Builder $query) => $query->orWhereLike('phone', "%{$digits}%")));
    }

    private function inPeriod(Builder $query, string $when): void
    {
        $today = ClinicClock::workingDay();

        match ($when) {
            'today' => $query->whereDate('visit_date', $today->toDateString()),
            'week' => $query->whereDate('visit_date', '>=', $today->toDateString())->whereDate('visit_date', '<=', $today->addDays(6)->toDateString()),
            'past' => $query->whereDate('visit_date', '<', $today->toDateString()),
            default => null,
        };
    }

    private function inOrder(Builder $query, ?VisitStatus $status): Builder
    {
        return match ($status) {
            VisitStatus::Requested => $query->orderBy('created_at')->orderBy('id'),
            VisitStatus::Confirmed => $query->orderBy('visit_date')->orderBy('id'),
            VisitStatus::Completed, VisitStatus::Cancelled => $query->orderByDesc('visit_date')->orderByDesc('id'),
            null => $query->orderByRaw("case status when 'requested' then 0 when 'confirmed' then 1 else 2 end")->orderByDesc('created_at')->orderByDesc('id'),
        };
    }
}
