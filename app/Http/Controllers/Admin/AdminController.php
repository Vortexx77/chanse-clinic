<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\StaffMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

abstract class AdminController extends Controller
{
    /**
     * Answers the admin script with JSON, and a plain form with a redirect.
     *
     * @param  array{url: string, fields: array<string, mixed>}|null  $undo  the request that puts things back
     */
    protected function saved(string $page, ?string $message = null, ?array $undo = null): JsonResponse|RedirectResponse
    {
        return request()->expectsJson()
            ? response()->json(['message' => $message, 'undo' => $undo])
            : redirect()->to($page)->with('toast', $message);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array{url: string, fields: array<string, mixed>}
     */
    protected function undoWith(string $method, string $url, array $fields): array
    {
        return ['url' => $url, 'fields' => ['_method' => $method, ...$fields]];
    }

    /** Saves an edit, unless someone else has changed the record since the form was opened. */
    protected function editRecord(Request $request, Department|StaffMember $record, callable $save): JsonResponse|RedirectResponse
    {
        $request->validate(['version' => ['required', 'string']]);

        return DB::transaction(function () use ($request, $record, $save) {
            $record->newQuery()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            $record->refresh();

            if ($request->input('version') !== $record->version()) {
                throw ValidationException::withMessages(['version' => "Someone else has changed {$record->name} since. Open it again to see the latest."]);
            }

            return $save();
        });
    }
}
