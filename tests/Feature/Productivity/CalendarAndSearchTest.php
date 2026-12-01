<?php

declare(strict_types=1);

namespace Tests\Feature\Productivity;

use App\Enums\GoalHorizon;
use App\Enums\TaskPriority;
use App\Models\Goal;
use App\Models\Note;
use App\Models\Project;
use App\Models\SavedFilter;
use App\Models\Task;
use App\Models\User;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarAndSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_renders_modes_and_moves_task_without_altering_deadline(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $deadlineUtc = CarbonImmutable::parse('2026-12-20 17:00:00', DateTimeHelper::appTimezone())
            ->setTimezone('UTC');

        $task = Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Họp tổng kết dự án, bản nháp; A',
            'scheduled_date' => '2026-12-10',
            'deadline' => $deadlineUtc,
            'priority' => TaskPriority::P1,
        ]);

        foreach (['month', 'week', 'day', 'agenda'] as $mode) {
            $this->actingAs($user)
                ->get(route('calendar.index', ['mode' => $mode, 'date' => '2026-12-10']))
                ->assertOk()
                ->assertSee('Họp tổng kết dự án');
        }

        // Chuyển ngày trên lịch: chỉ đổi scheduled_date, deadline phải giữ nguyên.
        $this->actingAs($user)
            ->patchJson(route('calendar.tasks.move', $task), [
                'scheduled_date' => '2026-12-12',
            ])
            ->assertOk()
            ->assertJsonPath('scheduled_date', '2026-12-12');

        $task->refresh();
        $this->assertSame('2026-12-12', $task->scheduled_date?->toDateString());
        $this->assertSame($deadlineUtc->toIso8601String(), $task->deadline?->toIso8601String());

        // User khác không có quyền di chuyển task
        $this->actingAs($other)
            ->patchJson(route('calendar.tasks.move', $task), [
                'scheduled_date' => '2026-12-15',
            ])
            ->assertForbidden();
    }

    public function test_ics_export_generates_valid_rfc5545_calendar_file(): void
    {
        $user = User::factory()->create();

        Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Kiểm tra báo cáo, tài chính; Q4',
            'scheduled_date' => '2026-12-15',
            'scheduled_start_time' => '09:00:00',
            'scheduled_end_time' => '10:30:00',
        ]);

        $response = $this->actingAs($user)
            ->get(route('calendar.ics', ['from' => '2026-12-01', 'to' => '2026-12-31']));

        $response->assertOk();
        $this->assertStringContainsString('text/calendar', (string) $response->headers->get('Content-Type'));
        $content = $response->getContent();
        $this->assertStringContainsString('BEGIN:VCALENDAR', $content);
        $this->assertStringContainsString('BEGIN:VEVENT', $content);
        $this->assertStringContainsString('SUMMARY:Kiểm tra báo cáo\\, tài chính\\; Q4', $content);
        $this->assertStringContainsString('END:VCALENDAR', $content);
    }

    public function test_global_search_escapes_wildcards_and_saved_filters_enforce_ownership(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $project = Project::query()->create([
            'user_id' => $user->id,
            'name' => 'Dự án Alpha',
            'color' => '#2563EB',
        ]);

        $goal = Goal::query()->create([
            'user_id' => $user->id,
            'title' => 'Mục tiêu 100% doanh số',
            'horizon' => GoalHorizon::Monthly,
        ]);

        $percentTask = Task::query()->create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Hoàn thành 100% kiểm thử',
        ]);

        Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Công việc không liên quan',
        ]);

        Task::query()->create([
            'user_id' => $other->id,
            'title' => 'Dữ liệu 100% của người khác',
        ]);

        Note::query()->create([
            'user_id' => $user->id,
            'title' => 'Ghi chú 100%',
            'content' => 'Chi tiết nội dung cần nhớ',
        ]);

        // Tìm ký tự "%" không được khớp toàn bộ bảng như wildcard SQL
        $apiRes = $this->actingAs($user)
            ->getJson(route('search.api', ['q' => '100%']))
            ->assertOk();

        $taskTitles = collect($apiRes->json('tasks'))->pluck('title')->all();
        $this->assertSame([$percentTask->title], $taskTitles);
        $this->assertCount(1, $apiRes->json('goals'));
        $this->assertCount(1, $apiRes->json('notes'));
        $this->assertSame($goal->title, $apiRes->json('goals.0.title'));

        // Saved filters CRUD + ownership
        $this->actingAs($user)
            ->post(route('saved-filters.store'), [
                'name' => 'Việc P1 dự án Alpha',
                'criteria' => [
                    'scope' => 'all',
                    'priority' => 'P1',
                    'project_id' => (string) $project->id,
                ],
            ])
            ->assertRedirect();

        $filter = SavedFilter::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('P1', $filter->criteria['priority']);

        $this->actingAs($other)
            ->delete(route('saved-filters.destroy', $filter))
            ->assertForbidden();

        $this->actingAs($user)
            ->delete(route('saved-filters.destroy', $filter))
            ->assertRedirect();

        $this->assertDatabaseMissing('saved_filters', ['id' => $filter->id]);
    }
}
