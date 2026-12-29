<?php

namespace App\Http\Requests;

use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

/** What every form a patient fills in has in common. */
abstract class PatientFormRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Bytes that are not text can be neither stored nor encrypted. A patient's request matters more than one odd character.
        $answers = array_map(fn (mixed $answer) => is_string($answer) ? mb_scrub($answer) : $answer, $this->input());
        $phone = $answers['phone'] ?? null;

        $this->merge([...$answers, 'phone' => is_string($phone) ? (PhoneNumber::normalise($phone) ?? $phone) : null]);
    }

    /** @return array<string, mixed> */
    protected function sharedRules(): array
    {
        return [
            'submission_key' => ['required', 'uuid'],
            // Hidden from people; only form-filling bots complete it.
            'company_website' => ['prohibited'],
            'phone' => ['required', 'string', function (string $attribute, mixed $phone, callable $fail) {
                if (PhoneNumber::normalise($phone) === null) {
                    $fail('Please enter a phone number we can call.');
                }
            }],
        ];
    }

    /** @return array<string, string> */
    protected function sharedMessages(): array
    {
        return [
            'company_website.prohibited' => 'We couldn’t accept this. Please call us instead.',
            'submission_key.*' => 'Please reload the page and try again.',
            'phone.required' => 'Please add a phone number, so we can call you.',
        ];
    }
}
