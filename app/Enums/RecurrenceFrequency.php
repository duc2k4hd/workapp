<?php

declare(strict_types=1);

namespace App\Enums;

enum RecurrenceFrequency: string
{
    case Daily = 'daily';
    case Weekdays = 'weekdays';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Yearly = 'yearly';
    case CustomDays = 'custom_days';
    case CustomWeeks = 'custom_weeks';
    case CustomMonths = 'custom_months';
    case LastDayOfMonth = 'last_day_of_month';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Hàng ngày',
            self::Weekdays => 'Các ngày làm việc',
            self::Weekly => 'Hàng tuần',
            self::Monthly => 'Hàng tháng',
            self::Yearly => 'Hàng năm',
            self::CustomDays => 'Mỗi X ngày',
            self::CustomWeeks => 'Mỗi X tuần',
            self::CustomMonths => 'Mỗi X tháng',
            self::LastDayOfMonth => 'Ngày cuối tháng',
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
