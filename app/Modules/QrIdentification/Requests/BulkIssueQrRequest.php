<?php

namespace App\Modules\QrIdentification\Requests;

use App\Modules\QrIdentification\Models\StudentQrCode;
use Illuminate\Foundation\Http\FormRequest;

class BulkIssueQrRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('generateBulk', StudentQrCode::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'educational_level_id' => ['nullable', 'integer', 'exists:educational_levels,id'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'exists:students,id'],
            'only_without_qr' => ['nullable', 'boolean'],
            'batch_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
