<?php

declare(strict_types=1);

namespace Tests\Feature\Tasks;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChecklistTest extends TestCase
{
    use RefreshDatabase;

    public function test_checklist_crud_toggle_suggestion_and_convert_to_subtask(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);

        $res = $this->actingAs($user)
            ->postJson(route('tasks.checklists.store', $task), ['content' => 'Bước kiểm tra A'])
            ->assertCreated();

        $itemId = $res->json('item.id');

        $this->actingAs($user)
            ->putJson(route('checklists.update', $itemId), ['content' => 'Bước kiểm tra A+'])
            ->assertOk()
            ->assertJsonPath('item.content', 'Bước kiểm tra A+');

        $this->actingAs($user)
            ->postJson(route('checklists.toggle', $itemId))
            ->assertOk()
            ->assertJson([
                'all_completed' => true,
                'suggest_complete_parent' => true,
                'auto_completed_parent' => false,
            ]);

        $this->assertSame(TaskStatus::Pending, $task->fresh()->status);

        $item2 = $task->checklists()->create(['content' => 'Tách thành subtask', 'sort_order' => 1]);
        $this->actingAs($user)
            ->postJson(route('checklists.convert-subtask', $item2->id))
            ->assertCreated()
            ->assertJsonPath('subtask.title', 'Tách thành subtask');

        $this->assertDatabaseMissing('task_checklists', ['id' => $item2->id]);
        $this->assertDatabaseHas('tasks', [
            'parent_id' => $task->id,
            'title' => 'Tách thành subtask',
        ]);

        $this->actingAs($user)->deleteJson(route('checklists.destroy', $itemId))->assertOk();
        $this->assertDatabaseMissing('task_checklists', ['id' => $itemId]);
    }

    public function test_auto_complete_parent_when_setting_enabled(): void
    {
        $user = User::factory()->create();
        $setting = $user->getOrCreateSetting();
        $setting->update(['auto_complete_parent' => true]);

        $task = Task::factory()->create(['user_id' => $user->id]);
        $item = $task->checklists()->create(['content' => 'Mục duy nhất']);

        $this->actingAs($user)
            ->postJson(route('checklists.toggle', $item->id))
            ->assertOk()
            ->assertJson([
                'all_completed' => true,
                'auto_completed_parent' => true,
            ]);

        $this->assertSame(TaskStatus::Completed, $task->fresh()->status);
    }
}
