<?php

declare(strict_types=1);

namespace Tests\Feature\Productivity;

use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Services\TimeTrackingService;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TimeTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_timer_lifecycle_single_active_session_and_task_actual_minutes(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $task = Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Tối ưu truy vấn SQL',
        ]);

        // Bắt đầu phiên #1
        $this->actingAs($user)
            ->postJson(route('time-entries.start'), [
                'task_id' => $task->id,
                'mode' => 'timer',
            ])
            ->assertCreated();

        $entry = TimeEntry::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertTrue($entry->isRunning());

        // Không được mở song song phiên #2 nếu stop_previous = false
        $this->actingAs($user)
            ->postJson(route('time-entries.start'), [
                'task_id' => $task->id,
                'mode' => 'timer',
            ])
            ->assertStatus(422);

        // Giả lập đã chạy được 900 giây (15 phút) rồi pause -> resume -> stop
        $entry->update(['started_at' => now()->subSeconds(900)]);

        $this->actingAs($user)
            ->post(route('time-entries.pause', $entry))
            ->assertRedirect();

        $entry->refresh();
        $this->assertFalse($entry->isRunning());
        $this->assertGreaterThanOrEqual(900, $entry->accumulated_seconds);

        $this->actingAs($user)
            ->post(route('time-entries.resume', $entry))
            ->assertRedirect();

        $entry->refresh();
        $this->assertTrue($entry->isRunning());

        // Người khác không được pause/stop
        $this->actingAs($other)
            ->post(route('time-entries.stop', $entry))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('time-entries.stop', $entry), ['note' => 'Hoàn tất batch 1'])
            ->assertRedirect();

        $entry->refresh();
        $task->refresh();
        $this->assertNotNull($entry->ended_at);
        $this->assertGreaterThanOrEqual(900, $entry->duration_seconds);
        $this->assertGreaterThanOrEqual(15, $task->actual_minutes);
    }

    public function test_manual_entry_validation_and_recalculation(): void
    {
        $user = User::factory()->create();
        $task = Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Viết tài liệu API',
        ]);

        // Giờ kết thúc <= giờ bắt đầu phải bị từ chối
        $this->actingAs($user)
            ->post(route('time-entries.manual'), [
                'task_id' => $task->id,
                'started_at' => '2026-12-10T10:00',
                'ended_at' => '2026-12-10T09:30',
            ])
            ->assertSessionHasErrors('ended_at');

        // Tạo thủ công 45 phút
        $this->actingAs($user)
            ->post(route('time-entries.manual'), [
                'task_id' => $task->id,
                'started_at' => '2026-12-10T09:00',
                'ended_at' => '2026-12-10T09:45',
                'note' => 'Manual log',
            ])
            ->assertRedirect();

        $entry = TimeEntry::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(2700, $entry->duration_seconds);
        $this->assertSame(45, $task->fresh()->actual_minutes);

        // Xóa log thời gian thì actual_minutes phải tính lại về 0
        $this->actingAs($user)
            ->delete(route('time-entries.destroy', $entry))
            ->assertRedirect();

        $this->assertSame(0, $task->fresh()->actual_minutes);
    }

    public function test_midnight_crossing_session_splits_accurately_in_app_timezone(): void
    {
        $user = User::factory()->create();
        $service = app(TimeTrackingService::class);

        $tz = DateTimeHelper::appTimezone();
        $startApp = CarbonImmutable::parse('2026-12-10 23:30:00', $tz);
        $endApp = CarbonImmutable::parse('2026-12-11 01:00:00', $tz);

        $entry = TimeEntry::query()->create([
            'user_id' => $user->id,
            'mode' => 'manual',
            'started_at' => $startApp->setTimezone('UTC'),
            'ended_at' => $endApp->setTimezone('UTC'),
            'accumulated_seconds' => 5400,
            'duration_seconds' => 5400,
        ]);

        $split = $service->splitDurationByDate($entry);
        $this->assertSame([
            '2026-12-10' => 1800,
            '2026-12-11' => 3600,
        ], $split);

        $totals = $service->dailyTotalsInRange($user, '2026-12-10', '2026-12-11');
        $this->assertSame([
            '2026-12-10' => 1800,
            '2026-12-11' => 3600,
        ], $totals);

        // Kiểm tra stopPrevious=true khi gọi service trực tiếp
        $a = $service->start($user, null, 'timer');
        $b = $service->start($user, null, 'pomodoro', 25, true);
        $this->assertNotNull($a->fresh()->ended_at);
        $this->assertNull($b->fresh()->ended_at);

        $this->expectException(ValidationException::class);
        $service->start($user, null, 'timer', null, false);
    }
}
