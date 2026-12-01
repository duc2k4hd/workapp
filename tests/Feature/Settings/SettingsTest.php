<?php

declare(strict_types=1);

namespace Tests\Feature\Settings;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_dashboard_and_settings(): void
    {
        $user = User::factory()->create(['name' => 'Nguyễn Văn A']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Quản Lý Công Việc Hàng Ngày Chi Tiết & Tiện Lợi | Work App')
            ->assertSee('Nguyễn Văn A');

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Cài Đặt Hệ Thống | Work App');
    }

    public function test_user_can_update_profile_and_upload_or_remove_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'name' => 'Cũ',
            'email' => 'old@workapp.id.vn',
        ]);

        $avatar = UploadedFile::fake()->image('avatar.png', 200, 200);

        $this->actingAs($user)
            ->put(route('settings.profile.update'), [
                'name' => 'Mới',
                'email' => 'new@workapp.id.vn',
                'notification_email' => 'notify@workapp.id.vn',
                'avatar' => $avatar,
            ])
            ->assertRedirect(route('settings.index', ['tab' => 'account']));

        $user->refresh();
        $this->assertSame('Mới', $user->name);
        $this->assertSame('new@workapp.id.vn', $user->email);
        $this->assertSame('notify@workapp.id.vn', $user->notification_email);
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);

        $oldPath = $user->avatar_path;

        $this->actingAs($user)
            ->put(route('settings.profile.update'), [
                'name' => 'Mới',
                'email' => 'new@workapp.id.vn',
                'remove_avatar' => '1',
            ])
            ->assertRedirect(route('settings.index', ['tab' => 'account']));

        $user->refresh();
        $this->assertNull($user->avatar_path);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_avatar_rejects_non_image_executable_upload(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $malicious = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');

        $this->actingAs($user)
            ->put(route('settings.profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $malicious,
            ])
            ->assertSessionHasErrors('avatar');
    }

    public function test_user_can_change_password_and_rejects_wrong_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'CurrentPass123',
        ]);

        $this->actingAs($user)
            ->put(route('settings.password.update'), [
                'current_password' => 'WrongPass123',
                'password' => 'NewStrongPass99',
                'password_confirmation' => 'NewStrongPass99',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->put(route('settings.password.update'), [
                'current_password' => 'CurrentPass123',
                'password' => 'NewStrongPass99',
                'password_confirmation' => 'NewStrongPass99',
            ])
            ->assertRedirect(route('settings.index', ['tab' => 'security']));

        $user->refresh();
        $this->assertTrue(Hash::check('NewStrongPass99', $user->password));
    }

    public function test_user_can_logout_other_sessions_in_database(): void
    {
        config(['session.driver' => 'database']);

        $user = User::factory()->create([
            'password' => 'CurrentPass123',
        ]);

        DB::table('sessions')->insert([
            [
                'id' => 'other-device-session-1',
                'user_id' => $user->id,
                'ip_address' => '10.0.0.2',
                'user_agent' => 'Other Browser',
                'payload' => base64_encode('a:0:{}'),
                'last_activity' => time() - 300,
            ],
        ]);

        $this->actingAs($user)
            ->delete(route('settings.sessions.destroy'), [
                'current_password' => 'CurrentPass123',
            ])
            ->assertRedirect(route('settings.index', ['tab' => 'security']));

        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session-1']);
    }

    public function test_user_can_update_work_notification_and_appearance_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.work.update'), [
                'default_task_status' => TaskStatus::InProgress->value,
                'default_task_priority' => TaskPriority::P2->value,
                'auto_rollover_enabled' => '1',
                'rollover_on_weekends' => '0',
                'working_days' => [1, 2, 3, 4, 5],
                'auto_complete_parent' => '0',
                'default_estimated_minutes' => 45,
                'week_start_day' => 1,
                'trash_retention_days' => 60,
            ])
            ->assertRedirect(route('settings.index', ['tab' => 'work']));

        $this->actingAs($user)
            ->put(route('settings.notifications.update'), [
                'email_notifications_enabled' => '1',
                'daily_plan_reminder_enabled' => '1',
                'daily_plan_reminder_time' => '07:30',
                'daily_incomplete_report_enabled' => '1',
                'daily_incomplete_report_time' => '21:45',
            ])
            ->assertRedirect(route('settings.index', ['tab' => 'notifications']));

        $this->actingAs($user)
            ->put(route('settings.appearance.update'), [
                'density_mode' => 'compact',
                'sidebar_collapsed' => '1',
                'default_view' => 'kanban',
            ])
            ->assertRedirect(route('settings.index', ['tab' => 'appearance']));

        $setting = $user->setting()->firstOrFail();
        $this->assertSame(TaskStatus::InProgress, $setting->default_task_status);
        $this->assertSame(TaskPriority::P2, $setting->default_task_priority);
        $this->assertFalse($setting->rollover_on_weekends);
        $this->assertSame(45, $setting->default_estimated_minutes);
        $this->assertSame(60, $setting->trash_retention_days);
        $this->assertSame('07:30', $setting->daily_plan_reminder_time);
        $this->assertSame('21:45', $setting->daily_incomplete_report_time);
        $this->assertSame('compact', $setting->density_mode);
        $this->assertTrue($setting->sidebar_collapsed);
        $this->assertSame('kanban', $setting->default_view);

        $this->actingAs($user)
            ->patchJson(route('settings.sidebar.toggle'), ['collapsed' => false])
            ->assertOk()
            ->assertJson(['collapsed' => false]);
    }

    public function test_user_can_customize_branding_favicon_and_landing_route(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = User::factory()->create([
            'password' => 'StrongPass123',
        ]);

        // 1. Cập nhật trang mở đầu mặc định sau khi đăng nhập
        $this->actingAs($user)
            ->put(route('settings.appearance.update'), [
                'density_mode' => 'comfortable',
                'default_view' => 'list',
                'default_landing_route' => 'daily-plan.index',
            ])
            ->assertRedirect(route('settings.index', ['tab' => 'appearance']));

        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'StrongPass123',
        ])->assertRedirect(route('daily-plan.index'));

        // 2. Upload favicon + cập nhật tên thương hiệu, màu chủ đạo
        $favicon = UploadedFile::fake()->image('my-icon.png', 200, 200);
        $this->actingAs($user)
            ->put(route('settings.branding.update'), [
                'brand_name' => 'Work Pro',
                'site_title' => 'Work Pro | Quản lý công việc',
                'theme_color' => '#0F766E',
                'favicon' => $favicon,
            ])
            ->assertRedirect(route('settings.index', ['tab' => 'appearance']));

        Storage::disk('public')->assertExists('branding/favicon.png');
        Storage::disk('public')->assertExists('pwa/favicon-32x32.png');

        $this->get(route('pwa.manifest'))
            ->assertOk()
            ->assertJsonPath('short_name', 'Work Pro')
            ->assertJsonPath('theme_color', '#0F766E');

        // 3. Làm mới bộ nhớ đệm cá nhân
        $this->actingAs($user)
            ->post(route('settings.cache.clear'))
            ->assertRedirect(route('settings.index', ['tab' => 'appearance']));
    }
}
