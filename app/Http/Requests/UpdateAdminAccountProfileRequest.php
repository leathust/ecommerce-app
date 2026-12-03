<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAdminAccountProfileRequest extends FormRequest
{
    protected $errorBag = 'profile';

    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->isActive() && $user->isAdmin();
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'first_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'last_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Tên hiển thị không được để trống.',
            'name.string' => 'Tên hiển thị không hợp lệ.',
            'name.max' => 'Tên hiển thị không được vượt quá 255 ký tự.',
            'first_name.string' => 'Tên không hợp lệ.',
            'first_name.max' => 'Tên không được vượt quá 100 ký tự.',
            'last_name.string' => 'Họ không hợp lệ.',
            'last_name.max' => 'Họ không được vượt quá 100 ký tự.',
            'phone.string' => 'Số điện thoại không hợp lệ.',
            'phone.max' => 'Số điện thoại không được vượt quá 30 ký tự.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['name', 'first_name', 'last_name', 'phone'] as $field) {
            if ($this->exists($field)) {
                $normalized[$field] = $this->normalizeText($this->input($field));
            }
        }

        $this->merge($normalized);
    }

    private function normalizeText(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $normalized = trim((string) preg_replace('/\s+/u', ' ', $value));

        return $normalized === '' ? null : $normalized;
    }
}
