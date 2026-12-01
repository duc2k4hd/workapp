# Design System & Quy Chuẩn UI/UX — Work App

## 1. Tinh thần thiết kế
- Tham khảo sự tinh gọn, tốc độ và mật độ thông tin hợp lý của **Linear, Todoist, TickTick, Things 3, Google Calendar, Microsoft To Do**.
- **Tuyệt đối tránh**: Gradient thừa, glassmorphism, nền tím/xanh gradient, card khổng lồ, bo góc quá lớn, shadow đậm, emoji thay icon, hero section trong màn hình làm việc, câu chào dài dòng, modal lồng modal, `alert()` mặc định.

## 2. Bảng màu chính thức (CSS Variables)
```css
:root {
  --color-background: #FFFFFF;
  --color-surface: #F8FAFC;
  --color-text: #0F172A;
  --color-text-secondary: #64748B;
  --color-primary: #2563EB;
  --color-primary-light: #3B82F6;
  --color-accent: #38BDF8;
  --color-border: #E2E8F0;
  --color-success: #16A34A;
  --color-warning: #D97706;
  --color-danger: #DC2626;
}
```
- Màu trạng thái chỉ dùng đúng ý nghĩa nghiệp vụ (`P1` -> `--color-danger`, `P2` -> `--color-warning`, `completed` -> `--color-success`).
- Không dùng `--color-accent` (`#38BDF8`) làm chữ nhỏ trên nền trắng.

## 3. Typography & Spacing
- **Font**: `Be Vietnam Pro` hoặc `Inter` (self-hosted tại `public/assets/fonts/`).
- **Desktop body**: `13px–14px`. **Mobile body**: `14px–16px`.
- **Input trên iOS**: tối thiểu `16px` để tránh auto-zoom.
- **Page title**: `18px–22px`, font-weight `600`.
- **Border radius**: Mặc định `4px–6px`, tối đa `8px` cho thành phần thông thường.
- **Padding component**: `6px–12px`; Gap: `4px, 8px, 12px, 16px`.
- **Kích thước Shell**:
  - Sidebar desktop mở: `210px–230px`; thu gọn: `48px–56px`.
  - Topbar: `48px–56px`.
  - Task row desktop: `36px–44px`.
  - Vùng chạm mobile (nút quan trọng): tối thiểu `44x44px`.

## 4. Layout Desktop & Mobile
- **Desktop**: Application Shell gồm Sidebar trái (có thể thu gọn), Topbar gọn (search `Ctrl+K`, quick add, timer mini, notification bell, avatar), Main content linh hoạt (không giới hạn max-width vô lý), và **Detail Drawer bên phải** khi click vào task để chỉnh sửa trực tiếp không rời danh sách.
- **Mobile (< 768px)**:
  - Bottom Navigation 5 mục: `Hôm Nay` | `Kế Hoạch` | `Thêm` (Quick Create ở giữa) | `Lịch` | `Thêm Nữa`.
  - Dùng **Bottom Sheet** cho bộ lọc/hành động ngắn, **Full-screen Dialog** cho tạo/sửa task chi tiết, xử lý `env(safe-area-inset-bottom)` và virtual keyboard.
- **Breakpoints kiểm thử**: `320px`, `360px`, `375px`, `390px`, `414px`, `768px`, `1024px`, `1280px`, `1440px`, `1920px`. Không horizontal scroll toàn trang.

## 5. Hệ thống Blade Components dùng chung
Xây dựng trong `resources/views/components/`:
- `button`, `icon-button`, `dropdown`, `context-menu`, `checkbox`, `radio`, `switch`
- `input`, `textarea`, `select`, `date-picker`, `time-picker`
- `modal`, `drawer`, `bottom-sheet`, `full-screen-dialog`, `confirm-dialog`
- `tabs`, `tooltip`, `toast`, `badge`, `skeleton`, `empty-state`, `error-state`, `pagination`
- `search-box`, `progress-bar`, `task-row`, `task-detail`, `calendar-cell`, `filter-panel`
- **Icons**: Duy nhất **Lucide Icons** (SVG inline/bundle, không dùng CDN ngoài hoặc ảnh icon từ web khác).
