# Quy Chuẩn Bảo Mật — Work App

## 1. Xác thực & Phân quyền
- Chỉ có 1 loại tài khoản Admin, không đăng ký công khai.
- Không hardcode username/password production trong source code hay seeder công khai. Khởi tạo Admin qua Artisan command (`workapp:create-admin`) hoặc biến môi trường khi setup ban đầu.
- Toàn bộ route nghiệp vụ bọc trong middleware `auth`.
- Mọi thao tác đọc/sửa/xóa/tải file đều kiểm tra ownership (`$model->user_id === Auth::id()`) qua Policy hoặc service guard.
- Rate limiting chống brute-force cho đăng nhập, quên mật khẩu, xác thực 2FA.

## 2. Session, Cookie & Headers
- `SESSION_DRIVER=database`, `HttpOnly=true`, `SameSite=lax`, `SESSION_SECURE_COOKIE=true` trên production HTTPS.
- Security Headers middleware: `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Content-Security-Policy` phù hợp (cho phép `'self'`, không inline script bừa bãi nếu không cần thiết hoặc dùng nonce).
- `APP_DEBUG=false` trên production; không expose stack trace.
- Trang dữ liệu cá nhân đặt `<meta name="robots" content="noindex, nofollow">`.

## 3. Dữ liệu đầu vào & File Upload
- 100% validation ở backend qua FormRequest.
- Mass assignment protection (`$fillable` rõ ràng trên mọi Model).
- XSS prevention: Escape Blade `{{ }}`, sanitize nếu có nội dung HTML.
- Open redirect prevention: Kiểm tra URL nội bộ khi redirect sau login.
- **Upload**: Kiểm tra MIME type thực tế (`finfo`/Laravel `mimes`), giới hạn kích thước, đổi tên file bằng UUID/random hash an toàn, chống path traversal, chặn upload file thực thi (`.php`, `.exe`, `.sh`, `.js`...).
- Tài liệu đính kèm riêng tư & file backup lưu ở `storage/app/private` (không lưu trong `public` hoặc `storage/app/public`), tải qua controller có `auth` + ownership check.

## 4. Secrets & Logging
- Không commit `.env`, API keys, mật khẩu SMTP.
- Không log mật khẩu, token, recovery codes, hoặc SMTP credentials trong `laravel.log`, `task_activities` hay `notification_deliveries.last_error`.
