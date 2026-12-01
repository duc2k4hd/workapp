<?php

declare(strict_types=1);

namespace App\Support;

final class AppUrl
{
    /**
     * Tạo liên kết tuyệt đối theo domain cấu hình tập trung (workapp.id.vn) để dùng trong email/thông báo.
     */
    public static function to(string $path = '/'): string
    {
        $base = rtrim((string) config('workapp.domain', 'https://workapp.id.vn'), '/');
        $normalizedPath = '/'.ltrim($path, '/');

        return $base.$normalizedPath;
    }
}
