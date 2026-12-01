<?php

declare(strict_types=1);

namespace Tests\Feature\Hardening;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupAndCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_backup_stores_outside_public_and_restores_data_and_attachments_safely(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = User::factory()->create([
            'password' => Hash::make('SecretPass!123'),
        ]);
        $user->getOrCreateSetting();

        $project = Project::query()->create([
            'user_id' => $user->id,
            'name' => 'Dự án Cần Bảo Toàn',
            'color' => '#2563EB',
        ]);

        $task = Task::query()->create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Công việc quan trọng cần backup',
            'status' => TaskStatus::InProgress,
        ]);

        // Đính kèm private file
        $doc = UploadedFile::fake()->createWithContent('hop-dong.txt', 'Tai lieu bao mat');
        $this->actingAs($user)
            ->postJson(route('attachments.store'), [
                'attachable_type' => 'task',
                'attachable_id' => $task->id,
                'file' => $doc,
            ])
            ->assertCreated();

        $attachment = TaskAttachment::query()->firstOrFail();

        // Tạo backup
        $this->actingAs($user)
            ->post(route('backups.store'))
            ->assertRedirect();

        $backupService = app(BackupService::class);
        $list = $backupService->listBackups();
        $this->assertCount(1, $list);
        $filename = $list[0]['filename'];

        // File backup lưu ở local private disk, KHÔNG tồn tại trong public disk
        Storage::disk('local')->assertExists('backups/'.$filename);
        Storage::disk('public')->assertMissing('backups/'.$filename);

        // Bảo mật download: unauthenticated -> redirect login; đã đăng nhập -> tải OK
        $this->post(route('logout'));
        $this->get(route('backups.download', $filename))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('backups.download', $filename))->assertOk();

        // Xóa dữ liệu và file hiện tại để giả lập mất dữ liệu
        Storage::disk('local')->delete($attachment->path);
        $task->forceDelete();
        $project->forceDelete();
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);

        // Restore sai mật khẩu bị chặn
        $this->actingAs($user)
            ->post(route('backups.restore', $filename), [
                'current_password' => 'WrongPass',
                'confirm_phrase' => 'KHOI PHUC',
            ])
            ->assertSessionHasErrors('current_password');

        // Restore đúng mật khẩu + cụm từ xác nhận -> khôi phục nguyên trạng
        $this->actingAs($user)
            ->post(route('backups.restore', $filename), [
                'current_password' => 'SecretPass!123',
                'confirm_phrase' => 'KHOI PHUC',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Dự án Cần Bảo Toàn']);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Công việc quan trọng cần backup']);
        Storage::disk('local')->assertExists($attachment->path);

        // Xóa backup
        $this->actingAs($user)
            ->delete(route('backups.destroy', $filename))
            ->assertRedirect();
        Storage::disk('local')->assertMissing('backups/'.$filename);
    }

    public function test_cleanup_trash_command_respects_retention_days_and_deletes_physical_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = User::factory()->create();
        $user->getOrCreateSetting()->update(['trash_retention_days' => 15]);

        $oldTask = Task::query()->create(['user_id' => $user->id, 'title' => 'Việc xóa quá 15 ngày']);
        $recentTask = Task::query()->create(['user_id' => $user->id, 'title' => 'Việc mới xóa hôm qua']);

        $doc = UploadedFile::fake()->createWithContent('old.txt', 'old content');
        $this->actingAs($user)
            ->postJson(route('attachments.store'), [
                'attachable_type' => 'task',
                'attachable_id' => $oldTask->id,
                'file' => $doc,
            ])
            ->assertCreated();
        $att = TaskAttachment::query()->firstOrFail();

        $oldTask->delete();
        $recentTask->delete();

        Task::onlyTrashed()->where('id', $oldTask->id)->update(['deleted_at' => now()->subDays(16)]);
        Task::onlyTrashed()->where('id', $recentTask->id)->update(['deleted_at' => now()->subDays(2)]);

        $this->artisan('workapp:cleanup-trash')->assertSuccessful();

        $this->assertDatabaseMissing('tasks', ['id' => $oldTask->id]);
        $this->assertDatabaseMissing('task_attachments', ['id' => $att->id]);
        Storage::disk('local')->assertMissing($att->path);

        // Việc mới xóa vẫn còn trong thùng rác
        $this->assertSoftDeleted('tasks', ['id' => $recentTask->id]);
    }
}
