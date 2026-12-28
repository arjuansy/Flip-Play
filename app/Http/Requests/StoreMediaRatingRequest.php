<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMediaRatingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'score' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'score.required' => 'Nilai rating wajib dipilih.',
            'score.integer' => 'Nilai rating harus berupa bilangan bulat 1 sampai 5.',
            'score.min' => 'Nilai rating minimal adalah 1 (Sangat Buruk).',
            'score.max' => 'Nilai rating maksimal adalah 5 (Sangat Baik).',
            'review.string' => 'Ulasan harus berupa teks.',
            'review.max' => 'Ulasan maksimal 500 karakter.',
        ];
    }
}
