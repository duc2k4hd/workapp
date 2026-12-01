<?php

declare(strict_types=1);

namespace App\Enums;

enum GoalStatus: string
{
    case Active = 'active';
    case Completed = 'completed';
    case Paused = 'paused';
    case Abandoned = 'abandoned';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Đang Thực Hiện',
            self::Completed => 'Đạt Mục Tiêu',
            self::Paused => 'Tạm Dừng',
            self::Abandoned => 'Ngừng Theo Đuổi',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Active => 'primary',
            self::Completed => 'success',
            self::Paused => 'warning',
            self::Abandoned => 'neutral',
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
