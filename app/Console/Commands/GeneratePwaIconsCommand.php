<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class GeneratePwaIconsCommand extends Command
{
    protected $signature = 'workapp:generate-pwa-icons';

    protected $description = 'Sinh bộ biểu tượng PWA PNG chuẩn cho Work App vào storage/app/public/pwa';

    public function handle(): int
    {
        if (! extension_loaded('gd')) {
            $this->error('PHP GD extension chưa được bật.');

            return self::FAILURE;
        }

        $targets = [
            ['file' => 'pwa/favicon-32x32.png', 'size' => 32, 'paddingRatio' => 0.16],
            ['file' => 'pwa/apple-touch-icon-180x180.png', 'size' => 180, 'paddingRatio' => 0.18],
            ['file' => 'pwa/icon-192x192.png', 'size' => 192, 'paddingRatio' => 0.18],
            ['file' => 'pwa/icon-512x512.png', 'size' => 512, 'paddingRatio' => 0.18],
            ['file' => 'pwa/icon-maskable-512x512.png', 'size' => 512, 'paddingRatio' => 0.28],
        ];

        $disk = Storage::disk('public');

        foreach ($targets as $item) {
            $pngData = $this->renderIconPng($item['size'], $item['paddingRatio']);
            $disk->put($item['file'], $pngData);
        }

        $this->info('Đã sinh '.count($targets).' tệp biểu tượng PWA tại storage/app/public/pwa.');

        return self::SUCCESS;
    }

    private function renderIconPng(int $size, float $paddingRatio): string
    {
        $img = imagecreatetruecolor($size, $size);
        imagealphablending($img, true);
        imagesavealpha($img, true);

        // Nền #2563EB (Work App Brand Primary)
        $brandBlue = imagecolorallocate($img, 37, 99, 235);
        $accentSky = imagecolorallocate($img, 59, 130, 246);
        $white = imagecolorallocate($img, 255, 255, 255);

        imagefilledrectangle($img, 0, 0, $size, $size, $brandBlue);

        // Vẽ khung bo nhẹ tượng trưng danh sách công việc
        $pad = (int) round($size * $paddingRatio);
        $boxSize = $size - (2 * $pad);
        $stroke = max(2, (int) round($size * 0.065));

        imagesetthickness($img, $stroke);
        imagerectangle($img, $pad, $pad, $pad + $boxSize, $pad + $boxSize, $accentSky);

        // Dấu tick trắng sắc nét ở trung tâm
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
