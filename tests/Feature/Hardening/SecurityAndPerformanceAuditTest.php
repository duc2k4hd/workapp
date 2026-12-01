<?php

declare(strict_types=1);

namespace Tests\Feature\Hardening;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\User;
use App\Notifications\WorkAppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SecurityAndPerformanceAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_large_dataset_10000_tasks_and_100_projects_loads_fast_with_bounded_queries(): void
    {
        $user = User::factory()->create();
        $now = now()->toDateTimeString();

        // Bulk insert 100 projects
        $projectRows = [];
        for ($p = 1; $p <= 100; $p++) {
            $projectRows[] = [
                'user_id' => $user->id,
                'name' => "Dự án quy mô #{$p}",
                'color' => '#2563EB',
                'status' => 'active',
                'sort_order' => $p,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('projects')->insert($projectRows);
        $projectIds = DB::table('projects')->where('user_id', $user->id)->pluck('id')->all();

        // Bulk insert 10.000 tasks theo từng chunk 500
        $today = now('Asia/Ho_Chi_Minh')->toDateString();
        for ($batch = 0; $batch < 20; $batch++) {
            $rows = [];
            for ($i = 1; $i <= 500; $i++) {
                $idx = ($batch * 500) + $i;
                $rows[] = [
                    'user_id' => $user->id,
                    'project_id' => $projectIds[$idx % 100],
                    'title' => "Công việc benchmark #{$idx}",
                    'status' => $idx % 3 === 0 ? TaskStatus::Completed->value : TaskStatus::Pending->value,
                    'priority' => TaskPriority::P3->value,
                    'scheduled_date' => $idx <= 20 ? $today : null,
                    'auto_rollover' => true,
                    'rollover_count' => 0,
                    'is_pinned' => false,
                    'sort_order' => $idx,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('tasks')->insert($rows);
        }

        $this->assertSame(10000, DB::table('tasks')->where('user_id', $user->id)->count());

        DB::enableQueryLog();
        $start = microtime(true);

        $this->actingAs($user)->get(route('tasks.index'))->assertOk();
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->actingAs($user)->getJson(route('search.api', ['q' => 'benchmark #999']))->assertOk();

        $elapsedMs = (microtime(true) - $start) * 1000;
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Chắc chắn không có N+1 query (3 màn hình lớn cộng lại phải dưới 60 queries) và thời gian xử lý < 5000ms
        $this->assertLessThan(60, $queryCount, "Phát hiện quá nhiều query ({$queryCount}) trên dữ liệu 10.000 tasks.");
        $this->assertLessThan(5000, $elapsedMs, "Thời gian xử lý 3 trang với 10.000 tasks quá chậm ({$elapsedMs}ms).");
    }

    public function test_xss_escaping_and_mass_assignment_protection(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        // XSS payload trong tiêu đề task phải được escape an toàn khi render Blade
        $xssPayload = '<script>window.__xss=1</script>';
        $this->actingAs($user)
            ->post(route('tasks.store'), [
                'title' => $xssPayload,
                // Cố tình truyền user_id giả mạo qua mass assignment
                'user_id' => $other->id,
                'rollover_count' => 999,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'title' => $xssPayload,
            'rollover_count' => 0,
        ]);

        $this->actingAs($user)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertDontSee($xssPayload, false)
            ->assertSee('&lt;script&gt;window.__xss=1&lt;/script&gt;', false);
    }

    public function test_shell_cache_invalidation_and_bulk_mark_all_notifications_read(): void
    {
        $user = User::factory()->create();

        // Cache shell ban đầu chưa có dự án mới
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Dự Án Tối Ưu Cache');

        // Tạo dự án mới -> ProjectService phải xóa cache ngay lập tức
        $this->actingAs($user)
            ->post(route('projects.store'), [
                'name' => 'Dự Án Tối Ưu Cache',
                'color' => '#2563EB',
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dự Án Tối Ưu Cache');

        // Tạo 5 thông báo in-app và kiểm tra markAllRead cập nhật bằng 1 câu SQL bulk
        for ($i = 1; $i <= 5; $i++) {
            $user->notify(new WorkAppNotification(
                'system_test',
                "Thông báo #{$i}",
                'Nội dung test',
                '/'
            ));
        }
        Cache::forget("workapp:unread_notifications:{$user->id}");

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();
        $this->assertSame(5, $user->unreadNotifications()->count());

        DB::enableQueryLog();
        $this->actingAs($user)
            ->post(route('notifications.mark-all-read'))
            ->assertRedirect();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame(0, $user->unreadNotifications()->count());
        // Chắc chắn không lặp từng model notification mà update hàng loạt
        $updateQueries = array_filter($queries, static fn (array $q): bool => str_contains(strtolower($q['query']), 'update "notifications"') || str_contains(strtolower($q['query']), 'update `notifications`'));
        $this->assertCount(1, $updateQueries);
    }
}
