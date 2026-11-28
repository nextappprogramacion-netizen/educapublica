<?php

namespace App\Modules\Attendance\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterMovementRequest extends FormRequest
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
            'qr_token' => ['required', 'string'],
            'gate_id' => ['required', 'integer', 'exists:attendance_gates,id'],
            'idempotency_key' => ['nullable', 'uuid'],
            'source' => ['nullable', 'string', Rule::in(['SCANNER', 'CAMERA', 'MANUAL'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'qr_token.required' => 'El código o token QR es obligatorio.',
            'gate_id.required' => 'Debe seleccionar una puerta o punto de control.',
            'gate_id.exists' => 'El punto de control seleccionado no existe.',
            'idempotency_key.uuid' => 'La clave de idempotencia debe ser un UUID válido.',
            'source.in' => 'El origen de escaneo no es válido.',
        ];
    }
}
