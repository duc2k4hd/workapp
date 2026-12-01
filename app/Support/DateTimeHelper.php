<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class DateTimeHelper
{
    public static function appTimezone(): string
    {
        return (string) config('workapp.timezone', 'Asia/Ho_Chi_Minh');
    }

    public static function nowInApp(): CarbonImmutable
    {
        return CarbonImmutable::now(self::appTimezone());
    }

    public static function todayInApp(): string
    {
        return self::nowInApp()->toDateString();
    }

    public static function toAppTimezone(CarbonInterface|string|null $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        $carbon = $value instanceof CarbonInterface
            ? CarbonImmutable::instance($value)
            : CarbonImmutable::parse($value, 'UTC');

        return $carbon->setTimezone(self::appTimezone());
    }

    public static function formatDate(CarbonInterface|string|null $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $format = (string) config('workapp.formats.date', 'd/m/Y');

        if ($value instanceof CarbonInterface) {
            return $value->format($format);
        }

        return CarbonImmutable::parse($value)->format($format);
    }

    public static function formatTime(CarbonInterface|string|null $value): ?string
    {
        $converted = self::toAppTimezone($value);

        if ($converted === null) {
            return null;
        }

        return $converted->format((string) config('workapp.formats.time', 'H:i'));
    }

    public static function formatDateTime(CarbonInterface|string|null $value): ?string
    {
        $converted = self::toAppTimezone($value);

        if ($converted === null) {
            return null;
        }

        return $converted->format((string) config('workapp.formats.datetime', 'd/m/Y H:i'));
    }
}
