<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateMemeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'prompt' => ['required', 'string', 'max:500'],
            'language' => ['nullable', 'string', 'max:10'],
            'tone' => ['nullable', Rule::in(['funny', 'sarcastic', 'wholesome', 'dark', 'random'])],
            'templateId' => ['nullable', 'string'],
            'generateImageMode' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'generateImageMode' => $this->boolean('generateImageMode', true),
            'language' => $this->input('language', 'en'),
            'tone' => $this->input('tone', 'funny'),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }
}
