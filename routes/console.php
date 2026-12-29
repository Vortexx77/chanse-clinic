<?php

use App\Models\VisitRequest;
use Illuminate\Support\Facades\Schedule;

// Shared hosting has no long-running worker, so cron drains the queue.
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping(5);
Schedule::command('model:prune', ['--model' => [VisitRequest::class]])->dailyAt('00:30');
Schedule::command('queue:prune-failed --hours=720')->daily();
