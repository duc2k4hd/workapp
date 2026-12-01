<?php

declare(strict_types=1);

namespace App\Http\Requests\DailyPlans;

use App\Enums\DailyPlanTaskSource;
use App\Enums\TaskPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddDailyPlanTaskRequest extends FormRequest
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
            'planned_date' => ['required', 'date_format:Y-m-d'],
            'task_id' => ['nullable', 'integer'],
            'title' => ['required_without:task_id', 'nullable', 'string', 'max:255'],
            'priority' => ['nullable', Rule::in(TaskPriority::values())],
            'project_id' => ['nullable', 'integer'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:10080'],
            'source' => ['nullable', Rule::in(array_column(DailyPlanTaskSource::cases(), 'value'))],
            'is_top_priority' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'planned_date.required' => 'Vui lòng chọn ngày lập kế hoạch.',
            'title.required_without' => 'Vui lòng nhập tiêu đề công việc mới hoặc chọn công việc có sẵn.',
        ];
    }
}
