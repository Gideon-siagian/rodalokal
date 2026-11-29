<?php

namespace App\Http\Requests\Mitra;

use App\Http\Requests\Mitra\Concerns\ValidatesCityZone;
use App\Models\City;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class RegisterPartnerRequest extends FormRequest
{
    use ValidatesCityZone;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:partners,email'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:100'],
            'city_id' => ['required', 'exists:cities,id'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->checkCityZone($validator, City::find($this->integer('city_id'))),
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama rental', 'lat' => 'titik lokasi', 'lng' => 'titik lokasi'];
    }
}
