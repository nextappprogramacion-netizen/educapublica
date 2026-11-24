<?php

namespace App\Modules\QrIdentification\Requests;

use App\Modules\QrIdentification\Models\StudentQrCode;
use Illuminate\Foundation\Http\FormRequest;

class RevokeStudentQrRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('revoke', StudentQrCode::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'El motivo de revocación o regeneración es obligatorio.',
            'reason.min' => 'El motivo debe tener al menos 3 caracteres.',
            'reason.max' => 'El motivo no debe exceder los 500 caracteres.',
        ];
    }
}
