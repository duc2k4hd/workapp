<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_admin_with_strong_password_and_default_settings(): void
    {
        $this->artisan('workapp:create-admin', [
            '--name' => 'Quản Trị Viên',
            '--email' => 'admin@workapp.id.vn',
            '--password' => 'StrongAdmin123',
        ])->assertExitCode(0);

        $user = User::query()->where('email', 'admin@workapp.id.vn')->first();
        $this->assertNotNull($user);
        $this->assertSame('Quản Trị Viên', $user->name);
        $this->assertNotNull($user->setting);
    }

    public function test_command_rejects_weak_password(): void
    {
        $this->artisan('workapp:create-admin', [
            '--name' => 'Admin',
            '--email' => 'admin@workapp.id.vn',
            '--password' => '123456',
        ])->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }
}
