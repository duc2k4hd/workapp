<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\BrandingConfig;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BrandingService
{
    private const FILE_PATH = 'branding.json';

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data, ?UploadedFile $faviconFile = null): void
    {
        $current = BrandingConfig::all();
        $version = $current['favicon_version'];

        if ($faviconFile !== null) {
            $this->storeCustomFavicon($faviconFile);
            $version = (string) time();
        }

        $payload = [
            'brand_name' => trim((string) ($data['brand_name'] ?? $current['brand_name'])),
            'site_title' => trim((string) ($data['site_title'] ?? $current['site_title'])),
            'theme_color' => strtoupper(trim((string) ($data['theme_color'] ?? $current['theme_color']))),
            'favicon_version' => $version,
        ];

        Storage::disk('local')->put(
            self::FILE_PATH,
            (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );

        BrandingConfig::clearCache();
    }

    public function reset(): void
    {
        Storage::disk('local')->delete(self::FILE_PATH);
        Storage::disk('public')->delete('branding/favicon.png');

        Artisan::call('workapp:generate-pwa-icons');
        BrandingConfig::clearCache();
    }

    private function storeCustomFavicon(UploadedFile $file): void
    {
        $realMime = (string) ($file->getMimeType() ?: $file->getClientMimeType());
        if (! in_array($realMime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            throw ValidationException::withMessages([
                'favicon' => 'Favicon phải là tệp ảnh hợp lệ (PNG, JPG hoặc WebP).',
            ]);
        }

        $rawBytes = (string) file_get_contents($file->getRealPath());
        $src = @imagecreatefromstring($rawBytes);
        if ($src === false) {
            throw ValidationException::withMessages([
                'favicon' => 'Không thể đọc dữ liệu hình ảnh favicon.',
            ]);
        }

        $width = imagesx($src);
        $height = imagesy($src);
        $targetSize = min(512, max(180, max($width, $height)));

        $canvas = imagecreatetruecolor($targetSize, $targetSize);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $targetSize, $targetSize, $transparent);
        imagealphablending($canvas, true);

        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $targetSize, $targetSize, $width, $height);

        ob_start();
        imagepng($canvas, null, 9);
        $pngBinary = (string) ob_get_clean();

        imagedestroy($src);
        imagedestroy($canvas);

        Storage::disk('public')->put('branding/favicon.png', $pngBinary);
        Artisan::call('workapp:generate-pwa-icons');
    }
}
