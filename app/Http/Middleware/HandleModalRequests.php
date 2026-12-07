<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Formularios en modal: el redirect de éxito se entrega como JSON para que navegue el navegador. */
class HandleModalRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->hasHeader('X-Modal')) {
            return $response;
        }

        if (! $request->isMethod('GET') && $response instanceof RedirectResponse) {
            return response()->json(['redirect' => $response->getTargetUrl()]);
        }

        $response->headers->set('Vary', 'X-Modal', false);

        return $response;
    }
}
