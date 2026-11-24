<?php

namespace App\Modules\Students\Requests;

use App\Modules\Students\Models\Student;
use Illuminate\Foundation\Http\FormRequest;

class ImportStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('import', Student::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Debe seleccionar un archivo Excel o CSV.',
            'file.mimes' => 'El archivo debe tener formato .xlsx, .xls o .csv.',
            'file.max' => 'El tamaño máximo del archivo es de 10 MB.',
        ];
    }
}
