<?php

namespace App\Http\Requests;

use App\Enums\TimeSlot;
use App\Support\BookingOptions;
use App\Support\ClinicClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreVisitRequest extends PatientFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->sharedRules(),
            'name' => ['required', 'string', 'max:120', 'regex:/\p{L}/u'],
            'service' => ['required', 'string', Rule::in(BookingOptions::all())],
            'visit_date' => [
                'required', 'string', 'date_format:Y-m-d',
                'after_or_equal:'.ClinicClock::today()->toDateString(),
                'before_or_equal:'.ClinicClock::lastBookableDay()->toDateString(),
            ],
            'time_slot' => ['nullable', 'string', Rule::enum(TimeSlot::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['visit_date', 'time_slot']) || $this->input('time_slot') === null) {
                return;
            }

            $day = CarbonImmutable::parse($this->input('visit_date'), config('clinic.timezone'));

            if (TimeSlot::from($this->input('time_slot'))->hasEndedOn($day, ClinicClock::now())) {
                $validator->errors()->add('time_slot', 'That time has already passed today. Please choose a later one.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...$this->sharedMessages(),
            'name.max' => 'Please shorten the name to 120 characters.',
            'name.*' => 'Please tell us your name.',
            'service.*' => 'Please choose a service.',
            'visit_date.required' => 'Please choose a day.',
            'visit_date.before_or_equal' => 'Please choose a day before '.ClinicClock::lastBookableDay()->addDay()->format('j F').'.',
            'visit_date.*' => 'Please choose today or a later day.',
            'time_slot.*' => 'Please choose a time of day.',
            'notes.*' => 'Please shorten your note to 500 characters.',
        ];
    }

    /** @return array<string, mixed> */
    public function visit(): array
    {
        return Arr::except($this->validated(), 'company_website');
    }
}
