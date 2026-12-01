<?php

declare(strict_types=1);

namespace App\Enums;

enum TaskPriority: string
{
    case P1 = 'P1';
    case P2 = 'P2';
    case P3 = 'P3';
    case P4 = 'P4';

    public function label(): string
    {
        return match ($this) {
            self::P1 => 'Khẩn Cấp',
            self::P2 => 'Cao',
            self::P3 => 'Bình Thường',
            self::P4 => 'Thấp',
        };
    }

    public function weight(): int
    {
        return match ($this) {
            self::P1 => 1,
            self::P2 => 2,
            self::P3 => 3,
            self::P4 => 4,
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
