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
        if (! Auth::check() || Auth::user()->isStaff() || Auth::user()->role !== 'customer') {
            if ($request->isMethod('get')) {
                $request->session()->put('url.intended', $request->fullUrl());
            } else {
                $request->session()->put('url.intended', route('account.orders.create'));
            }

            $message = $request->routeIs('account.orders.*') || $request->routeIs('account.scan*')
                ? 'Login to place your order'
                : 'Please sign in to continue.';

            return redirect()->route('login')->with('error', $message);
        }

        if (! Auth::user()->is_active) {
            Auth::logout();

            return redirect()->route('login')->withErrors(['email' => 'Account is inactive.']);
        }

        return $next($request);
    }
}
