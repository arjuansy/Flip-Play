<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMediaRequest extends FormRequest
{
    public const ALLOWED_JENIS = [
        'Film',
        'Anime',
        'Drama',
        'Manga',
        'Light Novel',
    ];

    public const ALLOWED_STATUS = [
        'Ongoing',
        'Completed',
        'Hiatus',
        'Upcoming',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isPatch = $this->isMethod('PATCH') || strtoupper((string) $this->input('_method')) === 'PATCH';
        $mediaId = $this->route('media')?->id;

        return [
            'judul' => [
                $isPatch ? 'sometimes' : 'required',
                'string',
                'min:2',
                'max:255',
                Rule::unique('media', 'judul')->ignore($mediaId),
            ],
            'jenis' => [
                $isPatch ? 'sometimes' : 'required',
                'string',
                'max:100',
                Rule::in(self::ALLOWED_JENIS),
            ],
            'genre' => ['nullable', 'string', 'max:100'],
            'tahun' => ['nullable', 'integer', 'between:1888,2100'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'status_rilis' => ['nullable', 'string', Rule::in(self::ALLOWED_STATUS)],
            'studio_author' => ['nullable', 'string', 'max:150'],
            'format_info' => ['nullable', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'cover' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Judul konten wajib diisi.',
            'judul.min' => 'Judul konten minimal 2 karakter.',
            'judul.unique' => 'Judul konten sudah terdaftar di FlipPlay.',
            'jenis.required' => 'Jenis/kategori konten wajib dipilih.',
            'jenis.in' => 'Jenis media harus salah satu dari: Film, Anime, Drama, Manga, atau Light Novel.',
            'tahun.integer' => 'Tahun rilis harus berupa angka.',
            'tahun.between' => 'Tahun rilis harus berada di antara 1888 hingga 2100.',
            'rating.integer' => 'Rating harus berupa bilangan bulat 1 hingga 5.',
            'rating.between' => 'Rating harus berada di antara 1 hingga 5.',
            'status_rilis.in' => 'Status rilis harus salah satu dari: Ongoing, Completed, Hiatus, atau Upcoming.',
            'studio_author.max' => 'Nama studio/sutradara/penulis maksimal 150 karakter.',
            'format_info.max' => 'Info durasi/episode/volume maksimal 100 karakter.',
            'cover.image' => 'File cover harus berupa gambar yang valid.',
            'cover.mimes' => 'Format gambar cover harus JPG, JPEG, PNG, atau WEBP.',
            'cover.max' => 'Ukuran file cover maksimal 2 MB.',
        ];
    }
}
