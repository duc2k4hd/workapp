<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\Enums\GoalHorizon;
use App\Enums\GoalProgressMode;
use App\Enums\GoalStatus;
use App\Models\Goal;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardWidgetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_productivity_widgets_and_persists_customization(): void
    {
        $user = User::factory()->create();

        Goal::query()->create([
            'user_id' => $user->id,
            'title' => 'Đạt 95% hiệu suất Q4',
            'horizon' => GoalHorizon::Quarterly,
            'status' => GoalStatus::Active,
            'progress_mode' => GoalProgressMode::Manual,
            'manual_progress' => 60,
        ]);

        $nowApp = DateTimeHelper::nowInApp();
        TimeEntry::query()->create([
            'user_id' => $user->id,
            'mode' => 'manual',
            'started_at' => CarbonImmutable::parse($nowApp->toDateString().' 09:00:00', DateTimeHelper::appTimezone())->setTimezone('UTC'),
            'ended_at' => CarbonImmutable::parse($nowApp->toDateString().' 10:30:00', DateTimeHelper::appTimezone())->setTimezone('UTC'),
            'accumulated_seconds' => 5400,
            'duration_seconds' => 5400,
        ]);

        // Mặc định hiển thị đủ widget tuần/tháng/mục tiêu/thời gian
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tiến độ tuần này')
            ->assertSee('Tiến độ tháng này')
            ->assertSee('1g 30p hôm nay')
            ->assertSee('Đạt 95% hiệu suất Q4');

        // Ẩn widget goals và monthly_progress
        $this->actingAs($user)
            ->post(route('dashboard.widgets'), [
                'widgets' => [
                    'weekly_progress' => '1',
                    'time_tracking' => '1',
                    'high_priority' => '1',
                    'overdue' => '1',
                    'repeated_delayed' => '1',
                ],
            ])
            ->assertRedirect();

        $setting = $user->fresh()->getOrCreateSetting();
        $this->assertFalse($setting->dashboard_widgets['monthly_progress']);
        $this->assertFalse($setting->dashboard_widgets['goals']);
        $this->assertTrue($setting->dashboard_widgets['weekly_progress']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tiến độ tuần này')
            ->assertDontSee('Đạt 95% hiệu suất Q4');
    }
}
