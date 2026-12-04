<?php

namespace App\Http\Middleware;

use App\Helpers\Audit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->active) {
            return $next($request);
        }

        Audit::log('session_revoked', 'auth', "Sesión cerrada por usuario inactivo: {$user->email}");

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('error', __('Access denied.'));
    }
}
