<?php

namespace Tests\Feature;

use App\Enums\RolesEnum;
use App\Models\User;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Str;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PermissionRoutesTest extends TestCase
{
    /**
     * Rutas GET sin parámetros, con filtro opcional.
     *
     * @return \Illuminate\Support\Collection<int, Route>
     */
    private function parameterlessGetRoutes(): \Illuminate\Support\Collection
    {
        return collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => in_array('GET', $route->methods()) && ! str_contains($route->uri(), '{'));
    }

    /**
     * Rutas GET sin parámetros protegidas con un único `can:`: uri => permiso.
     *
     * @return array<string, string>
     */
    private function protectedGetRoutes(): array
    {
        return $this->parameterlessGetRoutes()
            ->mapWithKeys(function (Route $route) {
                $can = collect($route->gatherMiddleware())->filter(fn ($m) => is_string($m) && str_starts_with($m, 'can:'))->values();

                return $can->count() === 1 ? [$route->uri() => Str::after($can->first(), 'can:')] : [];
            })->all();
    }

    public function test_routes_deny_users_without_the_permission(): void
    {
        $routes = $this->protectedGetRoutes();
        $this->assertNotEmpty($routes);

        $user = User::factory()->create(['active' => true, 'must_change_password' => false]);

        foreach ($routes as $uri => $permission) {
            $this->actingAs($user)->get('/'.ltrim($uri, '/'))->assertForbidden("{$uri} debería exigir {$permission}");
        }
    }

    public function test_routes_let_in_users_with_the_permission(): void
    {
        foreach ($this->protectedGetRoutes() as $uri => $permission) {
            $user = User::factory()->create(['active' => true, 'must_change_password' => false]);

            // `administer` es un Gate del rol admin, no un permiso de Spatie.
            Permission::where('name', $permission)->exists() ? $user->givePermissionTo($permission) : $user->assignRole(RolesEnum::Admin->value);

            $this->assertNotSame(403, $this->actingAs($user)->get('/'.ltrim($uri, '/'))->getStatusCode(), "{$uri} rechaza a quien tiene {$permission}");
        }
    }

    public function test_every_authenticated_route_redirects_guests(): void
    {
        $uris = $this->parameterlessGetRoutes()
            ->filter(fn (Route $route) => in_array('auth', $route->gatherMiddleware()))
            ->map(fn (Route $route) => $route->uri());

        $this->assertNotEmpty($uris);

        foreach ($uris as $uri) {
            $this->get('/'.ltrim($uri, '/'))->assertRedirect(route('login'));
        }
    }

    public function test_stock_adjustment_is_admin_only(): void
    {
        $uri = $this->parameterlessGetRoutes()
            ->first(fn (Route $route) => in_array(RoleMiddleware::class.':admin', $route->gatherMiddleware()))
            ?->uri();

        $this->assertNotNull($uri);
        $this->actingAsRole(RolesEnum::Office)->get('/'.$uri)->assertForbidden();
        // Sin parámetros el controlador responde 404: lo relevante es que el admin no recibe 403.
        $this->assertNotSame(403, $this->actingAsRole(RolesEnum::Admin)->get('/'.$uri)->getStatusCode());
    }
}
