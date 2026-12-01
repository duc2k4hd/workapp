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
            return BrandingConfig::siteTitle();
        }

        return trim($pageTitle).' | '.BrandingConfig::brandName();
    }
}
