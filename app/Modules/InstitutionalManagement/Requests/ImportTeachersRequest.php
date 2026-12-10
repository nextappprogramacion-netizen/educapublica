<?php

namespace App\Modules\InstitutionalManagement\Requests;

use App\Support\Tenancy\TenantPermissions;
use Illuminate\Foundation\Http\FormRequest;

class ImportTeachersRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && app(TenantPermissions::class)->allows($user, 'institutional.teachers.import');
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Debe seleccionar un archivo Excel o CSV.',
            'file.mimes' => 'El archivo debe tener formato .xlsx, .xls o .csv.',
            'file.max' => 'El tamaño máximo del archivo es de 10 MB.',
        ];
    }
}
