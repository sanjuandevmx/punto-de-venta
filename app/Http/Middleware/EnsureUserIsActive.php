<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Log out deactivated users and block access to every authenticated page.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->active) {
            Auth::guard(config('fortify.guard'))->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('This account has been deactivated.'),
                ], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => __('This account has been deactivated.'),
            ]);
        }

        return $next($request);
    }
}
