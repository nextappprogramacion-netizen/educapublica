<?php

namespace App\Modules\InstitutionalManagement\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\InstitutionalManagement\Models\Teacher;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TeacherController extends Controller
{
    public function __construct(private TenantContext $context, private TenantPermissions $permissions) {}

    private function authorizeTeacher(string $operation, ?Teacher $teacher = null): void
    {
        $user = request()->user();
        abort_unless($user && $this->permissions->allows($user, 'institutional.teachers.'.$operation), 403);
        abort_if($teacher && (int) $teacher->institution_id !== $this->context->idOrFail(), 404);
    }

    /**
     * Display the teachers directory view.
     */
    public function index(Request $request): Response
    {
        $this->authorizeTeacher('view');

        $teachers = Teacher::where('institution_id', $this->context->idOrFail())
            ->with([
                'educationalLevel' => fn ($query) => $query->where('institution_id', $this->context->idOrFail())->select('id', 'name', 'code'),
                'shift' => fn ($query) => $query->where('institution_id', $this->context->idOrFail())->select('id', 'name', 'code', 'start_time', 'end_time'),
                'tutorClassroomModel' => fn ($query) => $query->where('institution_id', $this->context->idOrFail())->select('id', 'educational_level_id', 'grade', 'section', 'code'),
            ])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        return Inertia::render('institutional/Teachers', [
            'teachers' => $teachers,
            'levels' => EducationalLevel::where('institution_id', $this->context->idOrFail())->active()->orderBy('id')->get(),
            'shifts' => SchoolShift::where('institution_id', $this->context->idOrFail())->active()->orderBy('start_time')->get(),
            'canManage' => $this->permissions->allows($request->user(), 'institutional.teachers.create')
                || $this->permissions->allows($request->user(), 'institutional.teachers.update')
                || $this->permissions->allows($request->user(), 'institutional.teachers.delete'),
        ]);
    }

    /**
     * Display the standalone create teacher view.
     */
    public function create(Request $request): Response
    {
        $this->authorizeTeacher('create');

        return Inertia::render('institutional/teachers/Create', $this->formPayload());
    }

    /**
     * Display the standalone edit teacher view.
     */
    public function edit(Teacher $teacher): Response
    {
        $this->authorizeTeacher('update', $teacher);

        $teacher->load([
            'educationalLevel' => fn ($query) => $query->where('institution_id', $this->context->idOrFail())->select('id', 'name', 'code'),
            'shift' => fn ($query) => $query->where('institution_id', $this->context->idOrFail())->select('id', 'name', 'code', 'start_time', 'end_time'),
            'tutorClassroomModel' => fn ($query) => $query->where('institution_id', $this->context->idOrFail())->select('id', 'educational_level_id', 'grade', 'section', 'code'),
        ]);

        return Inertia::render('institutional/teachers/Edit', [
            ...$this->formPayload($teacher),
            'teacher' => $teacher,
        ]);
    }

    /**
     * Store a newly created teacher.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeTeacher('create');

        $this->normalizeRequest($request);
        $validated = $this->validateTeacher($request);

        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('institutions/'.$this->context->idOrFail().'/teachers', 'public');
        }
        unset($validated['photo']);

        $validated = $this->applyBusinessRules($request, $validated);

        DB::transaction(function () use ($validated): void {
            if (empty($validated['code'])) {
                $validated['code'] = $this->generateNextCode();
            }

            $teacher = new Teacher($validated);
            $teacher->setAttribute('institution_id', $this->context->idOrFail());
            $teacher->save();
            $this->syncClassroomTutor($teacher, null);
        });

        return redirect()
            ->route('institutional.teachers.index')
            ->with('success', 'Docente registrado correctamente.');
    }

    /**
     * Update an existing teacher.
     */
    public function update(Request $request, Teacher $teacher): RedirectResponse
    {
        $this->authorizeTeacher('update', $teacher);

        $this->normalizeRequest($request);
        $validated = $this->validateTeacher($request, $teacher);

        if ($request->hasFile('photo')) {
            if ($teacher->photo_path) {
                Storage::disk('public')->delete($teacher->photo_path);
            }
            $validated['photo_path'] = $request->file('photo')->store('institutions/'.$this->context->idOrFail().'/teachers', 'public');
        }
        unset($validated['photo']);

        $validated = $this->applyBusinessRules($request, $validated, $teacher);

        DB::transaction(function () use ($teacher, $validated): void {
            $previousClassroomId = $teacher->tutor_classroom_id;
            $previousFullName = $teacher->full_name;

            $teacher->update($validated);
            $teacher->refresh();

            $this->syncClassroomTutor($teacher, $previousClassroomId, $previousFullName);
        });

        return redirect()
            ->route('institutional.teachers.index')
            ->with('success', 'Docente actualizado correctamente.');
    }

