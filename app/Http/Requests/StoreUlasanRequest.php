<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUlasanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isEmployer() ?? false;
    }

    /**
     * Prepare input values before running validation rules.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->komentar)) {
            $this->merge([
                'komentar' => trim($this->komentar),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'id_lamaran' => ['required', 'integer', 'exists:lamaran,id_lamaran'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * Get custom error messages for validation failures.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_lamaran.required' => 'Lamaran pekerjaan wajib dipilih.',
            'id_lamaran.integer' => 'Identitas lamaran tidak valid.',
            'id_lamaran.exists' => 'Data lamaran tidak ditemukan.',
            'rating.required' => 'Rating bintang wajib dipilih.',
            'rating.integer' => 'Rating harus berupa angka bulat antara 1 sampai 5.',
            'rating.min' => 'Rating minimal 1 bintang.',
            'rating.max' => 'Rating maksimal 5 bintang.',
            'komentar.required' => 'Komentar ulasan wajib diisi.',
            'komentar.string' => 'Komentar ulasan harus berupa teks.',
            'komentar.min' => 'Komentar ulasan minimal 5 karakter.',
            'komentar.max' => 'Komentar ulasan maksimal 1000 karakter.',
        ];
    }
}
