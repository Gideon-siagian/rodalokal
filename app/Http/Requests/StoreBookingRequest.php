<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $needsKyc = ! $this->user()->isKycVerified();

        $endRules = ['required', 'date', 'after:start_date'];
        try {
            $endRules[] = 'before_or_equal:'.Carbon::parse((string) $this->input('start_date'))->addDays(30)->toDateString();
        } catch (\Throwable) {
            // start_date tidak valid: aturan start_date yang melaporkannya.
        }

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^(\+62|62|0)8[0-9\s\-]{7,14}$/'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => $endRules,
            'deliver' => ['nullable', 'boolean'],
            'delivery_address' => ['nullable', 'required_if:deliver,1', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['required', Rule::in(['qris', 'va', 'ewallet'])],
            'gps_consent' => ['accepted'],
            'ktp' => [Rule::requiredIf($needsKyc), 'nullable', 'image', 'max:4096'],
            'selfie' => [Rule::requiredIf($needsKyc), 'nullable', 'image', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'end_date.before_or_equal' => 'Lama sewa maksimal 30 hari.',
            'gps_consent.accepted' => 'Centang persetujuan pelacakan GPS selama masa sewa untuk melanjutkan.',
            'phone.regex' => 'Nomor HP belum benar. Gunakan format 08xx atau +628xx.',
            'ktp.required' => 'Unggah foto KTP untuk verifikasi identitas.',
            'selfie.required' => 'Unggah selfie dengan KTP untuk verifikasi identitas.',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'delivery_address.required_if' => 'Isi alamat antar, atau hapus centang antar.',
        ];
    }
}
