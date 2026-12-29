<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends AdminController
{
    public function index(): View
    {
        return view('admin.accounts.index', ['accounts' => User::orderBy('id')->get(), 'subscribers' => NewsletterSubscriber::count()]);
    }

    public function create(): View
    {
        return view('admin.accounts.form', ['account' => new User]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $account = User::create($this->validated($request));
        Log::notice('account.created', ['account_id' => $account->id, 'user_id' => $request->user()->id]);

        return $this->saved(route('admin.accounts.index'), "{$account->name} is saved.");
    }

    public function edit(User $account): View
    {
        return view('admin.accounts.form', ['account' => $account]);
    }

    public function update(Request $request, User $account): JsonResponse|RedirectResponse
    {
        $details = $this->validated($request, $account);
        $this->asAdministrator($request, fn () => $account->update($details));
        Log::notice('account.updated', ['account_id' => $account->id, 'user_id' => $request->user()->id, 'fields' => array_keys(Arr::except($account->getChanges(), 'updated_at'))]);

        // Keeps this session alive when administrators change their own password.
        // Every other session on the account ends.
        if ($request->user()->is($account)) {
            $request->user()->refresh();
        }

        return $this->saved(route('admin.accounts.index'), "{$account->name} is saved.");
    }

    public function updateAccess(Request $request, User $account): JsonResponse|RedirectResponse
    {
        if ($request->user()->is($account)) {
            throw ValidationException::withMessages(['on' => 'You can’t lock your own account.']);
        }

        $this->asAdministrator($request, fn () => $account->update(['is_active' => $request->boolean('on')]));
        Log::notice('account.access_changed', ['account_id' => $account->id, 'user_id' => $request->user()->id, 'is_active' => $account->is_active]);

        return $this->saved(
            route('admin.accounts.index'),
            $account->name.($account->is_active ? ' can sign in.' : ' can no longer sign in.'),
            $this->undoWith('PATCH', route('admin.accounts.access', $account), ['on' => ! $account->is_active]),
        );
    }

    public function destroy(Request $request, User $account): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $account);
        $this->asAdministrator($request, fn () => $account->delete());
        Log::notice('account.deleted', ['account_id' => $account->id, 'user_id' => $request->user()->id]);

        return $this->saved(route('admin.accounts.index'), "{$account->name} is deleted.");
    }

    /**
     * Two administrators who demote or lock each other at the same moment would leave none.
     * Taking turns means the second one has already lost the right to do it.
     */
    private function asAdministrator(Request $request, callable $change): void
    {
        DB::transaction(function () use ($request, $change) {
            $administrators = User::where('role', UserRole::Admin)->where('is_active', true)->orderBy('id')->lockForUpdate()->pluck('id');
            abort_unless($administrators->contains($request->user()->id), 403);
            $change();
        });
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?User $account = null): array
    {
        $isSelf = $account !== null && $request->user()->is($account);

        $details = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'email', 'ascii', 'max:255', Rule::unique('users')->ignore($account)],
            'password' => [$account ? 'nullable' : 'required', 'string', 'max:72', Password::defaults()],
            'role' => [$isSelf ? 'exclude' : 'required', Rule::enum(UserRole::class)],
        ], [
            'name.required' => 'Please add a name.',
            'email.required' => 'Please add an email.',
            'email.unique' => 'Another account already uses this email.',
            'email.*' => 'Please check this email address.',
            'password.required' => 'Please set a password.',
            'password.max' => 'Please use 72 characters or fewer.',
            'password.*' => 'Please use at least 12 characters.',
        ]);

        // Administrators cannot demote or lock themselves, so one always remains.
        return [
            ...Arr::except($details, blank($details['password'] ?? null) ? 'password' : []),
            ...($isSelf ? [] : ['is_active' => $request->boolean('is_active')]),
        ];
    }
}
