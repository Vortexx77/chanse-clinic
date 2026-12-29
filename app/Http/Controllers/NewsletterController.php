<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    /** The answer is the same for a new and a known address, so nobody can test who is on the list. */
    public function __invoke(Request $request): JsonResponse|RedirectResponse
    {
        $address = $request->validateWithBag('newsletter', [
            'newsletter_email' => ['required', 'string', 'email', 'max:255'],
            // Hidden from people; only form-filling bots complete it.
            'company_website' => ['prohibited'],
        ], ['newsletter_email.*' => 'Please check this email address.']);

        NewsletterSubscriber::createOrFirst(['email' => mb_strtolower($address['newsletter_email'])]);

        return $request->expectsJson()
            ? response()->json(['message' => 'Thank you. You’re on the list.'], 201)
            : redirect()->to(url()->previous().'#newsletter')->with('newsletter', 'Thank you. You’re on the list.');
    }
}
