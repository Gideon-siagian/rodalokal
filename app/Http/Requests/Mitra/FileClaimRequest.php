<?php

namespace App\Http\Requests\Mitra;

use Illuminate\Foundation\Http\FormRequest;

class FileClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (int) $this->route('booking')->partner_id === (int) \Illuminate\Support\Facades\Auth::guard('partner')->id();
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1000', 'max:'.(int) $this->route('booking')->deposit],
            'description' => ['required', 'string', 'min:10', 'max:500'],
            'photos' => ['required', 'array', 'min:1', 'max:4'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.max' => 'Nilai klaim tidak boleh melebihi deposit.',
            'amount.min' => 'Nilai klaim minimal Rp1.000.',
            'description.min' => 'Jelaskan kerusakannya minimal 10 karakter.',
            'photos.required' => 'Lampirkan minimal satu foto bukti.',
            'photos.max' => 'Maksimal 4 foto.',
            'photos.*.image' => 'Foto bukti harus berupa gambar (JPG, PNG, atau WebP).',
            'photos.*.mimes' => 'Foto bukti harus berupa gambar (JPG, PNG, atau WebP).',
            'photos.*.max' => 'Ukuran setiap foto paling besar 4 MB.',
        ];
    }
}
