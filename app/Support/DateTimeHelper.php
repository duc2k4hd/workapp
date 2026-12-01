<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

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

    /**
     * Lọc cột DATE theo đúng 1 ngày không bọc hàm DATE() để giữ nguyên B-tree index trên MySQL.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  EloquentBuilder<TModel>|QueryBuilder  $query
     */
    public static function whereDateEquals(EloquentBuilder|QueryBuilder $query, string $column, string $ymd): EloquentBuilder|QueryBuilder
    {
        $driver = $query->getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
            return $query->where($column, '=', $ymd);
        }

        // SQLite Eloquent 'date' cast lưu 'YYYY-MM-DD 00:00:00', còn bulk insert lưu 'YYYY-MM-DD'.
        return $query->where($column, '>=', $ymd)->where($column, '<=', $ymd.' 23:59:59');
    }

    /**
     * Lọc cột DATE trong khoảng [fromYmd, toYmd] không bọc hàm DATE() để giữ nguyên B-tree index.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  EloquentBuilder<TModel>|QueryBuilder  $query
     */
    public static function whereDateBetween(EloquentBuilder|QueryBuilder $query, string $column, string $fromYmd, string $toYmd): EloquentBuilder|QueryBuilder
    {
        $driver = $query->getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
            return $query->where($column, '>=', $fromYmd)->where($column, '<=', $toYmd);
        }

        return $query->where($column, '>=', $fromYmd)->where($column, '<=', $toYmd.' 23:59:59');
    }

    /**
     * Lọc cột DATE nhỏ hơn mốc ngày (< ymd) giữ nguyên B-tree index.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  EloquentBuilder<TModel>|QueryBuilder  $query
     */
    public static function whereDateLessThan(EloquentBuilder|QueryBuilder $query, string $column, string $ymd): EloquentBuilder|QueryBuilder
    {
        return $query->where($column, '<', $ymd);
    }

    /**
     * Lọc cột DATE từ một mốc trở đi (>= ymd) hoặc trở về trước (<= ymd) giữ nguyên B-tree index.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  EloquentBuilder<TModel>|QueryBuilder  $query
     */
    public static function whereDateBound(EloquentBuilder|QueryBuilder $query, string $column, string $operator, string $ymd): EloquentBuilder|QueryBuilder
    {
        if ($operator === '<=') {
            $driver = $query->getConnection()->getDriverName();

            return in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)
                ? $query->where($column, '<=', $ymd)
                : $query->where($column, '<=', $ymd.' 23:59:59');
        }

        return $query->where($column, $operator, $ymd);
    }
}
