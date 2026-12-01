<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_route_does_not_exist(): void
    {
        $this->assertFalse(Route::has('register'));
        $this->get('/register')->assertNotFound();
    }

    public function test_guest_is_redirected_to_login_for_protected_routes(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('settings.index'))->assertRedirect(route('login'));
    }

    public function test_login_screen_renders_with_security_and_noindex_headers(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('Đăng Nhập | Work App')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_admin_can_login_and_gets_default_settings_and_last_login_updated(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@workapp.id.vn',
            'password' => 'StrongPass123',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'admin@workapp.id.vn',
            'password' => 'StrongPass123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        /** @var SessionGuard $guard */
        $guard = Auth::guard('web');

        $recallerCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie): bool => $cookie->getName() === $guard->getRecallerName());

        $this->assertNotNull($recallerCookie);
        $expiresAt = $recallerCookie->getExpiresTime();
        $this->assertGreaterThanOrEqual(now()->addDays(29)->timestamp, $expiresAt);
        $this->assertLessThanOrEqual(now()->addDays(31)->timestamp, $expiresAt);

        $user->refresh();
        $this->assertNotNull($user->last_login_at);
        $this->assertNotNull($user->setting);
    }

    public function test_login_fails_with_invalid_password_and_triggers_rate_limit(): void
    {
        User::factory()->create([
            'email' => 'admin@workapp.id.vn',
            'password' => 'StrongPass123',
        ]);

        $maxAttempts = (int) config('workapp.auth.login_rate_limit_max_attempts', 5);

        for ($i = 0; $i < $maxAttempts; $i++) {
            $this->post(route('login.store'), [
                'email' => 'admin@workapp.id.vn',
                'password' => 'WrongPassword1',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post(route('login.store'), [
            'email' => 'admin@workapp.id.vn',
            'password' => 'StrongPass123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout_and_session_is_invalidated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $oldToken = session()->token();

        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($oldToken, session()->token());
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@workapp.id.vn',
            'password' => 'OldPass12345',
        ]);

        $token = Password::broker()->createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'admin@workapp.id.vn',
            'password' => 'NewStrongPass99',
            'password_confirmation' => 'NewStrongPass99',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(auth()->attempt([
            'email' => 'admin@workapp.id.vn',
            'password' => 'NewStrongPass99',
        ]));
    }

    public function test_all_app_routes_require_auth_except_guest_auth_and_health(): void
    {
        $publicRouteNames = [
            'login',
            'login.store',
            'password.request',
            'password.email',
            'password.reset',
            'password.update',
            'pwa.manifest',
            'pwa.sw',
            'pwa.offline',
            'health',
        ];

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            $uri = $route->uri();

            if ($uri === 'up' || str_starts_with($uri, 'storage/') || in_array($name, $publicRouteNames, true)) {
                continue;
            }

            if (str_starts_with($uri, '_')) {
                continue;
            }

            $this->assertContains(
                'auth',
                $route->gatherMiddleware(),
                "Route [{$uri}] ({$name}) thiếu middleware auth."
            );
        }
    }
}
