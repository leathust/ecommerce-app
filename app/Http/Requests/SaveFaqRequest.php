<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can($this->route('faq') ? 'faqs.update' : 'faqs.create') === true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['question_vi', 'question_en', 'answer_vi', 'answer_en'] as $field) {
            if ($this->has($field)) {
                $normalized[$field] = trim((string) $this->input($field));
            }
        }

        if ($this->has('sort_order')) {
            $normalized['sort_order'] = $this->input('sort_order');
        }

        if ($this->has('status')) {
            $rawStatus = $this->input('status');
            $validBoolean = is_bool($rawStatus)
                || in_array($rawStatus, [0, 1, '0', '1', 'true', 'false'], true);
            $normalized['status'] = $validBoolean ? $this->boolean('status') : $rawStatus;
        }

        $this->merge($normalized);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $plainText = ['string', 'not_regex:/<[^>]+>/'];

        return [
            'question_vi' => ['required', ...$plainText, 'max:500'],
            'question_en' => ['required', ...$plainText, 'max:500'],
            'answer_vi' => ['required', ...$plainText, 'max:10000'],
            'answer_en' => ['required', ...$plainText, 'max:10000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'status' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            '*.not_regex' => 'FAQ chỉ nhận nội dung plain text, không nhận thẻ HTML.',
        ];
    }
}
