# Work App — Quản Lý Công Việc Hàng Ngày Chi Tiết & Tiện Lợi

Ứng dụng web quản lý công việc cá nhân toàn diện, xây dựng trên nền tảng **Laravel 13**, **PHP 8.4**, **Blade + Alpine.js + Tailwind CSS v4 + Vite 8**, hỗ trợ cài đặt dưới dạng **PWA** trên máy tính, tablet và điện thoại.

- **Domain Production**: `https://workapp.id.vn`
- **Ngôn ngữ mặc định**: Tiếng Việt (`vi`)
- **Múi giờ nghiệp vụ**: `Asia/Ho_Chi_Minh` (lưu trữ DB theo UTC)
- **Định dạng hiển thị**: Ngày `dd/MM/yyyy`, Giờ `HH:mm`, Ngày giờ `dd/MM/yyyy HH:mm`, Tuần bắt đầu từ Thứ Hai.

---

## Tech Stack Hiện Tại

- **Backend**: Laravel `^13.17` (v13.44.1), PHP `8.4.4`, Eloquent ORM, Queue (`database`), Cache (`database`), Session (`database`).
- **Database**: MySQL / MariaDB (Production & Local), SQLite `:memory:` (Unit/Feature test nhanh; concurrency & locking test chạy trên MySQL).
- **Frontend**: Blade Templates, Alpine.js, Tailwind CSS v4 (`@tailwindcss/vite` ^4.0.0), Vite `^8.0.0`, Lucide Icons, Font Be Vietnam Pro / Inter (self-hosted).
- **Testing & Quality**: PHPUnit `^12.5.12`, Laravel Pint `^1.27`.

---

## Cài Đặt Môi Trường Local

1. Cài đặt dependencies:
   ```bash
   composer install
   npm install
   ```
2. Tạo file `.env` từ `.env.example`, cấu hình database MySQL (`DB_DATABASE=workapp`), `APP_TIMEZONE=UTC` (hiển thị theo `config/workapp.php` -> `Asia/Ho_Chi_Minh`), và chạy:
   ```bash
   php artisan key:generate
   php artisan migrate
   php artisan storage:link
   ```
3. Khởi chạy môi trường phát triển:
   ```bash
   composer run dev
   ```
4. Chạy kiểm thử:
   ```bash
   php artisan test --compact
   ```

---

## Hệ Thống Tài Liệu & Context

Toàn bộ tài liệu thiết kế, quy tắc nghiệp vụ và context module nằm trong thư mục `docs/`:

- [docs/CONTEXT.md](docs/CONTEXT.md) — Context chính thức toàn dự án (bắt buộc đọc trước khi code).
- [docs/REQUIREMENTS.md](docs/REQUIREMENTS.md) — Yêu cầu chức năng & phi chức năng.
- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — Kiến trúc hệ thống.
- [docs/BUSINESS_RULES.md](docs/BUSINESS_RULES.md) — Quy tắc nghiệp vụ cốt lõi.
- [docs/DATABASE_DESIGN.md](docs/DATABASE_DESIGN.md) — Thiết kế cơ sở dữ liệu & ERD.
- [docs/DESIGN_SYSTEM.md](docs/DESIGN_SYSTEM.md) — Hệ thống giao diện & UI/UX.
- [docs/DEVELOPMENT_PLAN.md](docs/DEVELOPMENT_PLAN.md) — Kế hoạch triển khai theo 11 Phase.
- [docs/PROGRESS.md](docs/PROGRESS.md) — Tiến độ triển khai thực tế.
- [docs/TESTING_PLAN.md](docs/TESTING_PLAN.md) — Kế hoạch & ma trận kiểm thử.
- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) — Hướng dẫn triển khai production.
- [docs/SECURITY.md](docs/SECURITY.md) — Quy tắc bảo mật.
- [docs/DECISIONS.md](docs/DECISIONS.md) — Nhật ký quyết định kiến trúc (ADR).
- [docs/KNOWN_ISSUES.md](docs/KNOWN_ISSUES.md) — Các vấn đề & giới hạn đã biết.
- `docs/modules/*.md` — Tài liệu context chi tiết của từng module.
