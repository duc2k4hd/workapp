<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

final class BrandingConfig
{
    public const CACHE_KEY = 'workapp:branding_config';

    private const FILE_PATH = 'branding.json';

    /**
     * @return array{brand_name: string, site_title: string, theme_color: string, favicon_version: string, has_custom_favicon: bool}
     */
    public static function all(): array
    {
        return Cache::remember(self::CACHE_KEY, 600, static function (): array {
            $defaults = [
                'brand_name' => (string) config('workapp.brand_name', 'Work App'),
                'site_title' => (string) config('workapp.site_title', 'Quản Lý Công Việc Hàng Ngày Chi Tiết & Tiện Lợi | Work App'),
                'theme_color' => '#2563EB',
                'favicon_version' => '1',
                'has_custom_favicon' => Storage::disk('public')->exists('branding/favicon.png'),
            ];

            $disk = Storage::disk('local');
            if (! $disk->exists(self::FILE_PATH)) {
                return $defaults;
            }

            $decoded = json_decode((string) $disk->get(self::FILE_PATH), true);
            if (! is_array($decoded)) {
                return $defaults;
            }

            return [
                'brand_name' => ! empty($decoded['brand_name']) ? (string) $decoded['brand_name'] : $defaults['brand_name'],
                'site_title' => ! empty($decoded['site_title']) ? (string) $decoded['site_title'] : $defaults['site_title'],
                'theme_color' => ! empty($decoded['theme_color']) && preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $decoded['theme_color'])
                    ? strtoupper((string) $decoded['theme_color'])
                    : $defaults['theme_color'],
                'favicon_version' => ! empty($decoded['favicon_version']) ? (string) $decoded['favicon_version'] : $defaults['favicon_version'],
                'has_custom_favicon' => Storage::disk('public')->exists('branding/favicon.png'),
            ];
        });
    }

    public static function brandName(): string
    {
        return self::all()['brand_name'];
    }

    public static function siteTitle(): string
    {
        return self::all()['site_title'];
    }

    public static function themeColor(): string
    {
        return self::all()['theme_color'];
    }

    public static function faviconVersion(): string
    {
        return self::all()['favicon_version'];
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
