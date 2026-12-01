# Thiết Kế Cơ Sở Dữ Liệu — Work App

## 1. Nguyên tắc thiết kế
- **Hệ quản trị**: MySQL / MariaDB (Production & Local).
- **Timestamp**: Lưu UTC (`TIMESTAMP`/`DATETIME`), convert sang `Asia/Ho_Chi_Minh` khi hiển thị và tính ranh giới ngày.
- **Ngày lịch**: `scheduled_date`, `original_scheduled_date`, `planned_date`, `week_start_date`, `month_date` dùng kiểu `DATE` thuần, không convert timezone.
- **Độ chính xác**: Dùng `INTEGER` / `DECIMAL` cho thời lượng (phút/giây) và giá trị định lượng mục tiêu; **không dùng `FLOAT`**.
- **Soft Delete**: Áp dụng cho `tasks`, `projects`, `goals`, `notes`, `task_attachments` (giữ mặc định 30 ngày).
- **Cascade**: Không `CASCADE DELETE` tùy tiện ở các bảng có lịch sử (`task_rollovers`, `task_activities`, `daily_plan_tasks`, `time_entries`); ưu tiên soft delete hoặc `RESTRICT`/`SET NULL` có chủ đích.

## 2. Sơ đồ ERD tổng quan

```mermaid
erDiagram
    users ||--o| user_settings : has
    users ||--o{ projects : owns
    users ||--o{ goals : owns
    users ||--o{ tasks : owns
    users ||--o{ tags : owns
    users ||--o{ daily_plans : owns
    users ||--o{ weekly_plans : owns
    users ||--o{ monthly_plans : owns
    users ||--o{ recurring_rules : owns
    users ||--o{ notes : owns
    users ||--o{ saved_filters : owns
    users ||--o{ notification_preferences : owns
    users ||--o{ notification_deliveries : receives

    projects ||--o{ tasks : contains
    goals ||--o{ goal_milestones : has
    goals ||--o{ tasks : links
    recurring_rules ||--o{ tasks : generates
    tasks ||--o{ tasks : subtasks
    tasks ||--o{ task_checklists : has
    tasks ||--o{ task_attachments : has
    tasks ||--o{ task_activities : logs
    tasks ||--o{ task_rollovers : tracks
    tasks ||--o{ time_entries : tracks
    tasks ||--o{ task_reminders : schedules
    tasks }o--o{ tags : tagged

    daily_plans ||--o{ daily_plan_tasks : contains
    tasks ||--o{ daily_plan_tasks : appears_in
    weekly_plans ||--o{ weekly_plan_tasks : contains
    tasks ||--o{ weekly_plan_tasks : appears_in
    monthly_plans ||--o{ monthly_plan_tasks : contains
    tasks ||--o{ monthly_plan_tasks : appears_in
```

## 3. Danh sách bảng & Ràng buộc trọng tâm

### Nhóm 1: Tài khoản & Cấu hình
- `users`: `id`, `name`, `email` (unique), `password`, `avatar_path`, `notification_email`, `two_factor_secret` (nullable, encrypted), `two_factor_recovery_codes` (nullable, encrypted), `remember_token`, `timestamps`.
- `user_settings`: `id`, `user_id` (unique FK), `default_task_status`, `default_task_priority`, `auto_rollover_enabled` (bool), `rollover_on_weekends` (bool), `working_days` (json/bitmask), `auto_complete_parent` (bool, default false), `default_estimated_minutes`, `week_start_day` (default 1 = Monday), `density_mode` (`comfortable`|`compact`), `sidebar_collapsed` (bool), `default_view`, `default_landing_route`, `trash_retention_days` (default 30), `dashboard_widgets` (json), `timestamps`.
- `sessions`, `password_reset_tokens`: Chuẩn Laravel.

### Nhóm 2: Dự án, Mục tiêu & Tags
- `projects`: `id`, `user_id`, `name`, `description`, `color` (hex), `icon`, `start_date` (`DATE`), `target_end_date` (`DATE`), `status` (`planning`|`in_progress`|`paused`|`completed`|`archived`), `notes`, `sort_order`, `timestamps`, `softDeletes`. Index: `(user_id, status, deleted_at)`.
- `goals`: `id`, `user_id`, `title`, `description`, `reason`, `horizon` (`daily`|`weekly`|`monthly`|`quarterly`|`yearly`|`long_term`), `start_date` (`DATE`), `deadline` (`DATE`), `success_criteria`, `progress_mode` (`task_count`|`metric`|`manual`), `target_value` (`DECIMAL(12,2)`), `current_value` (`DECIMAL(12,2)`), `manual_progress` (`TINYINT UNSIGNED`), `status`, `evaluation_note`, `timestamps`, `softDeletes`.
- `goal_milestones`: `id`, `goal_id` (FK), `title`, `target_date` (`DATE`), `is_completed` (bool), `completed_at`, `sort_order`, `timestamps`.
- `tags`: `id`, `user_id`, `name`, `color`, `timestamps`. Unique: `(user_id, name)`.

