<?php

namespace App\Modules\Students\Requests;

use App\Modules\Students\Models\Student;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Foundation\Http\FormRequest;

class ChangeStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || ! app(TenantPermissions::class)->allows($user, 'students.change_status')) {
            return false;
        }

        $student = $this->route('student');
        abort_unless($student instanceof Student && (int) $student->institution_id === app(TenantContext::class)->idOrFail(), 404);

        return true;
    }

    protected function prepareForValidation(): void
    {
        $input = [];
        if ($this->has('status') && is_string($this->input('status'))) {
            $input['status'] = strtoupper(trim($this->input('status')));
        }
        if ($this->has('reason') && is_string($this->input('reason'))) {
            $input['reason'] = mb_strtoupper(trim($this->input('reason')), 'UTF-8');
        }
        if (! empty($input)) {
            $this->merge($input);
        }
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:ACTIVE,INACTIVE,WITHDRAWN'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'El estado es obligatorio.',
            'status.in' => 'El estado seleccionado no es válido.',
            'reason.required' => 'Debe registrar el motivo del cambio de estado.',
            'reason.min' => 'El motivo debe tener al menos 3 caracteres.',
        ];
    }
}
