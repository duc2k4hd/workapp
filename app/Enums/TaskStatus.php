<?php

declare(strict_types=1);

namespace App\Enums;

enum TaskStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case OnHold = 'on_hold';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Chưa Thực Hiện',
            self::InProgress => 'Đang Thực Hiện',
            self::Completed => 'Đã Hoàn Thành',
            self::OnHold => 'Tạm Hoãn',
            self::Cancelled => 'Đã Hủy',
        };
    }

    public function colorToken(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::InProgress => 'primary',
            self::Completed => 'success',
            self::OnHold => 'warning',
            self::Cancelled => 'muted',
        };
    }

    public function isRolloverEligible(): bool
    {
        return $this === self::Pending || $this === self::InProgress;
    }

    public function isTerminal(): bool
    {
        return $this === self::Completed || $this === self::Cancelled;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
