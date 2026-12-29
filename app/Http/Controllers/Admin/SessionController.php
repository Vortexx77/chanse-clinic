<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'ascii'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Please enter your email.',
            'email.*' => 'Please check this email address.',
            'password.*' => 'Please enter your password.',
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            Log::warning('admin.sign_in_failed', ['ip' => $request->ip(), 'user_id' => User::where('email', $credentials['email'])->value('id')]);

            throw ValidationException::withMessages(['email' => 'That email and password don’t match an active account.']);
        }

        $request->session()->regenerate();
        Log::info('admin.signed_in', ['user_id' => Auth::id()]);

        $response = redirect()->intended(route('admin.today'))->withCookie(SignIn::rememberDevice($credentials['email']));

        // A cookie left from an earlier "keep me signed in" would switch off the idle limit.
        return $request->boolean('remember') ? $response : $response->withoutCookie(Auth::getRecallerName());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
