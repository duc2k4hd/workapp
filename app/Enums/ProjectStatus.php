<?php

declare(strict_types=1);

namespace App\Enums;

enum ProjectStatus: string
{
    case Planning = 'planning';
    case InProgress = 'in_progress';
    case Paused = 'paused';
    case Completed = 'completed';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Planning => 'Đang Lên Kế Hoạch',
            self::InProgress => 'Đang Thực Hiện',
            self::Paused => 'Tạm Dừng',
            self::Completed => 'Hoàn Thành',
            self::Archived => 'Đã Lưu Trữ',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Planning => 'neutral',
            self::InProgress => 'primary',
            self::Paused => 'warning',
            self::Completed => 'success',
            self::Archived => 'neutral',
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
