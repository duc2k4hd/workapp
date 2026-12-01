# Module Context: SEARCH (Tìm Kiếm Toàn Hệ Thống & Bộ Lọc Lưu)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 7)
- **Mục tiêu**: Tìm kiếm nhanh toàn hệ thống qua Command Palette (`Ctrl+K` / `Cmd+K`) và lưu các bộ lọc thường dùng.
- **Phạm vi**: Tìm theo tiêu đề, mô tả, ghi chú, dự án, mục tiêu, tag, checklist, ngày, trạng thái; highlight an toàn; điều hướng bàn phím; lịch sử tìm kiếm gần đây; Saved Filters.
- **Business Rules**:
  - Tìm kiếm hoàn toàn phía server với pagination & index phù hợp, **không** tải toàn bộ DB về frontend.
  - Hỗ trợ tìm tiếng Việt có dấu và không dấu (qua collation MySQL `utf8mb4_unicode_ci` hoặc cột/tìm kiếm chuẩn hóa).
  - Hủy request cũ (`AbortController`) khi người dùng gõ tiếp + debounce.
- **Data Model & Relationships**: `saved_filters` (`user_id`, `name`, `criteria` json), truy vấn `tasks`, `projects`, `goals`, `notes`, `tags`.
- **Thành phần dự kiến**: `SearchController`, `SearchService`, `SavedFilterController`.
- **Luồng Frontend**: Modal Command Palette (`Ctrl+K`/`Cmd+K`) trên desktop, Full-screen Search trên mobile.
- **Validation**: `q` string max 200, `criteria` array hợp lệ khi lưu filter.
- **Module phụ thuộc**: `TASK`, `PROJECT`, `GOAL`, `ATTACHMENT` (Notes).
- **Edge cases**: Ký tự đặc biệt SQL `LIKE` (`%`, `_`), XSS khi highlight từ khóa (phải escape trước khi wrap `<mark>`).
- **Test cases**: Tìm theo từng thực thể, escape ký tự đặc biệt, lưu/xóa saved filter, ownership check.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
