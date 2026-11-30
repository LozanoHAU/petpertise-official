<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PetOwner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /** Sign up: create the pet owner, log them in, send them home. */
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('register', [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:pet_owners,email'],
            'contact_number' => ['required', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'address' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'contact_number.regex' => 'Enter a valid contact number (digits, spaces, + or - only).',
        ]);

        $owner = PetOwner::create($data); // password is hashed by the model cast

        Auth::login($owner);
        $request->session()->regenerate();

        return redirect()->route('user.home');
    }

    /** Sign in with email + password. */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validateWithBag('login', [
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return redirect()
                ->route('login')
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'These credentials do not match our records.'], 'login');
        }

        $request->session()->regenerate();

        // Only honour a saved URL if it is NOT a staff page (it may be left over from a staff visit).
        $intended = $request->session()->pull('url.intended');
        $path = $intended ? (parse_url($intended, PHP_URL_PATH) ?? '/') : null;

        if ($intended && ! preg_match('#^/staff(/|$)#', $path)) {
            return redirect()->to($intended);
        }

        return redirect()->route('user.home');
    }

    /** Sign out. */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('user.home');
    }
}
