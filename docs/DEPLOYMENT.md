# Hướng Dẫn Triển Khai Production — Work App

- **Domain**: `https://workapp.id.vn`
- **Môi trường**: PHP 8.4+, MySQL 8.0+ / MariaDB 10.6+, Node.js (build assets), Nginx/Apache, Supervisor (Queue Worker), Cron.

## 1. Cấu hình `.env` Production
- `APP_NAME="Work App"`
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://workapp.id.vn`
- `APP_LOCALE=vi`
- `WORKAPP_TIMEZONE=Asia/Ho_Chi_Minh`
- `SESSION_SECURE_COOKIE=true`
- `QUEUE_CONNECTION=database`
- `CACHE_STORE=database`
- `MAIL_MAILER=smtp` (cấu hình SMTP thực tế)

## 2. Build & Tối ưu
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 3. Cron & Queue Worker
- **Cron** (chạy mỗi phút):
  ```cron
  * * * * * cd /var/www/workapp && php artisan schedule:run >> /dev/null 2>&1
  ```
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

## 4. Giám sát & Backup
- Theo dõi `failed_jobs`, `notification_deliveries` (status `failed`/`unknown`), `scheduler_runs`.
- Backup định kỳ DB (`mysqldump`) + `storage/app/public` + `storage/app/private` ra vị trí an toàn ngoài `public/`.
- Health check endpoint (kiểm tra DB, storage writable, queue status cơ bản — không lộ thông tin nhạy cảm).
