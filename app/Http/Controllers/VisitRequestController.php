<?php

namespace App\Http\Controllers;

use App\Actions\RequestVisit;
use App\Http\Requests\StoreMessageRequest;
use App\Http\Requests\StoreVisitRequest;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VisitRequestController extends Controller
{
    public function store(StoreVisitRequest $request, RequestVisit $requestVisit): JsonResponse|RedirectResponse
    {
        $visit = $requestVisit($request->visit());

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Request received.'], 201);
        }

        // Short-lived, because phones and computers are shared.
        $request->session()->put('requested_visit', ['phone' => PhoneNumber::display($visit->phone), 'until' => now()->addMinutes(10)->timestamp]);

        return redirect()->route('visits.received');
    }

    public function received(Request $request): View|RedirectResponse
    {
        $visit = $request->session()->get('requested_visit');

        if ($visit === null || $visit['until'] < now()->timestamp) {
            $request->session()->forget('requested_visit');

            return redirect()->route('visits.create');
        }

        return view('pages.received', ['phone' => $visit['phone']]);
    }

    public function storeMessage(StoreMessageRequest $request, RequestVisit $requestVisit): JsonResponse|RedirectResponse
    {
        $requestVisit($request->visit());

        return $request->expectsJson()
            ? response()->json(['message' => 'Message received.'], 201)
            : redirect()->to(route('contact').'#message')->with('message_sent', true);
    }
}
