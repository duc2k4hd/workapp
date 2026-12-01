# Tiến Độ Dự Án — Work App

**Cập nhật lần cuối**: 01/12/2026

## Tóm tắt trạng thái các Phase
- **Phase 0 — Phân tích và thiết kế**: [x] Đã hoàn thành bộ tài liệu thiết kế, quy tắc nghiệp vụ, ERD, kế hoạch & context 20 module.
- **Phase 1 — Foundation**: [x] Đã triển khai và kiểm thử thành công (21 tests / 119 assertions pass).
- **Phase 2 — Core Task Management**: [x] Đã triển khai và kiểm thử thành công (31 tests / 235 assertions pass).
- **Phase 3 — Daily Planning**: [x] Đã triển khai và kiểm thử thành công (35 tests / 279 assertions pass; Vite build tại `public/assets/build`).
- **Phase 4 — Weekly, Monthly và Goals**: [ ] Chưa triển khai.
- **Phase 5 — Automation**: [ ] Chưa triển khai.
- **Phase 6 — Notification & Email**: [ ] Chưa triển khai.
- **Phase 7 — Productivity**: [ ] Chưa triển khai.
- **Phase 8 — Reporting**: [ ] Chưa triển khai.
- **Phase 9 — PWA và Mobile**: [ ] Chưa triển khai.
- **Phase 10 — Hardening**: [ ] Chưa triển khai.
- **Phase 11 — Production**: [ ] Chưa triển khai.

## Chi tiết bước tiếp theo
1. Bắt đầu **Phase 4 — Weekly, Monthly và Goals**:
   - Tạo Enums (`GoalHorizon`, `GoalProgressMode`) và migrations cho `weekly_plans`, `weekly_plan_tasks`, `monthly_plans`, `monthly_plan_tasks`, `goals`, `goal_milestones`.
   - Triển khai `WeeklyPlanService`, `MonthlyPlanService`, `GoalService` (đảm bảo tuần bắt đầu Thứ Hai, hỗ trợ tuần giao 2 tháng/2 năm, `COUNT(DISTINCT task_id)`, liên kết chung `task_id` với kế hoạch ngày, và 3 phương pháp tính tiến độ mục tiêu tách biệt).
   - Xây dựng giao diện Kế hoạch Tuần (7 cột desktop / Agenda mobile), Kế hoạch Tháng và Quản lý Mục tiêu.
