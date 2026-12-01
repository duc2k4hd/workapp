<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'email_notifications_enabled' => ['boolean'],
            'daily_plan_reminder_enabled' => ['boolean'],
            'daily_plan_reminder_time' => ['required', 'date_format:H:i'],
            'daily_incomplete_report_enabled' => ['boolean'],
            'daily_incomplete_report_time' => ['required', 'date_format:H:i'],
            'deadline_reminder_enabled' => ['boolean'],
            'deadline_reminder_minutes_before' => ['nullable', 'integer', 'min:5', 'max:1440'],
            'overdue_reminder_enabled' => ['boolean'],
            'repeated_rollover_alert_enabled' => ['boolean'],
            'weekly_report_enabled' => ['boolean'],
            'monthly_report_enabled' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'daily_plan_reminder_time.date_format' => 'Giờ nhắc lập kế hoạch phải theo định dạng HH:mm.',
            'daily_incomplete_report_time.date_format' => 'Giờ nhắc việc chưa hoàn thành phải theo định dạng HH:mm.',
        ];
    }
}