    /**
     * Soft-delete a teacher and release any assigned classroom tutoría.
     */
    public function destroy(Teacher $teacher): RedirectResponse
    {
        $this->authorizeTeacher('delete', $teacher);

        DB::transaction(function () use ($teacher): void {
            $previousClassroomId = $teacher->tutor_classroom_id;
            $previousFullName = $teacher->full_name;

            if ($previousClassroomId !== null) {
                $this->releaseClassroomTutor($previousClassroomId, $previousFullName);
                $teacher->forceFill([
                    'tutor_classroom_id' => null,
                    'tutor_classroom' => null,
                ])->saveQuietly();
            }

            EducationalLevel::where('institution_id', $this->context->idOrFail())->where('coordinator_teacher_id', $teacher->id)
                ->update([
                    'coordinator_teacher_id' => null,
                ]);

            $teacher->delete();
        });

        return back()->with('success', 'Docente eliminado correctamente.');
    }

    /**
     * Shared payload for create/edit teacher views.
     *
     * @return array<string, mixed>
     */
    protected function formPayload(?Teacher $editing = null): array
    {
        $institution = Institution::findOrFail($this->context->idOrFail());
        $currentYear = SchoolYear::where('institution_id', $this->context->idOrFail())->where('is_current', true)->first()
            ?? SchoolYear::where('institution_id', $this->context->idOrFail())->where('is_active', true)->first();

        $classrooms = Classroom::where('institution_id', $this->context->idOrFail())
            ->with(['educationalLevel' => fn ($query) => $query->where('institution_id', $this->context->idOrFail())->select('id', 'name', 'code'), 'shift' => fn ($query) => $query->where('institution_id', $this->context->idOrFail())->select('id', 'name')])
            ->where('is_active', true)
            ->orderBy('educational_level_id')
            ->orderBy('grade')
            ->orderBy('section')
            ->get(['id', 'educational_level_id', 'school_shift_id', 'grade', 'section', 'code', 'description', 'capacity']);

        $occupiedTutorClassrooms = Teacher::where('institution_id', $this->context->idOrFail())
            ->whereNotNull('tutor_classroom_id')
            ->when($editing !== null, fn ($q) => $q->where('id', '!=', $editing->id))
            ->get(['id', 'tutor_classroom_id', 'title', 'first_name', 'last_name'])
            ->mapWithKeys(fn (Teacher $t): array => [
                (int) $t->tutor_classroom_id => [
                    'teacher_id' => $t->id,
                    'teacher_name' => $t->full_name,
                ],
            ])
            ->all();

        return [
            'levels' => EducationalLevel::where('institution_id', $this->context->idOrFail())->active()->orderBy('id')->get(),
            'shifts' => SchoolShift::where('institution_id', $this->context->idOrFail())->active()->orderBy('start_time')->get(),
            'classrooms' => $classrooms,
            'occupiedTutorClassrooms' => $occupiedTutorClassrooms,
            'institutionName' => $institution?->trade_name ?: ($institution?->name ?: 'Institución Educativa'),
            'institutionModularCode' => $institution?->modular_code ?: '0384912',
            'currentYearName' => $currentYear?->name ?? now()->format('Y'),
            'suggestedCode' => $this->generateNextCode(),
        ];
    }

