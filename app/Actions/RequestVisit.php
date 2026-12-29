<?php

namespace App\Actions;

use App\Models\VisitRequest;
use App\Notifications\VisitRequested;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Ramsey\Uuid\Uuid;
use Throwable;

class RequestVisit
{
    private const ALERT_GAP = 300;

    private const BUSY_HOUR = 60;

    /**
     * A phone on a weak connection may send the same form twice, and that must
     * store one request. Someone who goes back and corrects an answer sends the
     * same page key too, and that must store another. Deriving the stored key
     * from the page key and the answers together covers both.
     *
     * @param  array<string, mixed>  $visit
     */
    public function __invoke(array $visit): VisitRequest
    {
        $answers = Arr::except($visit, 'submission_key');
        $key = Uuid::uuid5($visit['submission_key'], json_encode($answers, JSON_THROW_ON_ERROR))->toString();
        $request = VisitRequest::createOrFirst(['submission_key' => $key], $answers);

        if ($request->wasRecentlyCreated) {
            Log::info('visit.requested', ['visit_request_id' => $request->id]);
            $this->watchForFlood();
            $this->alertFrontDesk($request);
        }

        return $request;
    }

    /** Never blocks a patient. It only leaves a mark in the log when requests pour in. */
    private function watchForFlood(): void
    {
        RateLimiter::hit('visits-this-hour', 3600);

        if (RateLimiter::attempts('visits-this-hour') === self::BUSY_HOUR) {
            Log::warning('visit.unusually_many', ['in_an_hour' => self::BUSY_HOUR]);
        }
    }

    private function alertFrontDesk(VisitRequest $request): void
    {
        $address = config('clinic.notification_email');

        if (blank($address)) {
            return;
        }

        // The request is already saved and visible to staff, so an alert that
        // cannot be queued must not tell the patient that booking failed.
        try {
            // The first request alerts at once. Any that follow within minutes share one more email.
            if (Cache::add('visit-alert.sent', true, self::ALERT_GAP)) {
                Notification::route('mail', $address)->notify(new VisitRequested($request->id));
            } elseif (Cache::add('visit-alert.waiting', true, self::ALERT_GAP)) {
                Notification::route('mail', $address)->notify((new VisitRequested($request->id))->delay(self::ALERT_GAP));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
