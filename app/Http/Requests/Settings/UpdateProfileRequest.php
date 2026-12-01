<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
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
        $maxAvatarKb = (int) config('workapp.upload.max_avatar_size_kb', 2048);
        $allowedMimes = implode(',', (array) config('workapp.upload.allowed_avatar_mimes', ['jpg', 'jpeg', 'png', 'webp']));

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:191',
                Rule::unique('users', 'email')->ignore($this->user()?->id),
            ],
            'notification_email' => ['nullable', 'string', 'email', 'max:191'],
            'avatar' => ['nullable', 'image', "mimes:{$allowedMimes}", "max:{$maxAvatarKb}"],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập họ tên.',
            'email.required' => 'Vui lòng nhập email đăng nhập.',
            'email.email' => 'Email đăng nhập không đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng.',
            'notification_email.email' => 'Email nhận thông báo không đúng định dạng.',
            'avatar.image' => 'Tệp tải lên phải là hình ảnh.',
            'avatar.mimes' => 'Ảnh đại diện chỉ hỗ trợ định dạng JPG, PNG hoặc WebP.',
            'avatar.max' => 'Ảnh đại diện không được vượt quá 2MB.',
        ];
    }
}
