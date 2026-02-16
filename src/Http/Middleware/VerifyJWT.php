<?php

namespace Sobiz\LaravelSSO\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VerifyJWT
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('sso.redirect', [
                'return_to' => $request->fullUrl()
            ]);
        }

        return $next($request);
    }
}