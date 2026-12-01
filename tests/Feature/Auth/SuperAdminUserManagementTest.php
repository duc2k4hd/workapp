<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_email_can_access_and_see_user_management(): void
    {
        $regularUser = User::factory()->create([
            'email' => 'admin@workapp.id.vn',
        ]);
        $superAdmin = User::factory()->create([
            'email' => 'admin@workapp.ap.vn',
        ]);
        $target = User::factory()->create([
            'email' => 'member@workapp.id.vn',
        ]);

        // User thường không thấy menu và bị chặn 403 ở mọi endpoint quản lý user
        $this->actingAs($regularUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Quản Lý Tài Khoản');

        $this->actingAs($regularUser)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($regularUser)->post(route('admin.users.store'), [])->assertForbidden();
        $this->actingAs($regularUser)->put(route('admin.users.update', $target), [])->assertForbidden();
        $this->actingAs($regularUser)->patch(route('admin.users.password', $target), [])->assertForbidden();
        $this->actingAs($regularUser)->patch(route('admin.users.toggle-active', $target))->assertForbidden();
        $this->actingAs($regularUser)->delete(route('admin.users.sessions.destroy', $target))->assertForbidden();
        $this->actingAs($regularUser)->delete(route('admin.users.destroy', $target))->assertForbidden();

        // Đúng tài khoản admin@workapp.ap.vn mới thấy menu và truy cập được
        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Quản Lý Tài Khoản');

        $this->actingAs($superAdmin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('member@workapp.id.vn');
    }

    public function test_super_admin_can_create_edit_reset_password_lock_and_delete_users(): void
    {
        $superAdmin = User::factory()->create([
            'email' => 'admin@workapp.ap.vn',
            'password' => Hash::make('SuperPass!123'),
        ]);

        // 1. Tạo user mới
        $this->actingAs($superAdmin)
            ->post(route('admin.users.store'), [
                'name' => 'Nhân Sự Test',
                'email' => 'staff@workapp.ap.vn',
                'notification_email' => 'notify.staff@workapp.ap.vn',
                'password' => 'StrongPass!123',
                'password_confirmation' => 'StrongPass!123',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $created = User::query()->where('email', 'staff@workapp.ap.vn')->firstOrFail();
        $this->assertTrue($created->is_active);
        $this->assertNotNull($created->email_verified_at);

        // 2. Sửa thông tin user
        $this->actingAs($superAdmin)
            ->put(route('admin.users.update', $created), [
                'name' => 'Nhân Sự Đã Sửa',
                'email' => 'staff.updated@workapp.ap.vn',
                'notification_email' => 'notify2@workapp.ap.vn',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $created->refresh();
        $this->assertSame('Nhân Sự Đã Sửa', $created->name);
        $this->assertSame('staff.updated@workapp.ap.vn', $created->email);

        // 3. Đặt lại mật khẩu user
        $this->actingAs($superAdmin)
            ->patch(route('admin.users.password', $created), [
                'password' => 'NewSecretPass!999',
                'password_confirmation' => 'NewSecretPass!999',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('NewSecretPass!999', $created->fresh()->password));

        // 4. Khóa tài khoản -> không thể đăng nhập và nếu đang có phiên sẽ bị đẩy ra /login
        $this->actingAs($superAdmin)
            ->patch(route('admin.users.toggle-active', $created))
            ->assertRedirect();

        $this->assertFalse($created->fresh()->is_active);

        $this->actingAs($created->fresh())
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => 'staff.updated@workapp.ap.vn',
            'password' => 'NewSecretPass!999',
        ])->assertSessionHasErrors('email');

        // 5. Không thể tự khóa hoặc tự xóa chính mình
        $this->actingAs($superAdmin)
            ->patch(route('admin.users.toggle-active', $superAdmin))
            ->assertSessionHasErrors('user');

        $this->actingAs($superAdmin)
            ->delete(route('admin.users.destroy', $superAdmin))
            ->assertSessionHasErrors('user');

        // 6. Xóa tài khoản đã tạo cùng dữ liệu liên quan
        Task::query()->create(['user_id' => $created->id, 'title' => 'Việc của user bị xóa']);

        $this->actingAs($superAdmin)
            ->delete(route('admin.users.destroy', $created))
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
        $this->assertDatabaseMissing('tasks', ['user_id' => $created->id]);
    }
}
