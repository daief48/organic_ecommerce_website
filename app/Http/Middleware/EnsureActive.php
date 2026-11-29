<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Log out accounts that have been disabled. */
class EnsureActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'আপনার অ্যাকাউন্টটি বন্ধ করা হয়েছে।');
        }

        $signedIn = (bool) $request->user();
        $response = $next($request);

        // after logout the back button must not show private pages from the browser cache
        if ($signedIn) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
