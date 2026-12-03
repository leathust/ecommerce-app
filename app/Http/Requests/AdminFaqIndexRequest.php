<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminFaqIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('faqs.view') === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['published', 'unpublished'])],
        ];
    }
}
