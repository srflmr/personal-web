<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'password' => ['required', 'string', 'max:128'],
        ]);

        // No "remember me": the session ends after SESSION_LIFETIME minutes without activity.
        // Auth::attempt() takes the same time whether the email exists or not.
        if (! Auth::attempt($credentials)) {
            // Values go in the context array, never into the message, so input cannot forge log lines.
            Log::warning('Failed admin sign-in', ['email' => $credentials['email'], 'ip' => $request->ip()]);

            // One message for every failure, so it does not reveal which part was wrong.
            return back()->withErrors(['credentials' => __('auth.failed')])->onlyInput('email');
        }

        // A new session id after sign-in prevents session fixation.
        $request->session()->regenerate();

        return redirect()->intended(route('manage.portfolios.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
