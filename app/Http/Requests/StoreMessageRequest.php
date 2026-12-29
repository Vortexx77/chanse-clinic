<?php

namespace App\Http\Requests;

use App\Models\VisitRequest;

class StoreMessageRequest extends PatientFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->sharedRules(),
            'first_name' => ['required', 'string', 'max:59', 'regex:/\p{L}/u'],
            'last_name' => ['required', 'string', 'max:59', 'regex:/\p{L}/u'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...$this->sharedMessages(),
            'first_name.max' => 'Please shorten this name.',
            'first_name.*' => 'Please add your first name.',
            'last_name.max' => 'Please shorten this name.',
            'last_name.*' => 'Please add your last name.',
            'email.*' => 'Please check this email address.',
            'message.max' => 'Please shorten your message to 2,000 characters.',
            'message.*' => 'Please write your message.',
        ];
    }

    /**
     * A message joins the same call list as visits, so there is one place to look.
     *
     * @return array<string, mixed>
     */
    public function visit(): array
    {
        return [
            'submission_key' => $this->validated('submission_key'),
            'service' => VisitRequest::MESSAGE,
            'name' => $this->validated('first_name').' '.$this->validated('last_name'),
            'phone' => $this->validated('phone'),
            'email' => $this->validated('email'),
            'notes' => $this->validated('message'),
        ];
    }
}
