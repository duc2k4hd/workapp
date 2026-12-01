<?php

declare(strict_types=1);

namespace App\Support;

final class PageTitle
{
    /**
     * Tạo tiêu đề trang chuẩn theo quy tắc thương hiệu Work App.
     */
    public static function make(?string $pageTitle = null): string
    {
        if ($pageTitle === null || trim($pageTitle) === '') {
            return (string) config('workapp.site_title', 'Quản Lý Công Việc Hàng Ngày Chi Tiết & Tiện Lợi | Work App');
        }

        $brand = (string) config('workapp.brand_name', 'Work App');

        return trim($pageTitle).' | '.$brand;
    }
}
