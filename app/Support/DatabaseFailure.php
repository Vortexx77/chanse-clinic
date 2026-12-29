<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/** A failed query carries its values in its message, and those can be a patient's name and number. */
final class DatabaseFailure
{
    /** Returns false when it has logged the failure itself, so that nothing else does. */
    public static function report(Throwable $exception): ?bool
    {
        for ($cause = $exception; $cause; $cause = $cause->getPrevious()) {
            if ($cause instanceof QueryException) {
                Log::error('database.query_failed', [
                    'connection' => $cause->getConnectionName(),
                    'sql' => $cause->getSql(),
                    'sqlstate' => $cause->getCode(),
                    'driver_code' => $cause->errorInfo[1] ?? null,
                    'at' => self::callerOf($cause),
                ]);

                return false;
            }
        }

        return null;
    }

    private static function callerOf(QueryException $exception): ?string
    {
        foreach ($exception->getTrace() as $step) {
            if (Str::startsWith($step['file'] ?? '', app_path())) {
                return Str::after($step['file'], base_path().DIRECTORY_SEPARATOR).':'.$step['line'];
            }
        }

        return null;
    }
}
