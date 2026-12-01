<?php

declare(strict_types=1);

namespace App\Enums;

enum PlanStatus: string
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';
    case Closed = 'closed';
    case RestDay = 'rest_day';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nháp',
            self::Confirmed => 'Đã Xác Nhận',
            self::Closed => 'Đã Tổng Kết',
            self::RestDay => 'Ngày Nghỉ',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::Confirmed => 'primary',
            self::Closed => 'success',
            self::RestDay => 'neutral',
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
