# Module Context: SEARCH (Tìm Kiếm Toàn Hệ Thống & Bộ Lọc Lưu)

- **Trạng thái**: `[x] Đã triển khai và kiểm thử thành công` (Phase 7)
- **Mục tiêu**: Tìm kiếm nhanh toàn hệ thống qua Command Palette (`Ctrl+K` / `Cmd+K`) và lưu các bộ lọc công việc thường dùng.
- **Phạm vi**: Tìm xuyên `tasks` (title, description, note, checklists, tags), `projects`, `goals`, `notes`; hiển thị an toàn DOM (`textContent`); `AbortController` + debounce; CRUD Saved Filters.
- **Business Rules**:
  - Tìm kiếm hoàn toàn phía server với giới hạn mỗi nhóm, không tải toàn bộ DB về frontend.
  - Escape ký tự đặc biệt `LIKE` (`!`, `%`, `_`) với `ESCAPE '!'` hoạt động nhất quán trên cả MySQL và SQLite.
  - Hủy request cũ (`AbortController`) khi người dùng gõ tiếp + debounce 220ms.
- **Data Model & Relationships**: `SavedFilter` (`saved_filters`: `user_id`, `name`, `criteria` json).
- **Routes**: `search.index` (`GET /search`), `search.api` (`GET /api/search`), `saved-filters.store` (`POST /saved-filters`), `saved-filters.destroy` (`DELETE /saved-filters/{savedFilter}`).
- **Controllers & Services**: `SearchController`, `SearchService`, `SavedFilterController`.
- **Luồng Frontend**: Modal Command Palette (`Ctrl+K`/`Cmd+K`) trong `layouts/app.blade.php` & `resources/js/app.js`, trang `resources/views/search/index.blade.php`, chips Saved Filters & form lưu bộ lọc trên `resources/views/tasks/index.blade.php`.
- **Validation**: `q` string max 200; `name` required max 100, `criteria` array lọc whitelist key.
- **Module phụ thuộc**: `TASK`, `PROJECT`, `GOAL`, `ATTACHMENT` (Notes).
- **Test cases**: `CalendarAndSearchTest` (tìm theo tasks/projects/goals/notes, escape ký tự `%` không leak toàn bộ bảng, cô lập theo user, lưu/xóa saved filter & ownership 403).
- **Đã hoàn thành**: Toàn bộ module Search & Saved Filters. **Chưa hoàn thành**: Không.
- **Known issues**: Chưa có.
