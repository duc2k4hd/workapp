<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class HealthCheckCommand extends Command
{
    protected $signature = 'workapp:health-check';

    protected $description = 'Kiểm tra tình trạng sẵn sàng vận hành của Work App (DB, Storage, Assets, PWA, Queue)';

    public function handle(): int
    {
        $ok = true;

        try {
            DB::select('SELECT 1');
            $this->info('[OK] Kết nối cơ sở dữ liệu thành công.');
        } catch (\Throwable $e) {
            $this->error('[FAIL] Không thể kết nối cơ sở dữ liệu: '.$e->getMessage());
            $ok = false;
        }

        if (is_writable(storage_path('logs')) && is_writable(storage_path('app'))) {
            $this->info('[OK] Thư mục storage có quyền ghi.');
        } else {
            $this->error('[FAIL] Thư mục storage không có quyền ghi.');
            $ok = false;
        }

        if (is_file(public_path('assets/build/manifest.json'))) {
            $this->info('[OK] Tài nguyên frontend Vite đã được build tại public/assets/build.');
        } else {
            $this->error('[FAIL] Thiếu public/assets/build/manifest.json (hãy chạy npm run build).');
            $ok = false;
        }

        $pwaOk = Storage::disk('public')->exists('pwa/icon-192x192.png')
            && Storage::disk('public')->exists('pwa/icon-512x512.png');
        if ($pwaOk) {
            $this->info('[OK] Đầy đủ biểu tượng PWA trong storage/app/public/pwa.');
        } else {
            $this->warn('[WARN] Thiếu biểu tượng PWA (chạy php artisan workapp:generate-pwa-icons).');
        }

        if (Schema::hasTable('failed_jobs')) {
            $failedJobs = DB::table('failed_jobs')->count();
            if ($failedJobs > 0) {
                $this->warn("[WARN] Hiện có {$failedJobs} job lỗi trong bảng failed_jobs.");
            } else {
                $this->info('[OK] Không có job thất bại (failed_jobs = 0).');
            }
        }

        if (app()->environment('production') && config('app.debug')) {
            $this->error('[FAIL] APP_DEBUG đang bật trong môi trường production.');
            $ok = false;
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
