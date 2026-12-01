<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkSettingsRequest extends FormRequest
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
            'default_task_status' => ['required', Rule::in([TaskStatus::Pending->value, TaskStatus::InProgress->value])],
            'default_task_priority' => ['required', Rule::in(TaskPriority::values())],
            'auto_rollover_enabled' => ['boolean'],
            'rollover_on_weekends' => ['boolean'],
            'working_days' => ['required', 'array', 'min:1'],
            'working_days.*' => ['integer', 'between:1,7'],
            'auto_complete_parent' => ['boolean'],
            'default_estimated_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
            'week_start_day' => ['required', 'integer', Rule::in([1, 7])],
            'trash_retention_days' => ['required', 'integer', 'min:7', 'max:365'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'working_days.required' => 'Vui lòng chọn ít nhất một ngày làm việc trong tuần.',
            'working_days.min' => 'Vui lòng chọn ít nhất một ngày làm việc trong tuần.',
            'default_estimated_minutes.min' => 'Thời lượng mặc định tối thiểu 5 phút.',
            'default_estimated_minutes.max' => 'Thời lượng mặc định tối đa 1440 phút.',
            'trash_retention_days.min' => 'Thời gian giữ dữ liệu trong thùng rác tối thiểu 7 ngày.',
        ];
    }
}
