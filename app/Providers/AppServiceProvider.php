<?php

namespace App\Providers;

use App\Policies\RolePolicy;
use App\Helpers\Audit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Laravel\Passkeys\Passkeys;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Laravel\Head\Enums\ImageType;
use Laravel\Head\Facades\Head;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Passport::authorizationView('mcp::authorize');

        Gate::policy(Role::class, RolePolicy::class);
        Gate::define('administer', fn (User $user): bool => $user->isAdmin());
        // Los registros del sistema tienen datos sensibles: solo el administrador.
        Gate::define('viewLogViewer', fn (User $user): bool => $user->isAdmin());

        // Un usuario desactivado no entra, aunque su llave sea válida.
        Passkeys::authorizeLoginUsing(function (Request $request, User $user): bool {
            Audit::log($user->active ? 'login_passkey' : 'login_failed', 'auth', "Ingreso con llave de acceso: {$user->email}");

            return $user->active;
        });

        Head::viewport(content: 'width=device-width, initial-scale=1, viewport-fit=cover')
            ->title(config('app.name'))
            ->favicon(href: '/images/icons/icon.svg', type: ImageType::Svg);
    }
}
