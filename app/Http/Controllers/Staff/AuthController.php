<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /** Staff sign in with email + password (separate "staff" guard from pet owners). Deactivated accounts cannot sign in. */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validateWithBag('login', [
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::guard('staff')->attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return redirect()
                ->route('staff.login')
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'These credentials do not match our records, or the account is deactivated.'], 'login');
        }

        $request->session()->regenerate();

        // Remember when and where for the Profile > Security panel (without bumping updated_at).
        $staff = Auth::guard('staff')->user();
        $staff->timestamps = false;
        $staff->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();

        // Only honour a saved URL if it IS a staff page (so an owner page like /book/x can't hijack it).
        $intended = $request->session()->pull('url.intended');
        $path = $intended ? (parse_url($intended, PHP_URL_PATH) ?? '/') : null;

        if ($intended && preg_match('#^/staff(/|$)#', $path)) {
            return redirect()->to($intended);
        }

        return redirect()->route('staff.dashboard');
    }

    /** Staff sign out. Only the staff guard is logged out, so an owner signed in on the same browser stays signed in. */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('staff')->logout();

        $request->session()->regenerateToken();

        return redirect()->route('staff.login');
    }
}
