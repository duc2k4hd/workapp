# Module Context: PWA (PWA & Trải Nghiệm Mobile)

- **Trạng thái**: `[x] Đã triển khai và kiểm thử thành công` (Phase 9)
- **Mục tiêu**: Cho phép cài đặt Work App lên màn hình chính (Android, iOS, Windows, macOS) như ứng dụng native với trải nghiệm mobile mượt mà.
- **Phạm vi**: Web App Manifest (`Work App`), ảnh gốc thương hiệu `storage/app/public/branding/favicon.png`, `public/favicon.ico`, bộ 5 PWA icons (`192x192`, `512x512`, `maskable-512x512`, `apple-touch-icon-180x180`, `favicon-32x32`) trong `storage/app/public/pwa/`, Service Worker (`/sw.js` header `Service-Worker-Allowed: /`), offline fallback page (`/offline`), cơ chế cập nhật SW (`SKIP_WAITING`), hướng dẫn Add to Home Screen iOS & Android prompt.
- **Business Rules**:
  - **Không** cache API (`/api/*`), `/login`, `/logout`, hay bất kỳ trang HTML chứa dữ liệu cá nhân nào trong Service Worker.
  - Chỉ cache static assets (`/assets/build/*`, `/storage/pwa/*`, `/storage/branding/favicon.png`, `/favicon.ico`, `/manifest.webmanifest`) và offline shell `/offline` an toàn.
  - `SecurityHeadersMiddleware` gắn `Cache-Control: no-store, no-cache, must-revalidate, max-age=0` cho phản hồi đã xác thực (trừ file tải/export) chống nút Back sau logout; logout gửi `clear_pwa_cache` kích hoạt xóa toàn bộ Cache Storage trên trình duyệt (`CLEAR_WORKAPP_CACHE`).
- **Data Model & Relationships**: Không có bảng DB riêng (đọc branding/manifest từ `config/workapp.php` và asset manifest từ `public/assets/build/manifest.json`).
- **Routes & Commands**: `pwa.manifest` (`GET /manifest.webmanifest`), `pwa.sw` (`GET /sw.js`), `pwa.offline` (`GET /offline`), command `workapp:generate-pwa-icons`.
- **Controllers**: `PwaController`, `AuthenticatedSessionController`, `SecurityHeadersMiddleware`.
- **Luồng Frontend**: Meta PWA & iOS trong `layouts/app.blade.php` & `layouts/guest.blade.php`, banner `#pwa-update-banner` & `#pwa-install-banner`, logic `bindPwaLifecycle()` trong `resources/js/app.js`, mobile font-size `>= 16px` & `pb-safe` trong `resources/css/app.css`.
- **Validation**: Không áp dụng.
- **Module phụ thuộc**: `AUTH` (clear cache on logout + `no-store`), `DESIGN_SYSTEM`.
- **Test cases**: `PwaAndMobileTest` & `AuthenticationTest` (68/68 tests pass).
- **Đã hoàn thành**: Toàn bộ module PWA & Mobile shell. **Chưa hoàn thành**: Không.
- **Known issues**: Chưa có.
