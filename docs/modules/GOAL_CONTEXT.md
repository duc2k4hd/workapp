# Module Context: GOAL (Quản Lý Mục Tiêu)

- **Trạng thái**: `[x] Đã triển khai và kiểm thử thành công` (Phase 4)
- **Mục tiêu**: Theo dõi mục tiêu cá nhân đa tầm nhìn gắn với các cột mốc (`goal_milestones`) và công việc thực tế (`tasks.goal_id`).
- **Phạm vi đã triển khai**:
  - CRUD mục tiêu đa tầm nhìn (`daily`, `weekly`, `monthly`, `quarterly`, `yearly`, `long_term`), trạng thái (`active`, `completed`, `paused`, `abandoned`), xóa mềm không làm mất task liên kết.
  - 3 chế độ tính tiến độ tách biệt: `task_count` (loại `cancelled` khỏi mẫu số), `metric` (`DECIMAL(12,2)`, `target_value > 0`), `manual` (`0–100`).
  - CRUD & toggle `goal_milestones`, gắn/gỡ công việc vào mục tiêu (`attachTask`, `detachTask`, và `TaskService` hỗ trợ `goal_id`).
- **Files hiện có**:
  - `app/Enums/{GoalHorizon,GoalProgressMode,GoalStatus}.php`
  - `app/Models/{Goal,GoalMilestone}.php`, `database/factories/GoalFactory.php`, `app/Policies/GoalPolicy.php`
  - `app/Services/GoalService.php`, `app/Http/Controllers/GoalController.php`, `app/Http/Requests/Goals/StoreGoalRequest.php`
  - `resources/views/goals/{index,show}.blade.php`
- **Test cases đã pass**: `tests/Feature/Goals/GoalTest.php` (2 tests).
- **Known issues**: Chưa có.
