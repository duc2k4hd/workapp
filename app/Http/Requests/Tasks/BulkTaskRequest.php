<?php

declare(strict_types=1);

namespace App\Http\Requests\Tasks;

use App\Enums\TaskPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkTaskRequest extends FormRequest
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
            'task_ids' => ['required', 'array', 'min:1'],
            'task_ids.*' => ['integer'],
            'action' => ['required', Rule::in(['complete', 'reopen', 'delete', 'archive', 'unarchive', 'move_date', 'set_priority', 'move_project'])],
            'scheduled_date' => ['nullable', 'date_format:Y-m-d'],
            'priority' => ['required_if:action,set_priority', 'nullable', Rule::in(TaskPriority::values())],
            'project_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'task_ids.required' => 'Vui lòng chọn ít nhất một công việc.',
            'task_ids.min' => 'Vui lòng chọn ít nhất một công việc.',
        ];
    }
}
