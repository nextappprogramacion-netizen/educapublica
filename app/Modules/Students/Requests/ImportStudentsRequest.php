<?php

namespace App\Modules\Students\Requests;

use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Foundation\Http\FormRequest;

class ImportStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || ! app(TenantPermissions::class)->allows($user, 'students.import')) {
            return false;
        }

        app(TenantContext::class)->idOrFail();

        return true;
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
