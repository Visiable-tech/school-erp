<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\Route;
use Illuminate\Auth\AuthenticationException;

class ErpAuthorizationSmokeTest extends TestCase
{
    public function test_guest_cannot_open_protected_web_dashboards(): void
    {
        $this->withoutExceptionHandling([
            AuthenticationException::class,
        ]);

        $routes = [
            'dashboard',
            'transport.dashboard',
            'inventory-store.dashboard',
            'library-centre.dashboard',
            'principal.dashboard',
            'teacher.dashboard',
            'access.users.index',
            'access.roles.index',
        ];

        foreach ($routes as $name) {

            $this->assertTrue(
                Route::has($name),
                'Missing route: ' . $name
            );

            $url = route($name, [], false);

            dump([
                'route_name' => $name,
                'url' => $url,
                'app_url' => config('app.url'),
            ]);

            $response = $this->get($url);

            dump([
                'status_code' => $response->getStatusCode(),
                'redirect' => $response->headers->get('Location'),
            ]);

            $this->assertContains(
                $response->getStatusCode(),
                [302, 401, 403],
                'Guest access: ' . $name
            );

            if ($response->getStatusCode() === 302) {
                $this->assertStringContainsString(
                    '/login',
                    $response->headers->get('Location') ?? ''
                );
            }
        }
    }

    public function test_main_dashboard_has_super_admin_role_middleware(): void
    {
        $route = Route::getRoutes()->getByName('dashboard');

        $this->assertNotNull($route);

        $this->assertContains(
            'role:Super Admin',
            $route->gatherMiddleware()
        );
    }
}