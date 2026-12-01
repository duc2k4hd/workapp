<?php

declare(strict_types=1);

namespace App\Http\Requests\DailyPlans;

use Illuminate\Foundation\Http\FormRequest;

class CloseDailyPlanRequest extends FormRequest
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
            'closing_summary' => ['nullable', 'string', 'max:5000'],
            'self_rating' => ['nullable', 'integer', 'between:1,5'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'self_rating.between' => 'Điểm tự đánh giá cuối ngày phải từ 1 đến 5.',
        ];
    }
}
