# Module Context: PWA (PWA & Trải Nghiệm Mobile)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 9)
- **Mục tiêu**: Cho phép cài đặt Work App lên màn hình chính (Android, iOS, Windows, macOS) như ứng dụng native với trải nghiệm mobile mượt mà.
- **Phạm vi**: Web App Manifest (`Work App`), bộ PWA icons + maskable icon trong `storage/app/public/pwa/`, Service Worker phục vụ với scope `/`, offline fallback page, cơ chế cập nhật SW, hướng dẫn Add to Home Screen iOS.
- **Business Rules**:
  - **Không** cache API, HTML hoặc dữ liệu công việc cá nhân trong Service Worker.
  - Chỉ cache static assets (`public/assets/*`) và offline shell an toàn.
  - Xóa cache liên quan khi người dùng logout.
  - Không tuyên bố offline CRUD khi chưa có sync/conflict engine.
- **Data Model & Relationships**: Không có bảng DB riêng (đọc cấu hình branding/manifest từ `config/workapp.php`).
- **Thành phần dự kiến**: `ManifestController` hoặc `manifest.webmanifest`, `ServiceWorkerController` (hoặc `/sw.js` header `Service-Worker-Allowed: /`), trang `offline.blade.php`.
- **Luồng Frontend**: Prompt cập nhật phiên bản mới khi có SW mới, banner hướng dẫn cài đặt iOS Safari, Bottom Nav 5 mục.
- **Validation**: Không áp dụng.
- **Module phụ thuộc**: `AUTH` (clear cache on logout), `DESIGN_SYSTEM`.
- **Edge cases**: Sau khi logout bấm nút Back của trình duyệt không thấy dữ liệu cũ từ cache, cập nhật asset hash mới sau deploy.
- **Test cases**: Manifest hợp lệ, `/sw.js` trả về đúng MIME & scope, logout xóa cache header/SW message, responsive `320px`–`414px`.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
