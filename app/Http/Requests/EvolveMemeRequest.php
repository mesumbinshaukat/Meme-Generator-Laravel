<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EvolveMemeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'memeId' => ['required', 'string'],
            'feedback' => ['nullable', 'string', 'max:200'],
            'mutationType' => ['nullable', Rule::in(['variation', 'tone-shift', 'format-change', 'template-swap'])],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