    /**
     * Validate teacher store/update payloads.
     *
     * @return array<string, mixed>
     */
    protected function validateTeacher(Request $request, ?Teacher $teacher = null): array
    {
        $isUpdate = $teacher !== null;
        $documentType = (string) $request->input('document_type', 'DNI');

        $validated = $request->validate([
            'code' => [
                $isUpdate ? 'required' : 'nullable',
                'string',
                'max:30',
                Rule::unique('teachers', 'code')->where('institution_id', $this->context->idOrFail())->ignore($teacher?->id)->whereNull('deleted_at'),
            ],
            'plaza_code' => ['nullable', 'string', 'max:60'],
            'document_type' => ['required', 'string', Rule::in(['DNI', 'CE', 'PASAPORTE'])],
            'document_number' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('teachers', 'document_number')->where('institution_id', $this->context->idOrFail())->ignore($teacher?->id)->whereNull('deleted_at'),
                function (string $attribute, mixed $value, \Closure $fail) use ($documentType): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $doc = (string) $value;
                    if ($documentType === 'DNI' && preg_match('/^\d{8}$/', $doc) !== 1) {
                        $fail('El DNI debe contener exactamente 8 dígitos numéricos.');
                    } elseif ($documentType === 'CE' && preg_match('/^[A-Z0-9]{9,12}$/', $doc) !== 1) {
                        $fail('El Carnet de Extranjería debe tener entre 9 y 12 caracteres alfanuméricos.');
                    } elseif ($documentType === 'PASAPORTE' && preg_match('/^[A-Z0-9]{6,15}$/', $doc) !== 1) {
                        $fail('El Pasaporte debe tener entre 6 y 15 caracteres alfanuméricos.');
                    }
                },
            ],
            'title' => ['nullable', 'string', 'max:20'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'specialty' => ['nullable', 'string', 'max:120'],
            'sub_specialty' => ['nullable', 'string', 'max:150'],
            'tutor_classroom' => ['nullable', 'string', 'max:60'],
            'tutor_classroom_id' => [
                'nullable',
                'integer',
                Rule::exists('classrooms', 'id')->where('institution_id', $this->context->idOrFail()),
                Rule::unique('teachers', 'tutor_classroom_id')->where('institution_id', $this->context->idOrFail())->ignore($teacher?->id)->whereNull('deleted_at'),
            ],
            'assigned_sections' => ['nullable', 'array', 'max:20'],
            'assigned_sections.*' => ['string', 'max:25'],
            'teaching_assignments' => ['nullable', 'array', 'max:20'],
            'teaching_assignments.*.classroom_id' => ['nullable', 'integer', Rule::exists('classrooms', 'id')->where('institution_id', $this->context->idOrFail())],
            'teaching_assignments.*.section_label' => ['nullable', 'string', 'max:80'],
            'teaching_assignments.*.area' => ['nullable', 'string', 'max:120'],
            'teaching_assignments.*.hours' => ['nullable', 'integer', 'min:0', 'max:40'],
            'teaching_assignments.*.shift' => ['nullable', 'string', 'max:40'],
            'teaching_assignments.*.room' => ['nullable', 'string', 'max:120'],
            'weekly_hours' => ['nullable', 'integer', 'min:0', 'max:60'],
            'max_weekly_hours' => ['nullable', 'integer', 'min:1', 'max:60'],
            'non_teaching_hours' => ['nullable', 'integer', 'min:0', 'max:40'],
            'educational_level_id' => ['nullable', Rule::exists('educational_levels', 'id')->where('institution_id', $this->context->idOrFail())],
            'school_shift_id' => ['nullable', Rule::exists('school_shifts', 'id')->where('institution_id', $this->context->idOrFail())],
            'contract_type' => ['required', 'string', Rule::in(['NOMBRADO', 'CONTRATADO', 'DESTACADO'])],
            'cppe_number' => ['nullable', 'string', 'max:40'],
            'cppe_enabled' => ['nullable', 'boolean'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'hire_date' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in(['ACTIVE', 'ON_LEAVE', 'INACTIVE'])],
            'workflow_stage' => ['nullable', 'string', Rule::in(['DRAFT', 'UGEL_VALIDATION', 'ACTIVE', 'INACTIVE'])],
            'siagie_status' => ['nullable', 'string', Rule::in(['VALIDATED', 'SYNCING', 'PENDING'])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'profile_data' => ['nullable', 'array'],
            'profile_data.birth_date' => ['nullable', 'date'],
            'profile_data.gender' => ['nullable', 'string', Rule::in(['MASCULINO', 'FEMENINO', 'OTRO'])],
            'profile_data.address' => ['nullable', 'string', 'max:255'],
            'profile_data.district_province' => ['nullable', 'string', 'max:120'],
            'profile_data.marital_status' => ['nullable', 'string', 'max:40'],
            'profile_data.academic_degree' => ['nullable', 'string', 'max:150'],
            'profile_data.university' => ['nullable', 'string', 'max:180'],
            'profile_data.graduation_year' => ['nullable', 'string', 'regex:/^\d{4}$/'],
            'profile_data.sunedu_registration' => ['nullable', 'string', 'max:80'],
            'profile_data.docs_dni' => ['nullable', 'boolean'],
            'profile_data.docs_degree' => ['nullable', 'boolean'],
            'profile_data.docs_police' => ['nullable', 'boolean'],
            'profile_data.docs_medical' => ['nullable', 'boolean'],
            'profile_data.modular_code' => ['nullable', 'string', 'max:30'],
            'profile_data.drelm_registry' => ['nullable', 'string', 'max:80'],
            'profile_data.ugel_rd' => ['nullable', 'string', 'max:80'],
            'profile_data.siagie_auto_sync' => ['nullable', 'boolean'],
        ], [
            'tutor_classroom_id.unique' => 'Esta sección ya tiene un docente tutor asignado.',
            'profile_data.graduation_year.regex' => 'El año de graduación debe tener 4 dígitos (ej. 2018).',
        ]);

        if (! empty($validated['teaching_assignments']) && is_array($validated['teaching_assignments'])) {
            $seenKeys = [];
            foreach ($validated['teaching_assignments'] as $idx => $row) {
                $cid = $row['classroom_id'] ?? null;
                $area = $row['area'] ?? '';
                if ($cid !== null && $area !== '') {
                    $key = "{$cid}|{$area}";
                    if (isset($seenKeys[$key])) {
                        throw ValidationException::withMessages([
                            "teaching_assignments.{$idx}.area" => 'No puede duplicar la misma sección y área curricular en la carga lectiva.',
                        ]);
                    }
                    $seenKeys[$key] = true;
                }
            }
        }

        return $validated;
    }

