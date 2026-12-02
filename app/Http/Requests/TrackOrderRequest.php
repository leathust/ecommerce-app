<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrackOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'order_code' => ['required', 'string', 'max:50'],
            'identifier' => ['required', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'order_code' => is_string($this->order_code) ? trim($this->order_code) : $this->order_code,
            'identifier' => is_string($this->identifier) ? trim($this->identifier) : $this->identifier,
        ]);
    }
}
