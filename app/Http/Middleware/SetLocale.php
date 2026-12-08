<?php

namespace App\Http\Middleware;

use App\Enums\LocaleEnum;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Aplica el idioma del perfil; sin preferencia, el del navegador. El acceso siempre va en inglés. */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('login', 'login.post', 'auth.microsoft.*', 'passkey.login*')) {
            app()->setLocale(LocaleEnum::En->value);

            return $next($request);
        }

        $available = array_column(LocaleEnum::cases(), 'value');
        $fallback = config('app.locale');

        app()->setLocale(
            LocaleEnum::tryFrom($request->user()?->locale ?? '')?->value
                ?? $request->getPreferredLanguage([$fallback, ...array_diff($available, [$fallback])])
        );

        return $next($request);
    }
}
