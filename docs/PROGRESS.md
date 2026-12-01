# Tiến Độ Dự Án — Work App

**Cập nhật lần cuối**: 01/12/2026

## Tóm tắt trạng thái các Phase
- **Phase 0 — Phân tích và thiết kế**: [x] Đã hoàn thành bộ tài liệu thiết kế, quy tắc nghiệp vụ, ERD, kế hoạch & context 20 module.
- **Phase 1 — Foundation**: [x] Đã triển khai và kiểm thử thành công (21 tests / 119 assertions pass; đã build Vite vào `public/assets/build`).
- **Phase 2 — Core Task Management**: [ ] Chưa triển khai.
- **Phase 3 — Daily Planning**: [ ] Chưa triển khai.
- **Phase 4 — Weekly, Monthly và Goals**: [ ] Chưa triển khai.
- **Phase 5 — Automation**: [ ] Chưa triển khai.
- **Phase 6 — Notification & Email**: [ ] Chưa triển khai.
- **Phase 7 — Productivity**: [ ] Chưa triển khai.
- **Phase 8 — Reporting**: [ ] Chưa triển khai.
- **Phase 9 — PWA và Mobile**: [ ] Chưa triển khai.
- **Phase 10 — Hardening**: [ ] Chưa triển khai.
- **Phase 11 — Production**: [ ] Chưa triển khai.

## Chi tiết bước tiếp theo
1. Bắt đầu **Phase 2 — Core Task Management**:
   - Tạo `ProjectStatus` Enum và migrations cho `projects`, `tags`, `tasks`, `task_checklists`, `task_tags`, `task_activities`.
   - Xây dựng Models, Policies (`TaskPolicy`, `ProjectPolicy`), Services (`TaskService`, `ChecklistService`, `ProjectService`) và FormRequests.
   - Xây dựng giao diện Quản lý Công việc (List View, Kanban View, Compact View), Inbox, Right Detail Drawer (desktop) / Full-screen Dialog (mobile), Checklist & Subtask, Soft delete & Restore.
