<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ShareMemeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'memeId' => ['required', 'string'],
            'expiresIn' => ['nullable', 'integer', 'min:3600', 'max:2592000'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
