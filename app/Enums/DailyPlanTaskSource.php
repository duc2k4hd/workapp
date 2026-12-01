<?php

declare(strict_types=1);

namespace App\Enums;

enum DailyPlanTaskSource: string
{
    case Manual = 'manual';
    case Inbox = 'inbox';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Project = 'project';
    case Rollover = 'rollover';
    case Recurring = 'recurring';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Tạo trực tiếp',
            self::Inbox => 'Từ Inbox',
            self::Weekly => 'Từ Kế hoạch tuần',
            self::Monthly => 'Từ Kế hoạch tháng',
            self::Project => 'Từ Dự án',
            self::Rollover => 'Chuyển tiếp',
            self::Recurring => 'Định kỳ',
        };
    }
}
