<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppearanceSettingsRequest extends FormRequest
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
            'density_mode' => ['required', Rule::in(['comfortable', 'compact'])],
            'sidebar_collapsed' => ['boolean'],
            'default_view' => ['required', Rule::in(['list', 'kanban', 'compact'])],
            'default_landing_route' => ['nullable', Rule::in(['dashboard', 'daily-plan.index', 'tasks.index', 'calendar.index', 'focus.index', 'reports.index'])],
        ];
    }
}
