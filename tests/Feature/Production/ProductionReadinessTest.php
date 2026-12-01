<?php

declare(strict_types=1);

namespace Tests\Feature\Production;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoints_and_robots_txt_are_configured_for_private_production(): void
    {
        $this->get('/up')->assertOk();

        $healthRes = $this->getJson(route('health'))->assertOk();
        $healthRes->assertJson([
            'status' => 'ok',
            'checks' => [
                'database' => 'ok',
                'storage' => 'ok',
                'assets' => 'ok',
            ],
            'timezone' => 'Asia/Ho_Chi_Minh',
        ]);

        // Đảm bảo không lộ thông tin nhạy cảm (APP_KEY, DB password...)
        $content = $healthRes->getContent();
        $this->assertStringNotContainsString('DB_PASSWORD', $content);
        $this->assertStringNotContainsString('APP_KEY', $content);

        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertIsString($robots);
        $this->assertStringContainsString('Disallow: /', $robots);
    }

    public function test_production_env_example_and_health_check_command_succeed(): void
    {
        $envProd = file_get_contents(base_path('.env.production.example'));
        $this->assertIsString($envProd);
        $this->assertStringContainsString('APP_ENV=production', $envProd);
        $this->assertStringContainsString('APP_DEBUG=false', $envProd);
        $this->assertStringContainsString('APP_URL=https://workapp.id.vn', $envProd);
        $this->assertStringContainsString('WORKAPP_TIMEZONE=Asia/Ho_Chi_Minh', $envProd);
        $this->assertStringContainsString('SESSION_SECURE_COOKIE=true', $envProd);

        $this->artisan('workapp:health-check')->assertSuccessful();
    }
}
