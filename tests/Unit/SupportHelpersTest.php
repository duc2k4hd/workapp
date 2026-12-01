<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Support\DateTimeHelper;
use App\Support\PageTitle;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class SupportHelpersTest extends TestCase
{
    public function test_page_title_formats_main_and_sub_pages_correctly(): void
    {
        $this->assertSame(
            'Quản Lý Công Việc Hàng Ngày Chi Tiết & Tiện Lợi | Work App',
            PageTitle::make()
        );

        $this->assertSame(
            'Quản Lý Công Việc Hàng Ngày Chi Tiết & Tiện Lợi | Work App',
            PageTitle::make('   ')
        );

        $this->assertSame(
            'Cài Đặt Hệ Thống | Work App',
            PageTitle::make('Cài Đặt Hệ Thống')
        );
    }

    public function test_datetime_helper_converts_utc_to_ho_chi_minh_timezone(): void
    {
        $utc = CarbonImmutable::parse('2026-12-01 16:30:00', 'UTC');

        $this->assertSame('01/12/2026 23:30', DateTimeHelper::formatDateTime($utc));
        $this->assertSame('23:30', DateTimeHelper::formatTime($utc));
        $this->assertSame('01/12/2026', DateTimeHelper::formatDate('2026-12-01'));
        $this->assertNull(DateTimeHelper::formatDateTime(null));
    }

    public function test_task_enums_define_expected_rollover_and_weight_rules(): void
    {
        $this->assertTrue(TaskStatus::Pending->isRolloverEligible());
        $this->assertTrue(TaskStatus::InProgress->isRolloverEligible());
        $this->assertFalse(TaskStatus::Completed->isRolloverEligible());
        $this->assertFalse(TaskStatus::OnHold->isRolloverEligible());
        $this->assertFalse(TaskStatus::Cancelled->isRolloverEligible());

        $this->assertLessThan(TaskPriority::P2->weight(), TaskPriority::P1->weight());
        $this->assertLessThan(TaskPriority::P4->weight(), TaskPriority::P3->weight());
    }
}
