<?php

namespace App\Http\Requests\Mitra;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'plate' => strtoupper(preg_replace('/\s+/', ' ', trim((string) $this->input('plate')))),
        ]);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['motor', 'mobil'])],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['required', 'integer', 'between:2000,'.(now()->year + 1)],
            'transmission' => ['required', Rule::in(['Matic', 'Manual'])],
            'capacity_label' => ['required', 'string', 'max:30'],
            'price_per_day' => ['required', 'integer', 'min:10000', 'max:10000000'],
            'deposit' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'delivery_mode' => ['required', Rule::in(['tidak', 'gratis', 'bayar'])],
            'delivery_fee' => ['nullable', 'required_if:delivery_mode,bayar', 'integer', 'min:1000', 'max:1000000'],
            'with_driver' => ['nullable', 'boolean'],
            'plate' => ['required', 'string', 'max:15', 'regex:/^[A-Z]{1,2} \d{1,4} [A-Z]{1,3}$/'],
            'features' => ['nullable', 'string', 'max:200'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'plate.regex' => 'Format plat seperti AB 1234 CD.',
            'photo.image' => 'Foto harus berupa gambar (JPG, PNG, atau WebP).',
            'photo.mimes' => 'Foto harus berupa gambar (JPG, PNG, atau WebP).',
            'photo.max' => 'Ukuran foto paling besar 4 MB.',
            'delivery_fee.required_if' => 'Isi biaya antar, atau pilih "Gratis" / "Tidak antar".',
        ];
    }

    /** Atribut siap simpan ke model Vehicle. */
    public function toAttributes(): array
    {
        $data = $this->validated();

        return [
            'type' => $data['type'],
            'model' => $data['model'],
            'year' => (int) $data['year'],
            'transmission' => $data['transmission'],
            'capacity_label' => $data['capacity_label'],
            'price_per_day' => (int) $data['price_per_day'],
            'deposit' => (int) ($data['deposit'] ?? 0),
            'delivery_fee' => match ($data['delivery_mode']) {
                'tidak' => null,
                'gratis' => 0,
                'bayar' => (int) $data['delivery_fee'],
            },
            'with_driver' => $data['type'] === 'mobil' && (bool) ($data['with_driver'] ?? false),
            'plate' => $data['plate'],
            'features' => array_values(array_filter(array_map('trim', explode(',', $data['features'] ?? '')))),
        ];
    }
}
