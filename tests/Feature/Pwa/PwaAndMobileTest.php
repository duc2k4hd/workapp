<?php

declare(strict_types=1);

namespace Tests\Feature\Pwa;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PwaAndMobileTest extends TestCase
{
    use RefreshDatabase;

    public function test_webmanifest_and_pwa_icons_are_valid(): void
    {
        $response = $this->get('/manifest.webmanifest')->assertOk();

        $this->assertStringContainsString('application/manifest+json', (string) $response->headers->get('Content-Type'));
        $json = $response->json();

        $this->assertSame('Work App', $json['short_name']);
        $this->assertSame('standalone', $json['display']);
        $this->assertSame('#2563EB', $json['theme_color']);
        $this->assertSame('/', $json['start_url']);
        $this->assertCount(3, $json['icons']);

        foreach (['icon-192x192.png', 'icon-512x512.png', 'icon-maskable-512x512.png', 'apple-touch-icon-180x180.png', 'favicon-32x32.png'] as $file) {
            $this->assertTrue(Storage::disk('public')->exists('pwa/'.$file), "Missing PWA icon: {$file}");
        }

        $this->assertTrue(Storage::disk('public')->exists('branding/favicon.png'));
        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));
    }

    public function test_service_worker_caches_only_static_assets_and_respects_scope(): void
    {
        $response = $this->get('/sw.js')->assertOk();

        $this->assertStringContainsString('application/javascript', (string) $response->headers->get('Content-Type'));
        $this->assertSame('/', $response->headers->get('Service-Worker-Allowed'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $js = $response->getContent();
        $this->assertStringContainsString("const OFFLINE_URL = '/offline'", $js);
        $this->assertStringContainsString('/assets/build/', $js);
        $this->assertStringContainsString("url.pathname.startsWith('/api/')", $js);
        $this->assertStringContainsString("if (event.data.type === 'CLEAR_WORKAPP_CACHE')", $js);

        $this->get('/offline')
            ->assertOk()
            ->assertSee('Bạn đang ngoại tuyến');
    }

    public function test_authenticated_pages_prevent_cache_and_logout_triggers_pwa_cache_clear(): void
    {
        $user = User::factory()->create();

        $dashRes = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('apple-mobile-web-app-capable', false)
            ->assertSee('Hôm Nay')
            ->assertSee('Kế Hoạch')
            ->assertSee('Lịch')
            ->assertSee('Thêm Nữa');

        $this->assertStringContainsString('no-store', (string) $dashRes->headers->get('Cache-Control'));

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('clear_pwa_cache', true);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-clear-pwa-cache="1"', false);
    }
}
