<?php

namespace App\Modules\Students\Services;

use App\Models\User;
use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\Students\Actions\AssignStudentClassroom;
use App\Modules\Students\Actions\CreateStudent;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentImportBatch;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class StudentImportService
{
    public function __construct(
        protected StudentService $studentService,
        protected CreateStudent $createStudentAction,
        protected AssignStudentClassroom $assignStudentClassroomAction
    ) {}

    /**
     * Preview an uploaded spreadsheet without committing.
     *
     * @return array<string, mixed>
     */
    public function preview(UploadedFile $file): array
    {
        $extension = $file->getClientOriginalExtension() ?: 'xlsx';
        $tempFilename = 'import_'.Str::uuid()->toString().'.'.$extension;
        $tempPath = $file->storeAs('temp/imports', $tempFilename, 'local');

        $fullPath = Storage::disk('local')->path($tempPath);
        $parsed = $this->parseFile($fullPath);

        return [
            'temp_path' => $tempPath,
            'original_filename' => $file->getClientOriginalName(),
            'total_rows' => $parsed['total_rows'],
            'valid_rows_count' => count($parsed['valid_rows']),
            'error_rows_count' => count($parsed['error_rows']),
            'preview_rows' => array_slice($parsed['all_rows_formatted'], 0, 15),
            'errors' => $parsed['error_rows'],
        ];
    }

    /**
     * Confirm and execute import in batches.
     */
    public function confirm(string $tempPath, string $originalFilename, ?User $user = null): StudentImportBatch
    {
        if (! Storage::disk('local')->exists($tempPath)) {
            throw new \RuntimeException('El archivo temporal de importación ha expirado o no existe.');
        }

        $fullPath = Storage::disk('local')->path($tempPath);
        $parsed = $this->parseFile($fullPath);

        $batch = StudentImportBatch::create([
            'original_filename' => $originalFilename,
            'total_rows' => $parsed['total_rows'],
            'imported_rows' => 0,
            'rejected_rows' => count($parsed['error_rows']),
            'status' => 'PROCESSING',
            'imported_by' => $user?->id,
            'errors_data' => $parsed['error_rows'],
            'started_at' => Carbon::now(),
        ]);

        $importedCount = 0;
        $batchSize = 50;
        $validRows = $parsed['valid_rows'];

        foreach (array_chunk($validRows, $batchSize) as $chunk) {
            DB::transaction(function () use ($chunk, &$importedCount) {
                foreach ($chunk as $row) {
                    $studentData = [
                        'code' => $row['codigo'] ?? null,
                        'document_type' => $row['tipo_documento'] ?? null,
                        'document_number' => $row['numero_documento'] ?? null,
                        'first_name' => $row['nombres'],
                        'last_name' => $row['apellidos'],
                        'birth_date' => $row['fecha_nacimiento'] ?? null,
                        'gender' => $row['sexo'] ?? null,
                        'address' => $row['direccion'] ?? null,
                        'phone' => $row['telefono'] ?? null,
                        'email' => $row['email'] ?? null,
                        'guardian_name' => $row['apoderado_nombre'] ?? null,
                        'guardian_relationship' => $row['apoderado_parentesco'] ?? null,
                        'guardian_phone' => $row['apoderado_telefono'] ?? null,
                        'guardian_document_number' => $row['apoderado_documento'] ?? null,
                        'guardian_email' => $row['apoderado_email'] ?? null,
                        'status' => StudentStatus::Active,
                    ];

                    $student = $this->createStudentAction->execute($studentData);

                    if (! empty($row['classroom_id']) && ! empty($row['school_year_id'])) {
                        $this->assignStudentClassroomAction->execute(
                            $student,
                            (int) $row['classroom_id'],
                            (int) $row['school_year_id'],
                            null
                        );
                    }

                    $importedCount++;
                }
            });
        }

        $batch->update([
            'imported_rows' => $importedCount,
            'status' => 'COMPLETED',
            'completed_at' => Carbon::now(),
        ]);

        // Clean up temp file
        Storage::disk('local')->delete($tempPath);

        return $batch;
    }

    /**
     * Parse and validate file content.
     *
     * @return array<string, mixed>
     */
    protected function parseFile(string $fullPath): array
    {
        $reader = IOFactory::createReaderForFile($fullPath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($fullPath);
        $sheet = $spreadsheet->getActiveSheet();
        $rawRows = $sheet->toArray(null, true, true, false);

        if (empty($rawRows) || count($rawRows) < 2) {
            return [
                'total_rows' => 0,
                'valid_rows' => [],
                'error_rows' => [],
                'all_rows_formatted' => [],
            ];
        }

        // Header mapping
        $rawHeaders = array_map(function ($h) {
            $cleaned = strtolower(trim((string) $h));
            $cleaned = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'ni'], $cleaned);
            $cleaned = str_replace([' ', '-', '.'], '_', $cleaned);
            if ($cleaned === 'anio_escolar' || $cleaned === 'an_o_escolar' || $cleaned === 'anio') {
                return 'anio_escolar';
            }

            return $cleaned;
        }, $rawRows[0]);

        $levels = EducationalLevel::all();
        $classrooms = Classroom::with(['educationalLevel', 'shift'])->get();
        $schoolYears = SchoolYear::all();
        $activeYear = SchoolYear::where('is_current', true)->first()
            ?? SchoolYear::active()->first();

        /** @var array<string, int> $occupiedSeatsMap */
        $occupiedSeatsMap = [];
        $enrollmentCounts = StudentEnrollment::query()
            ->where('status', EnrollmentStatus::Active->value)
            ->selectRaw('classroom_id, school_year_id, COUNT(*) as total')
            ->groupBy('classroom_id', 'school_year_id')
            ->get();
        foreach ($enrollmentCounts as $ec) {
            $occupiedSeatsMap["{$ec->classroom_id}:{$ec->school_year_id}"] = (int) $ec->total;
        }

        $utf8Eq = static fn (?string $a, ?string $b): bool => mb_strtoupper(trim((string) $a), 'UTF-8') === mb_strtoupper(trim((string) $b), 'UTF-8');

        $existingCodes = Student::withTrashed()->pluck('code')->all();
        $existingCodesMap = array_fill_keys(array_map('strtoupper', $existingCodes), true);

        $existingDocs = Student::withTrashed()->whereNotNull('document_number')->pluck('document_number')->all();
        $existingDocsMap = array_fill_keys($existingDocs, true);

        $fileCodesSeen = [];
        $fileDocsSeen = [];

        $validRows = [];
        $errorRows = [];
        $allRowsFormatted = [];
        $totalRows = 0;

        for ($i = 1; $i < count($rawRows); $i++) {
            $rawRow = $rawRows[$i];
            // Skip empty rows
            $hasData = false;
            foreach ($rawRow as $cell) {
                if ($cell !== null && trim((string) $cell) !== '') {
                    $hasData = true;
                    break;
                }
            }

            if (! $hasData) {
                continue;
            }

            $totalRows++;
            $excelRowNum = $i + 1;

            $rowData = [];
            foreach ($rawHeaders as $index => $colName) {
                $val = $rawRow[$index] ?? null;
                $rowData[$colName] = $val !== null ? trim((string) $val) : null;
            }

            $rowErrors = [];

            // 1. Nombres & Apellidos
            if (empty($rowData['nombres'])) {
                $rowErrors[] = 'Los nombres son obligatorios.';
            }
            if (empty($rowData['apellidos'])) {
                $rowErrors[] = 'Los apellidos son obligatorios.';
            }

            // 2. Codigo
            $code = ! empty($rowData['codigo']) ? strtoupper(trim($rowData['codigo'])) : null;
            if ($code) {
                if (isset($existingCodesMap[$code])) {
                    $rowErrors[] = "El código '{$code}' ya está registrado en el sistema.";
                }
                if (isset($fileCodesSeen[$code])) {
                    $rowErrors[] = "El código '{$code}' está repetido en el archivo (fila {$fileCodesSeen[$code]}).";
                } else {
                    $fileCodesSeen[$code] = $excelRowNum;
                }
            }

            // 3. Documento
            $doc = ! empty($rowData['numero_documento']) ? trim($rowData['numero_documento']) : null;
            if ($doc) {
                if (isset($existingDocsMap[$doc])) {
                    $rowErrors[] = "El número de documento '{$doc}' ya pertenece a otro alumno.";
                }
                if (isset($fileDocsSeen[$doc])) {
                    $rowErrors[] = "El documento '{$doc}' está duplicado en el archivo (fila {$fileDocsSeen[$doc]}).";
                } else {
                    $fileDocsSeen[$doc] = $excelRowNum;
                }
            }

            // 4. Fecha de nacimiento
            $birthDate = null;
            if (! empty($rowData['fecha_nacimiento'])) {
                try {
                    if (is_numeric($rowData['fecha_nacimiento'])) {
                        $birthDate = ExcelDate::excelToDateTimeObject((float) $rowData['fecha_nacimiento'])->format('Y-m-d');
                    } else {
                        $birthDate = Carbon::parse($rowData['fecha_nacimiento'])->format('Y-m-d');
                    }
                } catch (\Throwable $e) {
                    $rowErrors[] = 'La fecha de nacimiento no tiene un formato válido.';
                }
            }

            // 5. Nivel, Grado, Sección y Turno
            $matchedClassroom = null;
            $matchedClassroomId = null;
            $levelInput = $rowData['nivel'] ?? null;
            $gradeInput = $rowData['grado'] ?? null;
            $sectionInput = $rowData['seccion'] ?? null;
            $shiftInput = $rowData['turno'] ?? $rowData['turno_escolar'] ?? null;

            if ($levelInput || $gradeInput || $sectionInput) {
                $matchedLevel = null;
                if ($levelInput) {
                    $matchedLevel = $levels->first(fn ($l) => $utf8Eq($l->name, $levelInput) || $utf8Eq($l->code, $levelInput));
                }

                if (! $matchedLevel && $levelInput) {
                    $rowErrors[] = "El nivel educativo '{$levelInput}' no existe.";
                } else {
                    $matchingAll = $classrooms->filter(function ($c) use ($matchedLevel, $gradeInput, $sectionInput, $shiftInput, $utf8Eq) {
                        $levelMatch = $matchedLevel ? $c->educational_level_id === $matchedLevel->id : true;
                        $gradeMatch = $gradeInput ? $utf8Eq($c->grade, $gradeInput) : true;
                        $sectionMatch = $sectionInput ? $utf8Eq($c->section, $sectionInput) : true;
                        $shiftMatch = $shiftInput
                            ? ($c->shift !== null && ($utf8Eq($c->shift->name, $shiftInput) || $utf8Eq($c->shift->code, $shiftInput)))
                            : true;

                        return $levelMatch && $gradeMatch && $sectionMatch && $shiftMatch;
                    })->values();

                    $activeCandidates = $matchingAll->filter(fn ($c) => (bool) $c->is_active)->values();

                    if ($activeCandidates->count() > 1) {
                        $rowErrors[] = "Existen múltiples turnos activos para nivel '{$levelInput}', grado '{$gradeInput}' y sección '{$sectionInput}'. Indique la columna 'turno'.";
                    } elseif ($activeCandidates->count() === 1) {
                        $matchedClassroom = $activeCandidates->first();
                        $matchedClassroomId = $matchedClassroom->id;
                    } elseif ($matchingAll->isNotEmpty()) {
                        $rowErrors[] = "La sección '{$sectionInput}' ({$gradeInput}) se encuentra inactiva o clausurada.";
                    } else {
                        $rowErrors[] = "No se encontró el aula para nivel '{$levelInput}', grado '{$gradeInput}' y sección '{$sectionInput}'"
                            .($shiftInput ? " en el turno '{$shiftInput}'." : '.');
                    }
                }
            }

            // 6. Año Escolar y Aforo disponible
            $matchedYear = null;
            $matchedYearId = null;
            $yearInput = $rowData['anio_escolar'] ?? null;
            if ($yearInput) {
                $matchedYear = $schoolYears->first(fn ($y) => $utf8Eq($y->name, $yearInput));
                if (! $matchedYear) {
                    $rowErrors[] = "El año escolar '{$yearInput}' no existe.";
                } else {
                    $matchedYearId = $matchedYear->id;
                }
            } else {
                $matchedYear = $activeYear;
                $matchedYearId = $activeYear?->id;
            }

            if ($matchedClassroom && $matchedYear) {
                if ($matchedYear->status === SchoolYearStatus::CLOSED || $matchedYear->status === SchoolYearStatus::ARCHIVED) {
                    $rowErrors[] = "El año escolar '{$matchedYear->name}' está cerrado o archivado y no admite matrículas.";
                } elseif (count($rowErrors) === 0 && $matchedClassroom->capacity !== null && $matchedClassroom->capacity > 0) {
                    $seatKey = "{$matchedClassroom->id}:{$matchedYear->id}";
                    $currentSeats = $occupiedSeatsMap[$seatKey] ?? 0;
                    if ($currentSeats >= $matchedClassroom->capacity) {
                        $rowErrors[] = "El aula '{$matchedClassroom->full_name}' alcanzó su aforo máximo ({$matchedClassroom->capacity} cupos).";
                    } else {
                        $occupiedSeatsMap[$seatKey] = $currentSeats + 1;
                    }
                }
            }

            $formattedRow = [
                'row' => $excelRowNum,
                'codigo' => $code,
                'nombres' => $rowData['nombres'] ?? '',
                'apellidos' => $rowData['apellidos'] ?? '',
                'tipo_documento' => $rowData['tipo_documento'] ?? 'DNI',
                'numero_documento' => $doc,
                'fecha_nacimiento' => $birthDate,
                'sexo' => ! empty($rowData['sexo']) ? strtoupper($rowData['sexo']) : null,
                'direccion' => $rowData['direccion'] ?? null,
                'telefono' => $rowData['telefono'] ?? null,
                'email' => $rowData['email'] ?? null,
                'apoderado_nombre' => $rowData['apoderado_nombre'] ?? $rowData['apoderado'] ?? $rowData['tutor'] ?? null,
                'apoderado_parentesco' => $rowData['apoderado_parentesco'] ?? $rowData['parentesco'] ?? null,
                'apoderado_telefono' => $rowData['apoderado_telefono'] ?? null,
                'apoderado_documento' => $rowData['apoderado_documento'] ?? $rowData['apoderado_dni'] ?? null,
                'apoderado_email' => $rowData['apoderado_email'] ?? null,
                'nivel' => $levelInput,
                'grado' => $gradeInput,
                'seccion' => $sectionInput,
                'anio_escolar' => $yearInput,
                'classroom_id' => $matchedClassroomId,
                'school_year_id' => $matchedYearId,
                'errors' => $rowErrors,
            ];

            $allRowsFormatted[] = $formattedRow;

            if (count($rowErrors) > 0) {
                $errorRows[] = [
                    'row' => $excelRowNum,
                    'errors' => $rowErrors,
                    'row_data' => $formattedRow,
                ];
            } else {
                $validRows[] = $formattedRow;
            }
        }

        return [
            'total_rows' => $totalRows,
            'valid_rows' => $validRows,
            'error_rows' => $errorRows,
            'all_rows_formatted' => $allRowsFormatted,
        ];
    }
}
