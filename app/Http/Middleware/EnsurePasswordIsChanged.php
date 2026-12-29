<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Quien ingresa con una contraseña temporal debe definir la suya antes de usar el sistema. */
class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->must_change_password || $request->routeIs('password.change', 'password.update', 'logout')) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => __('You must set a new password before continuing.')], 423)
            : redirect()->route('password.change');
    }
}
