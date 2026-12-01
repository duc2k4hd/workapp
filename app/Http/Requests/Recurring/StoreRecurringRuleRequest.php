<?php

declare(strict_types=1);

namespace App\Http\Requests\Recurring;

use App\Enums\RecurrenceFrequency;
use App\Enums\TaskPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRecurringRuleRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'project_id' => ['nullable', 'integer'],
            'goal_id' => ['nullable', 'integer'],
            'priority' => ['nullable', Rule::in(TaskPriority::values())],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:10080'],
            'frequency' => ['required', Rule::in(RecurrenceFrequency::values())],
            'interval_value' => ['nullable', 'integer', 'min:1', 'max:365'],
            'days_of_week' => ['nullable', 'array'],
            'days_of_week.*' => ['integer', 'between:1,7'],
            'day_of_month' => ['nullable', 'integer', 'between:1,31'],
            'month_of_year' => ['nullable', 'integer', 'between:1,12'],
            'month_end_policy' => ['nullable', Rule::in(['skip', 'last_day'])],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'max_occurrences' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'skip_if_previous_incomplete' => ['nullable', 'boolean'],
            'auto_rollover' => ['nullable', 'boolean'],
            'edit_scope' => ['nullable', Rule::in(['rule_only', 'from_now'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Vui lòng nhập tiêu đề công việc định kỳ.',
            'start_date.required' => 'Vui lòng chọn ngày bắt đầu.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
        ];
    }
}
