<?php

declare(strict_types=1);

namespace App\Enums;

enum GoalProgressMode: string
{
    case TaskCount = 'task_count';
    case Metric = 'metric';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::TaskCount => 'Theo số công việc hoàn thành',
            self::Metric => 'Theo giá trị định lượng',
            self::Manual => 'Nhập phần trăm thủ công',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
