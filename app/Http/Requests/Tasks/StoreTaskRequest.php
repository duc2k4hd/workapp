<?php

declare(strict_types=1);

namespace App\Http\Requests\Tasks;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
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
            'description' => ['nullable', 'string', 'max:10000'],
            'note' => ['nullable', 'string', 'max:10000'],
            'project_id' => ['nullable', 'integer'],
            'goal_id' => ['nullable', 'integer'],
            'parent_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(TaskStatus::values())],
            'priority' => ['nullable', Rule::in(TaskPriority::values())],
            'scheduled_date' => ['nullable', 'date_format:Y-m-d'],
            'scheduled_start_time' => ['nullable', 'date_format:H:i'],
            'scheduled_end_time' => ['nullable', 'date_format:H:i', 'after_or_equal:scheduled_start_time'],
            'deadline' => ['nullable', 'date'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:10080'],
            'auto_rollover' => ['nullable', 'boolean'],
            'is_pinned' => ['nullable', 'boolean'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer'],
            'checklists' => ['nullable', 'array'],
            'checklists.*' => ['string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Vui lòng nhập tiêu đề công việc.',
            'title.max' => 'Tiêu đề công việc không vượt quá 255 ký tự.',
            'scheduled_end_time.after_or_equal' => 'Giờ kết thúc dự kiến phải lớn hơn hoặc bằng giờ bắt đầu.',
            'estimated_minutes.min' => 'Thời lượng dự kiến tối thiểu 1 phút.',
        ];
    }
}
