<?php

namespace App\Modules\QrIdentification\Requests;

use App\Modules\QrIdentification\Models\StudentQrCode;
use Illuminate\Foundation\Http\FormRequest;

class GenerateStudentQrRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('generate', StudentQrCode::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
