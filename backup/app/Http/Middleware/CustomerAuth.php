<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CustomerAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() || Auth::user()->isAdmin() || Auth::user()->role !== 'customer') {
            return redirect()->route('login')->with('error', 'Please sign in to continue.');
        }

        if (! Auth::user()->is_active) {
            Auth::logout();

            return redirect()->route('login')->withErrors(['email' => 'Account is inactive.']);
        }

        return $next($request);
    }
}
