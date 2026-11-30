<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Signs a deactivated staff member out on their next request (only the staff guard; owners are untouched). */
class EnsureStaffIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $staff = $request->user('staff');

        if ($staff && ! $staff->is_active) {
            Auth::guard('staff')->logout();
            $request->session()->regenerateToken();

            return redirect()
                ->route('staff.login')
                ->withErrors(['email' => 'This account has been deactivated. Ask the veterinarian to reactivate it.'], 'login');
        }

        return $next($request);
    }
}