### Nhóm 3: Công việc cốt lõi & Checklist
- `recurring_rules`: `id`, `user_id`, `title`, `description`, `project_id` (nullable FK), `goal_id` (nullable FK), `priority`, `estimated_minutes`, `frequency` (`daily`|`weekdays`|`weekly`|`monthly`|`yearly`|`custom_days`|`custom_weeks`|`custom_months`), `interval_value` (`SMALLINT UNSIGNED`, default 1), `days_of_week` (json/bitmask nullable), `day_of_month` (`TINYINT UNSIGNED` nullable), `month_end_policy` (`skip`|`last_day`), `start_date` (`DATE`), `end_date` (`DATE` nullable), `max_occurrences` (`INT UNSIGNED` nullable), `generated_count` (`INT UNSIGNED`, default 0), `skip_if_previous_incomplete` (bool, default false), `is_paused` (bool, default false), `auto_rollover` (bool, default true), `timestamps`.
- `tasks`:
  - `id`, `user_id` (FK), `project_id` (nullable FK), `goal_id` (nullable FK), `parent_id` (nullable FK self -> `tasks.id`), `recurring_rule_id` (nullable FK), `occurrence_key` (`VARCHAR(32)` nullable).
  - `title`, `description`, `note`.
  - `status` (`pending`|`in_progress`|`completed`|`on_hold`|`cancelled`), `priority` (`P1`|`P2`|`P3`|`P4`).
  - `scheduled_date` (`DATE` nullable), `original_scheduled_date` (`DATE` nullable), `scheduled_start_time` (`TIME` nullable), `scheduled_end_time` (`TIME` nullable), `deadline` (`DATETIME` nullable).
  - `estimated_minutes` (`INT UNSIGNED` nullable), `actual_minutes` (`INT UNSIGNED`, default 0).
  - `started_at` (`DATETIME` nullable), `completed_at` (`DATETIME` nullable), `archived_at` (`DATETIME` nullable).
  - `auto_rollover` (bool, default true), `rollover_count` (`INT UNSIGNED`, default 0), `is_pinned` (bool, default false), `sort_order` (`INT`, default 0).
  - `timestamps`, `softDeletes`.
  - **Constraints & Indexes**:
    - `UNIQUE(recurring_rule_id, occurrence_key)` (chống tạo trùng recurring instance).
    - Index: `(user_id, scheduled_date, status, deleted_at)`
    - Index: `(user_id, deadline, status, deleted_at)`
    - Index: `(user_id, project_id, status, deleted_at)`
    - Index: `(user_id, parent_id)`
- `task_checklists`: `id`, `task_id` (FK), `content`, `note`, `is_completed` (bool), `completed_at`, `sort_order`, `timestamps`. Index: `(task_id, sort_order)`.
- `task_tags`: `task_id` (FK), `tag_id` (FK). Primary: `(task_id, tag_id)`.
- `task_attachments`: `id`, `user_id`, `attachable_type`, `attachable_id` (dùng chung cho Task, Project, Note), `disk` (`public`|`local`), `path`, `thumbnail_path` (nullable), `original_name`, `mime_type`, `size_bytes` (`BIGINT UNSIGNED`), `timestamps`, `softDeletes`.
- `task_activities`: `id`, `user_id`, `task_id` (nullable FK), `subject_type`, `subject_id`, `actor_type` (`user`|`system`), `action`, `old_values` (json nullable), `new_values` (json nullable), `created_at`. Index: `(task_id, created_at)`, `(user_id, created_at)`.

### Nhóm 4: Kế hoạch Ngày / Tuần / Tháng & Rollover
- `daily_plans`: `id`, `user_id`, `planned_date` (`DATE`), `main_goal`, `note`, `status` (`draft`|`confirmed`|`closed`|`rest_day`), `confirmed_at`, `closed_at`, `closing_summary`, `self_rating` (`TINYINT UNSIGNED` nullable), `timestamps`.
  - **Constraint**: `UNIQUE(user_id, planned_date)`.
- `daily_plan_tasks`: `id`, `daily_plan_id` (FK), `task_id` (FK), `source` (`manual`|`inbox`|`weekly`|`monthly`|`project`|`rollover`|`recurring`), `is_top_priority` (bool, default false), `is_unplanned` (bool, default false - việc phát sinh), `sort_order`, `end_of_day_status` (`VARCHAR(20)` nullable), `completed_at_in_plan` (`DATETIME` nullable), `rolled_over_to_date` (`DATE` nullable), `timestamps`.
  - **Constraint**: `UNIQUE(daily_plan_id, task_id)`.