    /**
     * Apply derived business rules (recalculate load, align workflow/status, resolve tutor label).
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function applyBusinessRules(Request $request, array $validated, ?Teacher $existing = null): array
    {
        $validated['max_weekly_hours'] = $validated['max_weekly_hours'] ?? ($existing?->max_weekly_hours ?? 30);
        $validated['non_teaching_hours'] = $validated['non_teaching_hours'] ?? ($existing?->non_teaching_hours ?? 6);
        $validated['cppe_enabled'] = $validated['cppe_enabled'] ?? ($existing?->cppe_enabled ?? true);
        $validated['workflow_stage'] = $validated['workflow_stage'] ?? ($existing?->workflow_stage ?? 'ACTIVE');
        $validated['siagie_status'] = $validated['siagie_status'] ?? ($existing?->siagie_status ?? 'VALIDATED');

        // Keep workflow_stage and status consistent for INACTIVE records.
        if ($validated['workflow_stage'] === 'INACTIVE') {
            $validated['status'] = 'INACTIVE';
        } elseif ($validated['status'] === 'INACTIVE') {
            $validated['workflow_stage'] = 'INACTIVE';
        }

        // Resolve canonical tutor_classroom label when tutor_classroom_id is specified.
        if (! empty($validated['tutor_classroom_id'])) {
            $classroom = Classroom::where('institution_id', $this->context->idOrFail())->with(['educationalLevel' => fn ($query) => $query->where('institution_id', $this->context->idOrFail())->select('id', 'code')])
                ->find($validated['tutor_classroom_id']);
            if ($classroom !== null) {
                $validated['tutor_classroom'] = $this->formatClassroomTutorLabel($classroom);
            }
        } elseif ($request->has('tutor_classroom_id') && empty($validated['tutor_classroom'])) {
            $validated['tutor_classroom_id'] = null;
            $validated['tutor_classroom'] = null;
        }

        // Recalculate weekly_hours & assigned_sections whenever teaching_assignments is submitted.
        if ($request->exists('teaching_assignments')) {
            $assignments = Teacher::normalizeTeachingAssignments($validated['teaching_assignments'] ?? []);
            $validated['teaching_assignments'] = $assignments;

            if ($assignments === []) {
                $validated['weekly_hours'] = 0;
                $validated['assigned_sections'] = [];
            } else {
                $classroomIds = array_values(array_unique(array_filter(
                    array_column($assignments, 'classroom_id'),
                    fn (mixed $id): bool => is_int($id),
                )));
                $classroomsById = $classroomIds !== []
                    ? Classroom::where('institution_id', $this->context->idOrFail())->whereIn('id', $classroomIds)->get()->keyBy('id')
                    : collect();

                $totalHours = 0;
                $sections = [];

                foreach ($assignments as $row) {
                    $totalHours += (int) ($row['hours'] ?? 0);
                    $cid = $row['classroom_id'] ?? null;
                    if ($cid !== null && $classroomsById->has($cid)) {
                        $tag = $this->formatClassroomTag($classroomsById->get($cid));
                        if ($tag !== '' && ! in_array($tag, $sections, true)) {
                            $sections[] = $tag;
                        }
                    } elseif (! empty($row['section_label'])) {
                        $tag = mb_substr($row['section_label'], 0, 25);
                        if (! in_array($tag, $sections, true)) {
                            $sections[] = $tag;
                        }
                    }
                }

                if ($totalHours > 60) {
                    throw ValidationException::withMessages([
                        'teaching_assignments' => 'La suma de horas pedagógicas asignadas no puede superar las 60 horas semanales.',
                    ]);
                }

                $validated['weekly_hours'] = $totalHours;
                $validated['assigned_sections'] = $sections;
            }
        } else {
            $validated['weekly_hours'] = $validated['weekly_hours'] ?? ($existing?->weekly_hours ?? 0);
        }

        return $validated;
    }

    protected function syncClassroomTutor(
        Teacher $teacher,
        ?int $previousClassroomId,
        ?string $previousFullName = null,
    ): void {
        if ($previousClassroomId !== null && $previousClassroomId !== $teacher->tutor_classroom_id) {
            $this->releaseClassroomTutor($previousClassroomId, $previousFullName ?? $teacher->full_name);
        }

        if ($teacher->tutor_classroom_id !== null) {
            Classroom::where('institution_id', $this->context->idOrFail())->where('id', $teacher->tutor_classroom_id)
                ->update(['tutor' => mb_strtoupper(trim($teacher->full_name), 'UTF-8')]);
        }
    }

    protected function releaseClassroomTutor(int $classroomId, string $expectedTeacherName): void
    {
        $classroom = Classroom::where('institution_id', $this->context->idOrFail())->find($classroomId);
        if ($classroom === null) {
            return;
        }

        $currentTutor = mb_strtoupper(trim((string) $classroom->tutor), 'UTF-8');
        $expected = mb_strtoupper(trim($expectedTeacherName), 'UTF-8');

        if ($currentTutor === '' || $currentTutor === $expected) {
            $classroom->update(['tutor' => null]);
        }
    }

    protected function formatClassroomTutorLabel(Classroom $classroom): string
    {
        $lvlCode = mb_strtoupper((string) ($classroom->educationalLevel?->code ?? ''), 'UTF-8');
        $shortLvl = str_contains($lvlCode, 'INI')
            ? 'INI'
            : (str_contains($lvlCode, 'PRI') ? 'PRIM' : 'SEC');
        $gradeClean = mb_strtoupper(trim((string) preg_replace('/GRADO/i', '', (string) $classroom->grade)), 'UTF-8');
        $section = mb_strtoupper(trim((string) $classroom->section), 'UTF-8');

        return "{$gradeClean} {$shortLvl} \"{$section}\"";
    }

    protected function formatClassroomTag(Classroom $classroom): string
    {
        $gradeClean = mb_strtoupper(trim((string) preg_replace('/GRADO/i', '', (string) $classroom->grade)), 'UTF-8');
        $section = mb_strtoupper(trim((string) $classroom->section), 'UTF-8');

        return trim("{$gradeClean} {$section}");
    }

    protected function normalizeRequest(Request $request): void
    {
        $upperFields = [
            'code',
            'plaza_code',
            'document_type',
            'document_number',
            'title',
            'first_name',
            'last_name',
            'specialty',
            'sub_specialty',
            'tutor_classroom',
            'contract_type',
            'cppe_number',
            'phone',
            'status',
            'workflow_stage',
            'siagie_status',
            'notes',
        ];
        $merged = [];

        foreach ($upperFields as $field) {
            if ($request->has($field) && is_string($request->input($field))) {
                $trimmed = mb_strtoupper(trim($request->input($field)), 'UTF-8');
                $merged[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        if ($request->has('tutor_classroom_id') && $request->input('tutor_classroom_id') === '') {
            $merged['tutor_classroom_id'] = null;
        }

        if ($request->has('assigned_sections') && is_array($request->input('assigned_sections'))) {
            $merged['assigned_sections'] = array_values(array_filter(
                array_map(
                    fn (mixed $s): string => mb_strtoupper(trim((string) $s), 'UTF-8'),
                    $request->input('assigned_sections'),
                ),
                fn (string $s): bool => $s !== '',
            ));
        }

        if ($request->exists('teaching_assignments')) {
            $rawAssignments = $request->input('teaching_assignments');
            $merged['teaching_assignments'] = is_array($rawAssignments)
                ? Teacher::normalizeTeachingAssignments($rawAssignments)
                : [];
        }

        if ($request->has('profile_data') && is_array($request->input('profile_data'))) {
            $profile = Teacher::normalizeProfileData($request->input('profile_data'));
            if (isset($profile['graduation_year']) && $profile['graduation_year'] === '') {
                $profile['graduation_year'] = null;
            }
            $merged['profile_data'] = $profile;
        }

        if ($request->has('email') && is_string($request->input('email'))) {
            $email = mb_strtolower(trim($request->input('email')), 'UTF-8');
            $merged['email'] = $email === '' ? null : $email;
        }

        if ($merged !== []) {
            $request->merge($merged);
        }
    }

    protected function generateNextCode(): string
    {
        $codes = Teacher::withTrashed()->where('institution_id', $this->context->idOrFail())
            ->where('code', 'like', 'ESC-%')
            ->pluck('code');

        $maxNumber = 104000;
        foreach ($codes as $code) {
            if (is_string($code) && preg_match('/^ESC-(\d+)$/', $code, $matches) === 1) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = $maxNumber + 1;
        while (Teacher::withTrashed()->where('institution_id', $this->context->idOrFail())->where('code', "ESC-{$nextNumber}")->exists()) {
            $nextNumber++;
        }

        return "ESC-{$nextNumber}";
    }
}
