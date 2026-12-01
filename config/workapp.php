<?php

declare(strict_types=1);

return [
    'brand_name' => 'Work App',

    'site_title' => 'Quản Lý Công Việc Hàng Ngày Chi Tiết & Tiện Lợi | Work App',

    'domain' => env('WORKAPP_DOMAIN', 'https://workapp.id.vn'),

    'timezone' => env('WORKAPP_TIMEZONE', 'Asia/Ho_Chi_Minh'),

    'locale' => env('APP_LOCALE', 'vi'),

    'formats' => [
        'date' => 'd/m/Y',
        'time' => 'H:i',
        'datetime' => 'd/m/Y H:i',
    ],

    'week_start_day' => 1, // Thứ Hai (ISO-8601: 1 = Monday)

    'trash_retention_days' => (int) env('WORKAPP_TRASH_RETENTION_DAYS', 30),

    'rollover' => [
        'default_time' => '00:00',
        'on_weekends' => true,
    ],

    'notifications' => [
        'daily_plan_reminder_time' => '08:00',
        'daily_incomplete_report_time' => '22:00',
        'repeated_rollover_threshold' => 3,
    ],

    'upload' => [
        'max_avatar_size_kb' => 2048,
        'max_file_size_kb' => 10240,
        'allowed_avatar_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'allowed_attachment_mimes' => [
            'jpg', 'jpeg', 'png', 'webp', 'gif',
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'md', 'zip',
        ],
    ],

    'auth' => [
        'login_rate_limit_max_attempts' => 5,
        'login_rate_limit_decay_seconds' => 60,
        'min_password_length' => 10,
        'remember_duration_minutes' => 30 * 24 * 60, // 30 ngày
        'super_admin_email' => env('WORKAPP_SUPER_ADMIN_EMAIL', 'admin@workapp.ap.vn'),
    ],
];
