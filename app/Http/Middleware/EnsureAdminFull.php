<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminFull
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if (! $user || ! $user->canManageCatalog()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Access denied for this role.'], 403);
            }

            return redirect()
                ->route('admin.orders.index')
                ->with('error', 'Your role can manage orders only.');
        }

        return $next($request);
    }
}
