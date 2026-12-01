<?php

declare(strict_types=1);

namespace Tests\Feature\Productivity;

use App\Models\Note;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NoteAndAttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_note_crud_pin_and_convert_to_task(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $project = Project::query()->create([
            'user_id' => $user->id,
            'name' => 'Học tập',
            'color' => '#2563EB',
        ]);

        $this->actingAs($user)
            ->post(route('notes.store'), [
                'title' => 'Ý tưởng tối ưu cache',
                'content' => 'Dùng query select cụ thể cột trước khi cache.',
                'note_date' => '2026-12-12',
                'project_id' => $project->id,
            ])
            ->assertRedirect();

        $note = Note::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->patch(route('notes.pin', $note))
            ->assertRedirect();
        $this->assertTrue($note->fresh()->is_pinned);

        $this->actingAs($other)
            ->post(route('notes.convert-task', $note))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('notes.convert-task', $note))
            ->assertRedirect();

        $note->refresh();
        $this->assertNotNull($note->task_id);
        $convertedTask = Task::query()->findOrFail($note->task_id);
        $this->assertSame('Ý tưởng tối ưu cache', $convertedTask->title);
        $this->assertSame($project->id, $convertedTask->project_id);
        $this->assertSame('2026-12-12', $convertedTask->scheduled_date?->toDateString());
    }

    public function test_attachment_upload_storage_separation_security_and_cleanup(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->create();
        $other = User::factory()->create();
        $task = Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Kiểm thử upload đính kèm',
        ]);

        // 1. Ảnh hợp lệ -> public disk
        $image = UploadedFile::fake()->image('mockup.png', 200, 200);
        $imgRes = $this->actingAs($user)
            ->postJson(route('attachments.store'), [
                'attachable_type' => 'task',
                'attachable_id' => $task->id,
                'file' => $image,
            ])
            ->assertCreated();

        $imgAttachment = TaskAttachment::query()->findOrFail($imgRes->json('attachment.id'));
        $this->assertSame('public', $imgAttachment->disk);
        Storage::disk('public')->assertExists($imgAttachment->path);

        // 2. Tài liệu txt -> private local disk & yêu cầu auth + chủ sở hữu mới tải được
        $doc = UploadedFile::fake()->createWithContent('spec.txt', 'Noi dung tai lieu nghiep vu');
        $docRes = $this->actingAs($user)
            ->postJson(route('attachments.store'), [
                'attachable_type' => 'task',
                'attachable_id' => $task->id,
                'file' => $doc,
            ])
            ->assertCreated();

        $docAttachment = TaskAttachment::query()->findOrFail($docRes->json('attachment.id'));
        $this->assertSame('local', $docAttachment->disk);
        Storage::disk('local')->assertExists($docAttachment->path);

        $this->actingAs($other)
            ->get(route('attachments.download', $docAttachment))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('attachments.download', $docAttachment))
            ->assertOk();

        // 3. Từ chối file thực thi / MIME nguy hiểm (.php)
        $phpFile = UploadedFile::fake()->createWithContent('evil.php', '<?php echo "hack"; ?>');
        $this->actingAs($user)
            ->postJson(route('attachments.store'), [
                'attachable_type' => 'task',
                'attachable_id' => $task->id,
                'file' => $phpFile,
            ])
            ->assertStatus(422);

        // 4. Soft delete giữ nguyên file vật lý; cleanup quá 30 ngày mới xóa vật lý
        $this->actingAs($user)
            ->deleteJson(route('attachments.destroy', $docAttachment))
            ->assertOk();

        $this->assertSoftDeleted('task_attachments', ['id' => $docAttachment->id]);
        Storage::disk('local')->assertExists($docAttachment->path);

        TaskAttachment::withTrashed()
            ->where('id', $docAttachment->id)
            ->update(['deleted_at' => now()->subDays(31)]);

        $this->artisan('workapp:cleanup-temp-files')
            ->assertSuccessful();

        Storage::disk('local')->assertMissing($docAttachment->path);
        $this->assertDatabaseMissing('task_attachments', ['id' => $docAttachment->id]);
    }
}
