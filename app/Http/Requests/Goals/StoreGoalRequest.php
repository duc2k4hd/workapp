<?php

declare(strict_types=1);

namespace App\Http\Requests\Goals;

use App\Enums\GoalHorizon;
use App\Enums\GoalProgressMode;
use App\Enums\GoalStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGoalRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'reason' => ['nullable', 'string', 'max:5000'],
            'horizon' => ['required', Rule::in(GoalHorizon::values())],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'deadline' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'success_criteria' => ['nullable', 'string', 'max:5000'],
            'progress_mode' => ['required', Rule::in(GoalProgressMode::values())],
            'target_value' => ['required_if:progress_mode,metric', 'nullable', 'numeric', 'gt:0'],
            'current_value' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:30'],
            'manual_progress' => ['nullable', 'integer', 'between:0,100'],
            'status' => ['nullable', Rule::in(GoalStatus::values())],
            'evaluation_note' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Vui lòng nhập tên mục tiêu.',
            'deadline.after_or_equal' => 'Hạn hoàn thành phải lớn hơn hoặc bằng ngày bắt đầu.',
            'target_value.required_if' => 'Vui lòng nhập giá trị mục tiêu khi theo dõi định lượng.',
            'target_value.gt' => 'Giá trị mục tiêu phải lớn hơn 0.',
            'manual_progress.between' => 'Tiến độ thủ công phải từ 0 đến 100%.',
        ];
    }
}
