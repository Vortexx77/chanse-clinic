<?php

namespace App\Models;

use App\Enums\TimeSlot;
use App\Enums\VisitStatus;
use App\Support\ClinicClock;
use App\Support\PhoneNumber;
use Database\Factories\VisitRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A patient waiting for a call: either to arrange a visit, or about a message they sent. */
#[Fillable(['submission_key', 'service', 'visit_date', 'time_slot', 'name', 'phone', 'email', 'notes'])]
#[Hidden(['notes'])]
class VisitRequest extends Model
{
    /** @use HasFactory<VisitRequestFactory> */
    use HasFactory, MassPrunable;

    public const MESSAGE = 'Website message';

    protected $attributes = ['status' => VisitStatus::Requested->value, 'visit_date' => null, 'time_slot' => null];

    protected function casts(): array
    {
        return [
            'time_slot' => TimeSlot::class,
            'status' => VisitStatus::class,
            'visit_date' => 'immutable_date',
            'notes' => 'encrypted',
            'handled_at' => 'immutable_datetime',
        ];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->where('status', VisitStatus::Requested)->orderBy('created_at')->orderBy('id');
    }

    #[Scope]
    protected function agreed(Builder $query): void
    {
        $query->whereIn('status', [VisitStatus::Confirmed, VisitStatus::Completed])->whereNotNull('visit_date');
    }

    public function moveTo(VisitStatus $status, User $handler): void
    {
        $waiting = $status === VisitStatus::Requested;

        $this->forceFill([
            'status' => $status,
            'handled_by' => $waiting ? null : $handler->id,
            'handled_at' => $waiting ? null : now(),
        ])->save();
    }

    /** True for messages, and for requests nobody called about in time. */
    public function needsDay(): bool
    {
        return $this->visit_date === null || $this->visit_date->toDateString() < ClinicClock::workingDay()->toDateString();
    }

    public function isMessage(): bool
    {
        return $this->service === self::MESSAGE;
    }

    /** "Tomorrow, morning", or what stands in for a day when the patient only sent a message. */
    public function timing(bool $inline = false): string
    {
        if ($this->visit_date === null) {
            return $inline ? 'no day chosen' : 'No day chosen';
        }

        return ClinicClock::dayName($this->visit_date, $inline).', '.($this->time_slot?->value ?? 'any time');
    }

    /** "Pediatrics, tomorrow, morning", or just what it is about when no day was asked for. */
    public function topic(): string
    {
        return $this->visit_date ? "{$this->service}, {$this->timing(inline: true)}" : $this->service;
    }

    public function picture(): string
    {
        return $this->isMessage() ? 'mail' : config('clinic.booking_options')[$this->service] ?? 'care';
    }

    public function displayPhone(): string
    {
        return PhoneNumber::display($this->phone);
    }

    public function whatsappUrl(): string
    {
        return 'https://wa.me/'.ltrim($this->phone, '+');
    }

    public function prunable(): Builder
    {
        $months = (int) config('clinic.visit_retention_months');
        $limit = now()->subMonths($months);

        return static::query()
            ->when($months < 1, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->whereIn('status', [VisitStatus::Completed, VisitStatus::Cancelled])
            ->where(fn (Builder $query) => $query
                ->where('visit_date', '<', $limit->toDateString())
                ->orWhere(fn (Builder $query) => $query->whereNull('visit_date')->where('created_at', '<', $limit)));
    }
}
