<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\Enums\TaskStatus;
use App\Models\DailyPlan;
use App\Models\DailyPlanTask;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskRollover;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class ReportAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_formulas_distinct_counting_and_delayed_detection(): void
    {
        $user = User::factory()->create();
        $project = Project::query()->create([
            'user_id' => $user->id,
            'name' => 'Hệ thống Core',
            'color' => '#2563EB',
        ]);

        // Task A hoàn thành, xuất hiện trong 2 ngày kế hoạch trong cùng tuần (07/12 và 08/12) -> distinct chỉ tính 1
        $taskA = Task::query()->create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Tối ưu báo cáo',
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-12-08',
            'completed_at' => now(),
        ]);

        // Task B bị hủy -> loại khỏi mẫu số tỷ lệ hoàn thành
        $taskB = Task::query()->create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Việc đã hủy',
            'status' => TaskStatus::Cancelled,
            'scheduled_date' => '2026-12-08',
        ]);

        // Task C bị trì hoãn 5 ngày với 3 lần rollover
        $taskC = Task::query()->create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Tác vụ hay dời lịch',
            'status' => TaskStatus::Pending,
            'original_scheduled_date' => '2026-12-03',
            'scheduled_date' => '2026-12-08',
            'rollover_count' => 3,
        ]);

        TaskRollover::query()->create([
            'user_id' => $user->id,
            'task_id' => $taskC->id,
            'from_date' => '2026-12-07',
            'to_date' => '2026-12-08',
            'trigger_type' => 'auto',
        ]);

        $plan1 = DailyPlan::query()->create(['user_id' => $user->id, 'planned_date' => '2026-12-07']);
        $plan2 = DailyPlan::query()->create(['user_id' => $user->id, 'planned_date' => '2026-12-08']);

        DailyPlanTask::query()->create(['daily_plan_id' => $plan1->id, 'task_id' => $taskA->id, 'end_of_day_status' => 'pending']);
        DailyPlanTask::query()->create(['daily_plan_id' => $plan2->id, 'task_id' => $taskA->id, 'end_of_day_status' => 'completed']);
        DailyPlanTask::query()->create(['daily_plan_id' => $plan2->id, 'task_id' => $taskB->id, 'end_of_day_status' => 'cancelled']);
        DailyPlanTask::query()->create(['daily_plan_id' => $plan2->id, 'task_id' => $taskC->id, 'end_of_day_status' => 'pending']);

        $service = app(ReportService::class);
        $report = $service->buildReport($user, [
            'period' => 'week',
            'date' => '2026-12-08',
        ]);

        // Distinct: 3 task (A completed, C incomplete, B cancelled) => valid_total = 2, rate = 50.0%
        $this->assertSame(3, $report['current']['unique_tasks']['total']);
        $this->assertSame(1, $report['current']['unique_tasks']['completed']);
        $this->assertSame(1, $report['current']['unique_tasks']['cancelled']);
        $this->assertSame(2, $report['current']['unique_tasks']['valid_total']);
        $this->assertSame(50.0, $report['current']['unique_tasks']['completion_rate']);

        // Snapshot kế hoạch: 4 lượt xuất hiện (A x2, B x1, C x1) => valid = 3 (A pending, A completed, C pending) => 1/3 = 33.3%
        $this->assertSame(4, $report['current']['daily_plan_snapshot']['appearances']);
        $this->assertSame(33.3, $report['current']['daily_plan_snapshot']['completion_rate']);

        // Trì hoãn: rollover_count (3) tách biệt delayed_days (5)
        $this->assertCount(1, $report['delayed_tasks']);
        $this->assertSame(3, $report['delayed_tasks'][0]['rollover_count']);
        $this->assertSame(5, $report['delayed_tasks'][0]['delayed_days']);

        // Ngày chỉ có task cancelled hoặc không có task => completion_rate = null
        $emptyReport = $service->buildReport($user, [
            'period' => 'day',
            'date' => '2026-12-25',
        ]);
        $this->assertNull($emptyReport['current']['unique_tasks']['completion_rate']);

        $this->actingAs($user)
            ->get(route('reports.index', ['period' => 'day', 'date' => '2026-12-25']))
            ->assertOk()
            ->assertSee('Chưa có dữ liệu');
    }

    public function test_exports_csv_xlsx_and_json_safely_with_vietnamese_utf8(): void
    {
        $user = User::factory()->create();

        // Chứa công thức độc hại để test CSV injection protection
        Task::query()->create([
            'user_id' => $user->id,
            'title' => '=SUM(1+1) Báo cáo tiếng Việt',
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-12-08',
        ]);

        // 1. CSV UTF-8 BOM + chống CSV injection
        $csvRes = $this->actingAs($user)
            ->get(route('reports.export', [
                'format' => 'csv',
                'period' => 'week',
                'date' => '2026-12-08',
            ]))
            ->assertOk();

        $csvBody = $csvRes->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvBody);
        $this->assertStringContainsString("'=SUM(1+1) Báo cáo tiếng Việt", $csvBody);

        // 2. JSON export
        $jsonRes = $this->actingAs($user)
            ->get(route('reports.export', [
                'format' => 'json',
                'period' => 'week',
                'date' => '2026-12-08',
            ]))
            ->assertOk();

        $decoded = json_decode($jsonRes->getContent(), true);
        $this->assertIsArray($decoded);
        $this->assertSame(1, $decoded['unique_tasks']['completed']);
        $this->assertSame('=SUM(1+1) Báo cáo tiếng Việt', $decoded['tasks'][0]['title']);

        // 3. XLSX export (OOXML hợp lệ mở được qua ZipArchive)
        $xlsxRes = $this->actingAs($user)
            ->get(route('reports.export', [
                'format' => 'xlsx',
                'period' => 'week',
                'date' => '2026-12-08',
            ]))
            ->assertOk();

        $tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        file_put_contents($tmp, $xlsxRes->getContent());
        $zip = new ZipArchive;
        $opened = $zip->open($tmp);
        $this->assertTrue($opened === true);
        $sheet2 = $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertIsString($sheet2);
        $xml = simplexml_load_string($sheet2);
        $this->assertNotFalse($xml);
        $cellText = (string) $xml->sheetData->row[1]->c[1]->is->t;
        $this->assertSame("'=SUM(1+1) Báo cáo tiếng Việt", $cellText);
    }
}
