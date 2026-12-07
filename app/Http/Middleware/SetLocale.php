<?php

namespace App\Http\Middleware;

use App\Enums\LocaleEnum;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Aplica el idioma del perfil; sin preferencia, el del navegador. */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $available = array_column(LocaleEnum::cases(), 'value');
        $fallback = config('app.locale');

        app()->setLocale(
            LocaleEnum::tryFrom($request->user()?->locale ?? '')?->value
                ?? $request->getPreferredLanguage([$fallback, ...array_diff($available, [$fallback])])
        );

        return $next($request);
    }
}