- `weekly_plans`: `id`, `user_id`, `week_start_date` (`DATE` - luôn là Thứ Hai), `week_end_date` (`DATE`), `main_goal`, `status` (`draft`|`confirmed`|`closed`), `closing_summary`, `timestamps`.
  - **Constraint**: `UNIQUE(user_id, week_start_date)`.
- `weekly_plan_tasks`: `id`, `weekly_plan_id` (FK), `task_id` (FK), `assigned_date` (`DATE` nullable), `sort_order`, `timestamps`.
  - **Constraint**: `UNIQUE(weekly_plan_id, task_id)`.
- `monthly_plans`: `id`, `user_id`, `year` (`SMALLINT UNSIGNED`), `month` (`TINYINT UNSIGNED`), `main_goal`, `status` (`draft`|`confirmed`|`closed`), `closing_summary`, `timestamps`.
  - **Constraint**: `UNIQUE(user_id, year, month)`.
- `monthly_plan_tasks`: `id`, `monthly_plan_id` (FK), `task_id` (FK), `target_week_number` (`TINYINT UNSIGNED` nullable), `sort_order`, `timestamps`.
  - **Constraint**: `UNIQUE(monthly_plan_id, task_id)`.
- `task_rollovers`: `id`, `user_id`, `task_id` (FK), `from_date` (`DATE`), `to_date` (`DATE`), `trigger_type` (`auto`|`manual`|`reconcile`), `reason` (nullable), `created_at`.
  - **Constraint**: `UNIQUE(task_id, from_date, to_date)`. Index: `(user_id, to_date)`.

### Nhóm 5: Thời gian, Ghi chú, Tìm kiếm, Thông báo & Hệ thống
- `time_entries`: `id`, `user_id`, `task_id` (nullable FK), `mode` (`timer`|`pomodoro`|`manual`), `started_at` (`DATETIME`), `paused_at` (`DATETIME` nullable), `ended_at` (`DATETIME` nullable), `accumulated_seconds` (`INT UNSIGNED`, default 0), `duration_seconds` (`INT UNSIGNED`, default 0), `note`, `is_manual_edited` (bool, default false), `timestamps`. Index: `(user_id, ended_at)`, `(user_id, started_at)`.
- `task_reminders`: `id`, `user_id`, `task_id` (FK), `remind_at` (`DATETIME`), `channel` (`app`|`email`|`both`), `status` (`pending`|`sent`|`cancelled`), `sent_at` (`DATETIME` nullable), `timestamps`. Index: `(status, remind_at)`.
- `notes`: `id`, `user_id`, `project_id` (nullable FK), `task_id` (nullable FK), `note_date` (`DATE` nullable), `title`, `content`, `is_pinned` (bool, default false), `timestamps`, `softDeletes`.
- `saved_filters`: `id`, `user_id`, `name`, `criteria` (json), `sort_order`, `timestamps`.
- `notifications`: Bảng chuẩn Laravel (`id` uuid, `type`, `notifiable`, `data`, `read_at`, `timestamps`).
- `notification_preferences`: `id`, `user_id` (unique FK), `email_enabled` (bool), `daily_plan_reminder_enabled` (bool), `daily_plan_reminder_time` (`TIME` default `08:00:00`), `daily_incomplete_report_enabled` (bool), `daily_incomplete_report_time` (`TIME` default `22:00:00`), `deadline_reminder_enabled` (bool), `overdue_reminder_enabled` (bool), `repeated_rollover_alert_enabled` (bool), `weekly_report_enabled` (bool), `monthly_report_enabled` (bool), `timestamps`.
- `notification_deliveries`: `id`, `user_id`, `type`, `idempotency_key` (`VARCHAR(191)` unique), `channel` (`email`), `recipient`, `status` (`pending`|`processing`|`sent`|`failed`|`unknown`), `attempts` (`TINYINT UNSIGNED`, default 0), `last_error` (`TEXT` nullable), `sent_at` (`DATETIME` nullable), `payload_meta` (json nullable), `timestamps`.
- `scheduler_runs`: `id`, `command_name`, `run_key` (`VARCHAR(191)`), `status` (`running`|`completed`|`failed`), `processed_count` (`INT UNSIGNED`, default 0), `skipped_count` (`INT UNSIGNED`, default 0), `failed_count` (`INT UNSIGNED`, default 0), `duration_ms` (`INT UNSIGNED` nullable), `meta` (json nullable), `started_at`, `finished_at`. Unique: `(command_name, run_key)`.
- `jobs`, `failed_jobs`: Chuẩn Laravel.
