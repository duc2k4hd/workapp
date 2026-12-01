<?php

declare(strict_types=1);

namespace App\Enums;

enum GoalHorizon: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Yearly = 'yearly';
    case LongTerm = 'long_term';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Mục Tiêu Ngày',
            self::Weekly => 'Mục Tiêu Tuần',
            self::Monthly => 'Mục Tiêu Tháng',
            self::Quarterly => 'Mục Tiêu Quý',
            self::Yearly => 'Mục Tiêu Năm',
            self::LongTerm => 'Mục Tiêu Dài Hạn',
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
