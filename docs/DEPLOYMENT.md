# Hướng Dẫn Triển Khai Production — Work App

- **Domain**: `https://workapp.id.vn`
- **Môi trường**: PHP 8.4+, MySQL 8.0+ / MariaDB 10.6+, Node.js 20+, Nginx/Apache, Supervisor (Queue Worker), Cron.

## 1. Cấu hình `.env` Production
Sao chép từ `.env.production.example` sang `.env` và điền `APP_KEY`, thông số MySQL và SMTP thực tế:
- `APP_NAME="Work App"`
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://workapp.id.vn`
- `APP_LOCALE=vi`
- `APP_TIMEZONE=UTC`
- `WORKAPP_DOMAIN=https://workapp.id.vn`
- `WORKAPP_TIMEZONE=Asia/Ho_Chi_Minh`
- `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`
- `QUEUE_CONNECTION=database`
- `CACHE_STORE=database`
- `MAIL_MAILER=smtp`

## 2. Build, Khởi Tạo Admin & Tối ưu
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate --force
php artisan migrate --force
php artisan storage:link
php artisan workapp:generate-pwa-icons
php artisan workapp:create-admin
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan workapp:health-check
```

## 3. Cấu hình Nginx mẫu (`https://workapp.id.vn`)
```nginx
server {
    listen 443 ssl http2;
    server_name workapp.id.vn;
    root /var/www/workapp/public;
    index index.php;

    client_max_body_size 15M;

    location /assets/ {
        expires 30d;
        add_header Cache-Control "public, immutable";
        try_files $uri =404;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

## 4. Cron & Supervisor Queue Worker
- **Cron** (chạy mỗi phút):
  ```cron
  * * * * * cd /var/www/workapp && php artisan schedule:run >> /dev/null 2>&1
  ```
- **Danh sách lịch tự động trong `routes/console.php` (`Asia/Ho_Chi_Minh`)**:
  - `00:00`: `workapp:rollover-tasks`
  - `00:05`: `workapp:generate-recurring-tasks`
  - Mỗi phút: nhắc kế hoạch ngày (`08:00` / theo settings), tổng kết chưa hoàn thành (`22:00` / theo settings), `workapp:process-reminders`
  - Mỗi 5–10 phút: `workapp:reconcile-daily-plans`, `workapp:reconcile-notifications`
  - Chủ nhật `22:15`: `workapp:send-weekly-reports`
  - Ngày 1 hàng tháng `00:15`: `workapp:send-monthly-reports`
  - `03:30`: `workapp:cleanup-temp-files`
  - `03:45`: `workapp:cleanup-trash`
  - `04:00`: `workapp:backup`
- **Supervisor** cho Queue Worker:
  ```ini
  [program:workapp-worker]
  process_name=%(program_name)s_%(process_num)02d
  command=php /var/www/workapp/artisan queue:work database --sleep=3 --tries=3 --backoff=60,300,900 --max-time=3600
  autostart=true
  autorestart=true
  numprocs=2
  redirect_stderr=true
  stdout_logfile=/var/www/workapp/storage/logs/worker.log
  ```
- Sau mỗi lần deploy code mới: chạy `php artisan queue:restart`.

## 5. Production Readiness Checklist
- [x] `APP_ENV=production` & `APP_DEBUG=false` trong `.env.production.example`.
- [x] `public/robots.txt` cấu hình `Disallow: /` + meta `noindex, nofollow` + Security Headers middleware.
- [x] Health check endpoint `/up`, `/health` và CLI command `workapp:health-check` (không lộ dữ liệu nhạy cảm).
- [x] Tài liệu riêng tư và file backup nằm ngoài `public/` tại `storage/app/private/attachments` & `storage/app/private/backups`.
- [x] Toàn bộ routes, views, config cache sạch bằng Artisan (`config:cache`, `route:cache`, `view:cache`).
- [x] Bộ kiểm thử tự động PHPUnit (`php artisan test --compact`) pass 100%.
