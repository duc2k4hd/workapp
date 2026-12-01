<?php

declare(strict_types=1);

namespace Tests\Feature\Tasks;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_task_and_changing_scheduled_date_does_not_alter_deadline(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $tag = Tag::factory()->create(['user_id' => $user->id, 'name' => 'Gấp']);

        $response = $this->actingAs($user)->postJson(route('tasks.store'), [
            'title' => 'Viết tài liệu API',
            'project_id' => $project->id,
            'priority' => TaskPriority::P2->value,
            'scheduled_date' => '2026-12-01',
            'deadline' => '2026-12-10T17:00',
            'tag_ids' => [$tag->id],
        ]);

        $response->assertCreated();
        $taskId = $response->json('task.id');

        $task = Task::query()->findOrFail($taskId);
        $this->assertSame('2026-12-01', $task->original_scheduled_date?->toDateString());
        $originalDeadline = $task->deadline?->toIso8601String();

        $this->actingAs($user)->putJson(route('tasks.update', $task), [
            'scheduled_date' => '2026-12-05',
        ])->assertOk();

        $task->refresh();
        $this->assertSame('2026-12-05', $task->scheduled_date?->toDateString());
        $this->assertSame('2026-12-01', $task->original_scheduled_date?->toDateString());
        $this->assertSame($originalDeadline, $task->deadline?->toIso8601String());
    }

    public function test_completing_parent_with_incomplete_children_requires_confirmation_and_reopening_preserves_checklists(): void
    {
        $user = User::factory()->create();
        $parent = Task::factory()->create(['user_id' => $user->id]);
        $doneItem = $parent->checklists()->create(['content' => 'Bước 1', 'is_completed' => true, 'sort_order' => 0]);
        $pendingItem = $parent->checklists()->create(['content' => 'Bước 2', 'is_completed' => false, 'sort_order' => 1]);
        $subtask = Task::factory()->create(['user_id' => $user->id, 'parent_id' => $parent->id, 'status' => TaskStatus::Pending]);

        $this->actingAs($user)
            ->postJson(route('tasks.complete', $parent))
            ->assertStatus(409)
            ->assertJson([
                'requires_confirmation' => true,
                'incomplete_checklists' => 1,
                'incomplete_subtasks' => 1,
            ]);

        $parent->refresh();
        $this->assertSame(TaskStatus::Pending, $parent->status);

        $this->actingAs($user)
            ->postJson(route('tasks.complete', $parent), ['confirm_incomplete_children' => true])
            ->assertOk();

        $parent->refresh();
        $this->assertSame(TaskStatus::Completed, $parent->status);
        $this->assertFalse($pendingItem->fresh()->is_completed);
        $this->assertSame(TaskStatus::Pending, $subtask->fresh()->status);

        $this->actingAs($user)
            ->postJson(route('tasks.reopen', $parent))
            ->assertOk();

        $this->assertSame(TaskStatus::Pending, $parent->fresh()->status);
        $this->assertTrue($doneItem->fresh()->is_completed);
    }

    public function test_subtask_prevents_parent_child_cycles(): void
    {
        $user = User::factory()->create();
        $taskA = Task::factory()->create(['user_id' => $user->id, 'title' => 'A']);
        $taskB = Task::factory()->create(['user_id' => $user->id, 'title' => 'B', 'parent_id' => $taskA->id]);

        $this->actingAs($user)
            ->putJson(route('tasks.update', $taskA), ['parent_id' => $taskA->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('parent_id');

        $this->actingAs($user)
            ->putJson(route('tasks.update', $taskA), ['parent_id' => $taskB->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('parent_id');
    }

    public function test_optimistic_conflict_detection_returns_409_when_expected_updated_at_is_stale(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        $staleTimestamp = $task->updated_at->subMinute()->toIso8601String();

        $this->actingAs($user)
            ->putJson(route('tasks.update', $task), [
                'title' => 'Cập nhật cũ',
                'expected_updated_at' => $staleTimestamp,
            ])
            ->assertStatus(409);

        $this->assertNotSame('Cập nhật cũ', $task->fresh()->title);
    }

    public function test_duplicate_pin_archive_reorder_bulk_and_trash_restore_work(): void
    {
        $user = User::factory()->create();
        $t1 = Task::factory()->create(['user_id' => $user->id, 'title' => 'Việc 1']);
        $t1->checklists()->create(['content' => 'Mục 1', 'is_completed' => true]);
        $t2 = Task::factory()->create(['user_id' => $user->id, 'title' => 'Việc 2']);

        $dupRes = $this->actingAs($user)
            ->postJson(route('tasks.duplicate', $t1))
            ->assertCreated();
        $dupId = $dupRes->json('task.id');
        $dup = Task::query()->findOrFail($dupId);
        $this->assertFalse($dup->checklists()->firstOrFail()->is_completed);

        $this->actingAs($user)->postJson(route('tasks.pin', $t1))->assertOk()->assertJson(['is_pinned' => true]);
        $this->actingAs($user)->postJson(route('tasks.archive', $t1))->assertOk();
        $this->assertNotNull($t1->fresh()->archived_at);
        $this->actingAs($user)->postJson(route('tasks.unarchive', $t1))->assertOk();
        $this->assertNull($t1->fresh()->archived_at);

        $this->actingAs($user)->patchJson(route('tasks.reorder'), ['task_ids' => [$t2->id, $t1->id]])->assertOk();
        $this->assertSame(0, $t2->fresh()->sort_order);
        $this->assertSame(1, $t1->fresh()->sort_order);

        $this->actingAs($user)->postJson(route('tasks.bulk'), [
            'task_ids' => [$t1->id, $t2->id],
            'action' => 'delete',
        ])->assertOk();

        $this->assertSoftDeleted($t1);
        $this->assertSoftDeleted($t2);

        $this->actingAs($user)->post(route('trash.tasks.restore', $t1->id))->assertRedirect();
        $this->assertNotSoftDeleted($t1);

        $this->actingAs($user)->delete(route('trash.tasks.force-delete', $t2->id))->assertRedirect();
        $this->assertDatabaseMissing('tasks', ['id' => $t2->id]);
    }

    public function test_task_views_and_ownership_protection(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $otherProject = Project::factory()->create(['user_id' => $other->id]);
        $ownerTask = Task::factory()->create(['user_id' => $owner->id, 'title' => 'Việc riêng']);

        $this->actingAs($other)->getJson(route('tasks.show', $ownerTask))->assertForbidden();
        $this->actingAs($other)->putJson(route('tasks.update', $ownerTask), ['title' => 'Hack'])->assertForbidden();
        $this->actingAs($other)->deleteJson(route('tasks.destroy', $ownerTask))->assertForbidden();

        $this->actingAs($owner)
            ->postJson(route('tasks.store'), [
                'title' => 'Gán dự án người khác',
                'project_id' => $otherProject->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('project_id');

        $this->actingAs($owner)->get(route('tasks.index', ['view' => 'list']))->assertOk()->assertSee('Việc riêng');
        $this->actingAs($owner)->get(route('tasks.index', ['view' => 'kanban']))->assertOk()->assertSee('Việc riêng');
        $this->actingAs($owner)->get(route('tasks.index', ['view' => 'compact']))->assertOk()->assertSee('Việc riêng');
    }
}
