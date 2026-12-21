<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pengguna_id' => ['required', 'integer', 'exists:users,id'],
            'media_id' => [
                'required',
                'integer',
                Rule::exists('contents', 'id')->where('content_type', 'media'),
            ],
        ];
    }
}
