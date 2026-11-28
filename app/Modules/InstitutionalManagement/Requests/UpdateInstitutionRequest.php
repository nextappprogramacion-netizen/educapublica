<?php

namespace App\Modules\InstitutionalManagement\Requests;

use App\Modules\Attendance\Enums\UnclosedDeparturePolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateInstitutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $upperFields = [
            'name',
            'trade_name',
            'modular_code',
            'local_code',
            'ruc',
            'country',
            'department',
            'province',
            'district',
            'address',
            'reference',
            'phone',
        ];

        $merged = [];
        foreach ($upperFields as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $merged[$field] = mb_strtoupper(trim($this->input($field)), 'UTF-8');
            }
        }
        if ($this->has('email') && is_string($this->input('email'))) {
            $merged['email'] = mb_strtolower(trim($this->input('email')), 'UTF-8');
        }
        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'trade_name' => ['nullable', 'string', 'max:255'],
            'modular_code' => ['nullable', 'string', 'max:50'],
            'local_code' => ['nullable', 'string', 'max:50'],
            'ruc' => ['nullable', 'string', 'regex:/^(10|20)[0-9]{9}$/'],
            'country' => ['required', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'website' => ['nullable', 'url', 'max:255'],
            'entry_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'early_exit_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'unclosed_departure_policy' => ['nullable', 'string', new Enum(UnclosedDeparturePolicy::class)],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre institucional es obligatorio.',
            'address.required' => 'La dirección es obligatoria.',
            'ruc.regex' => 'El RUC debe tener 11 dígitos y comenzar con 10 o 20.',
            'email.email' => 'El formato del correo institucional es inválido.',
            'website.url' => 'El sitio web debe ser una URL válida.',
            'logo.image' => 'El archivo del logo debe ser una imagen válida.',
            'logo.mimes' => 'El logo solo puede ser en formato PNG, JPG, JPEG o WEBP.',
            'logo.max' => 'El logo no puede exceder los 2MB de tamaño.',
        ];
    }
}
