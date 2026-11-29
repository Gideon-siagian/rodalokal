<?php

namespace App\Http\Requests\Mitra;

use App\Http\Requests\Mitra\Concerns\ValidatesCityZone;
use App\Models\Partner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProfileRequest extends FormRequest
{
    use ValidatesCityZone;

    public const RESPONSE_LABELS = ['± 5 menit', '± 10 menit', '± 15 menit', '± 30 menit', '± 60 menit'];

    public function authorize(): bool
    {
        return $this->partner() !== null;
    }

    /** Pilihan waktu balas; label lama mitra (mis. dari seeder) tetap boleh dipertahankan. */
    public static function responseOptions(Partner $partner): array
    {
        return array_values(array_unique([...self::RESPONSE_LABELS, $partner->response_label]));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:100'],
            'response_label' => ['required', Rule::in(self::responseOptions($this->partner()))],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkCityZone($validator, $this->partner()->city)];
    }

    public function attributes(): array
    {
        return ['name' => 'nama rental', 'response_label' => 'waktu balas', 'lat' => 'titik lokasi', 'lng' => 'titik lokasi'];
    }

    private function partner(): ?Partner
    {
        return Auth::guard('partner')->user();
    }
}
