<?php

namespace App\Providers;

use App\Policies\RolePolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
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

        Gate::policy(Role::class, RolePolicy::class);

        Head::viewport(content: 'width=device-width, initial-scale=1, viewport-fit=cover')
            ->title(config('app.name'))
            ->favicon(href: '/images/icons/icon.svg', type: ImageType::Svg);
    }
}
