<?php

declare(strict_types=1);

namespace Tests\Feature\Projects;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_completing_or_deleting_project_does_not_overwrite_or_delete_tasks(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('projects.store'), [
            'name' => 'Dự án Work App',
            'color' => '#2563EB',
            'status' => ProjectStatus::InProgress->value,
        ])->assertRedirect();

        $project = Project::query()->where('name', 'Dự án Work App')->firstOrFail();
        $task = Task::factory()->create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'status' => TaskStatus::Pending,
        ]);

        $this->actingAs($user)->put(route('projects.update', $project), [
            'name' => 'Dự án Work App',
            'status' => ProjectStatus::Completed->value,
        ])->assertRedirect();

        $this->assertSame(ProjectStatus::Completed, $project->fresh()->status);
        $this->assertSame(TaskStatus::Pending, $task->fresh()->status);

        $this->actingAs($user)->delete(route('projects.destroy', $project))->assertRedirect(route('projects.index'));
        $this->assertSoftDeleted($project);
        $this->assertNotSoftDeleted($task);

        $this->actingAs($user)->post(route('trash.projects.restore', $project->id))->assertRedirect();
        $this->assertNotSoftDeleted($project);
    }

    public function test_other_user_cannot_access_or_modify_project(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)->get(route('projects.show', $project))->assertForbidden();
        $this->actingAs($other)->put(route('projects.update', $project), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($other)->delete(route('projects.destroy', $project))->assertForbidden();
    }
}
