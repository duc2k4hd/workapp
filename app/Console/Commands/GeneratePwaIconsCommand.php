<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class GeneratePwaIconsCommand extends Command
{
    protected $signature = 'workapp:generate-pwa-icons';

    protected $description = 'Sinh bộ biểu tượng PWA PNG và favicon.ico cho Work App từ ảnh nguồn thương hiệu';

    public function handle(): int
    {
        if (! extension_loaded('gd')) {
            $this->error('PHP GD extension chưa được bật.');

            return self::FAILURE;
        }

        $disk = Storage::disk('public');
        $sourcePath = $disk->exists('branding/favicon.png') ? $disk->path('branding/favicon.png') : null;

        $targets = [
            ['file' => 'pwa/favicon-32x32.png', 'size' => 32, 'paddingRatio' => 0.0, 'maskable' => false],
            ['file' => 'pwa/apple-touch-icon-180x180.png', 'size' => 180, 'paddingRatio' => 0.0, 'maskable' => false],
            ['file' => 'pwa/icon-192x192.png', 'size' => 192, 'paddingRatio' => 0.0, 'maskable' => false],
            ['file' => 'pwa/icon-512x512.png', 'size' => 512, 'paddingRatio' => 0.0, 'maskable' => false],
            ['file' => 'pwa/icon-maskable-512x512.png', 'size' => 512, 'paddingRatio' => 0.14, 'maskable' => true],
        ];

        foreach ($targets as $item) {
            $pngData = $sourcePath !== null
                ? $this->resizeFromSource($sourcePath, $item['size'], $item['paddingRatio'], $item['maskable'])
                : $this->renderFallbackIconPng($item['size'], max(0.16, $item['paddingRatio']));

            $disk->put($item['file'], $pngData);
        }

        // Tạo public/favicon.ico chuẩn ICO (chứa 16x16 và 32x32 PNG) để trình duyệt đọc trực tiếp /favicon.ico.
        $png16 = $sourcePath !== null
            ? $this->resizeFromSource($sourcePath, 16, 0.0, false)
            : $this->renderFallbackIconPng(16, 0.16);
        $png32 = $disk->get('pwa/favicon-32x32.png') ?? '';

        file_put_contents(public_path('favicon.ico'), $this->buildIcoBinary([
            ['size' => 16, 'data' => $png16],
            ['size' => 32, 'data' => $png32],
        ]));

        $this->info('Đã sinh '.count($targets).' biểu tượng PWA và public/favicon.ico thành công.');

        return self::SUCCESS;
    }

    private function resizeFromSource(string $sourcePath, int $size, float $paddingRatio, bool $maskable): string
    {
        $src = @imagecreatefrompng($sourcePath);
        if ($src === false) {
            return $this->renderFallbackIconPng($size, max(0.16, $paddingRatio));
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);

        $dst = imagecreatetruecolor($size, $size);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);

        if ($maskable) {
            $bg = imagecolorallocatealpha($dst, 255, 255, 255, 0);
        } else {
            $bg = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        }
        imagefilledrectangle($dst, 0, 0, $size, $size, $bg);
        imagealphablending($dst, true);

        $pad = (int) round($size * $paddingRatio);
        $targetBox = max(1, $size - (2 * $pad));
        imagecopyresampled($dst, $src, $pad, $pad, 0, 0, $targetBox, $targetBox, $srcW, $srcH);

        ob_start();
        imagepng($dst, null, 9);
        $binary = (string) ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        return $binary;
    }

    /**
     * @param  list<array{size: int, data: string}>  $entries
     */
    private function buildIcoBinary(array $entries): string
    {
        $count = count($entries);
        // ICONDIR header: reserved (2B), type=1 (2B), count (2B)
        $header = pack('vvv', 0, 1, $count);
        $directory = '';
        $body = '';
        $offset = 6 + ($count * 16);

        foreach ($entries as $entry) {
            $dim = $entry['size'] >= 256 ? 0 : $entry['size'];
            $len = strlen($entry['data']);
            // ICONDIRENTRY: width, height, colors, reserved, planes, bpp, size(4B), offset(4B)
            $directory .= pack('CCCCvvVV', $dim, $dim, 0, 0, 1, 32, $len, $offset);
            $body .= $entry['data'];
            $offset += $len;
        }

        return $header.$directory.$body;
    }

    private function renderFallbackIconPng(int $size, float $paddingRatio): string
    {
        $img = imagecreatetruecolor($size, $size);
        imagealphablending($img, true);
        imagesavealpha($img, true);

        $brandBlue = imagecolorallocate($img, 37, 99, 235);
        $accentSky = imagecolorallocate($img, 59, 130, 246);
        $white = imagecolorallocate($img, 255, 255, 255);

        imagefilledrectangle($img, 0, 0, $size, $size, $brandBlue);

        $pad = (int) round($size * $paddingRatio);
        $boxSize = $size - (2 * $pad);
        $stroke = max(2, (int) round($size * 0.065));

        imagesetthickness($img, $stroke);
        imagerectangle($img, $pad, $pad, $pad + $boxSize, $pad + $boxSize, $accentSky);

        $x1 = (int) round($pad + $boxSize * 0.22);
        $y1 = (int) round($pad + $boxSize * 0.52);
        $x2 = (int) round($pad + $boxSize * 0.43);
        $y2 = (int) round($pad + $boxSize * 0.72);
        $x3 = (int) round($pad + $boxSize * 0.78);
        $y3 = (int) round($pad + $boxSize * 0.30);

        $checkThickness = max(2, (int) round($size * 0.095));
        $this->drawThickLine($img, $x1, $y1, $x2, $y2, $white, $checkThickness);
        $this->drawThickLine($img, $x2, $y2, $x3, $y3, $white, $checkThickness);

        ob_start();
        imagepng($img, null, 9);
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        return $binary;
    }

    private function drawThickLine(\GdImage $img, int $x1, int $y1, int $x2, int $y2, int $color, int $thickness): void
    {
        $radius = max(1, (int) round($thickness / 2));
        $steps = max(abs($x2 - $x1), abs($y2 - $y1), 1);

        for ($i = 0; $i <= $steps; $i++) {
            $t = $i / $steps;
            $cx = (int) round($x1 + ($x2 - $x1) * $t);
            $cy = (int) round($y1 + ($y2 - $y1) * $t);
            imagefilledellipse($img, $cx, $cy, $radius * 2, $radius * 2, $color);
        }
    }
}
