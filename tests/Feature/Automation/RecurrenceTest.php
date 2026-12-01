<?php

declare(strict_types=1);

namespace Tests\Feature\Automation;

use App\Enums\RecurrenceFrequency;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Services\RecurrenceService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecurrenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_weekdays_weekly_and_no_duplicate_generation(): void
    {
        $user = User::factory()->create();
        $service = app(RecurrenceService::class);

        $daily = $service->createRule($user, [
            'title' => 'Kiểm tra email sáng',
            'frequency' => RecurrenceFrequency::Daily->value,
            'start_date' => '2026-12-01',
        ]);

        $weekdays = $service->createRule($user, [
            'title' => 'Standup ngày làm việc',
            'frequency' => RecurrenceFrequency::Weekdays->value,
            'start_date' => '2026-12-01',
        ]);

        // Thứ 3 01/12: cả 2 đều sinh; chạy lại lần 2 không sinh trùng
        $this->artisan('workapp:generate-recurring-tasks', ['--date' => '2026-12-01'])->assertExitCode(0);
        $this->artisan('workapp:generate-recurring-tasks', ['--date' => '2026-12-01'])->assertExitCode(0);

        $this->assertSame(1, Task::query()->where('recurring_rule_id', $daily->id)->count());
        $this->assertSame(1, Task::query()->where('recurring_rule_id', $weekdays->id)->count());

        // Chủ nhật 06/12: daily sinh, weekdays KHÔNG sinh
        $this->artisan('workapp:generate-recurring-tasks', ['--date' => '2026-12-06'])->assertExitCode(0);
        $this->assertSame(2, Task::query()->where('recurring_rule_id', $daily->id)->count());
        $this->assertSame(1, Task::query()->where('recurring_rule_id', $weekdays->id)->count());
    }

    public function test_monthly_31st_policies_and_leap_year_handling(): void
    {
        $user = User::factory()->create();
        $service = app(RecurrenceService::class);

        $skipRule = $service->createRule($user, [
            'title' => 'Ngày 31 bỏ qua tháng thiếu',
            'frequency' => RecurrenceFrequency::Monthly->value,
            'day_of_month' => 31,
            'month_end_policy' => 'skip',
            'start_date' => '2027-01-31',
        ]);

        $lastDayRule = $service->createRule($user, [
            'title' => 'Ngày 31 chuyển về cuối tháng',
            'frequency' => RecurrenceFrequency::Monthly->value,
            'day_of_month' => 31,
            'month_end_policy' => 'last_day',
            'start_date' => '2027-01-31',
        ]);

        $leapRule = $service->createRule($user, [
            'title' => 'Kỷ niệm 29/02',
            'frequency' => RecurrenceFrequency::Yearly->value,
            'month_of_year' => 2,
            'day_of_month' => 29,
            'month_end_policy' => 'skip',
            'start_date' => '2024-02-29',
        ]);

        // Tháng 2/2027 (28 ngày)
        $feb28 = CarbonImmutable::parse('2027-02-28');
        $this->assertNull($service->generateForDate($skipRule, $feb28));
        $this->assertNotNull($service->generateForDate($lastDayRule, $feb28));

        // 29/02: năm 2027 bỏ qua, năm nhuận 2028 khớp 29/02
        $this->assertFalse($service->matchesDate($leapRule, CarbonImmutable::parse('2027-02-28')));
        $this->assertTrue($service->matchesDate($leapRule, CarbonImmutable::parse('2028-02-29')));
    }

    public function test_max_occurrences_pause_skip_if_previous_incomplete_and_edit_preserves_completed(): void
    {
        $user = User::factory()->create();
        $service = app(RecurrenceService::class);

        $rule = $service->createRule($user, [
            'title' => 'Việc giới hạn 2 lần',
            'frequency' => RecurrenceFrequency::Daily->value,
            'start_date' => '2026-12-01',
            'max_occurrences' => 2,
            'skip_if_previous_incomplete' => true,
        ]);

        $t1 = $service->generateForDate($rule, CarbonImmutable::parse('2026-12-01'));
        $this->assertNotNull($t1);

        // Ngày 02/12: t1 chưa xong -> skip_if_previous_incomplete = true -> bỏ qua
        $this->assertNull($service->generateForDate($rule, CarbonImmutable::parse('2026-12-02')));

        // Hoàn thành t1 -> sinh lần 2 vào ngày 03/12
        $t1->update(['status' => TaskStatus::Completed, 'completed_at' => now()]);
        $t2 = $service->generateForDate($rule, CarbonImmutable::parse('2026-12-03'));
        $this->assertNotNull($t2);

        // Đạt max_occurrences = 2 -> ngày 04/12 không sinh nữa
        $t2->update(['status' => TaskStatus::Completed, 'completed_at' => now()]);
        $this->assertNull($service->generateForDate($rule, CarbonImmutable::parse('2026-12-04')));

        // Tạo task chưa xong tương lai và kiểm tra updateRule không ghi đè task đã completed
        $rule2 = $service->createRule($user, [
            'title' => 'Tên cũ',
            'frequency' => RecurrenceFrequency::Daily->value,
            'start_date' => '2026-12-01',
        ]);
        $doneInstance = $service->generateForDate($rule2, CarbonImmutable::parse('2026-12-01'));
        $doneInstance->update(['status' => TaskStatus::Completed, 'completed_at' => now()]);
        $futureInstance = $service->generateForDate($rule2, CarbonImmutable::parse('2026-12-05'));

        $service->updateRule($rule2, ['title' => 'Tên mới'], 'from_now', CarbonImmutable::parse('2026-12-02'));

        $this->assertSame('Tên cũ', $doneInstance->fresh()->title);
        $this->assertSame('Tên mới', $futureInstance->fresh()->title);

        // Pause & Resume qua Controller
        $this->actingAs($user)->patch(route('recurring-tasks.toggle-pause', $rule2))->assertRedirect();
        $this->assertTrue($rule2->fresh()->is_paused);
        $this->assertNull($service->generateForDate($rule2->fresh(), CarbonImmutable::parse('2026-12-06')));
    }
}
