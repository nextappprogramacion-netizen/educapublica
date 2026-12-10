<?php

namespace App\Modules\InstitutionalManagement\Services;

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\Teacher;
use App\Modules\InstitutionalManagement\Models\TeacherImportBatch;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class TeacherImportService
{
    public function __construct(private TenantContext $context) {}

    private function importDirectory(): string
    {
        return 'institutions/'.$this->context->idOrFail().'/imports';
    }

    /**
     * Preview an uploaded spreadsheet without committing.
     *
     * @return array<string, mixed>
     */
    public function preview(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension()) ?: 'xlsx';
        $extension = in_array($extension, ['xls', 'xlsx', 'csv'], true) ? $extension : 'xlsx';
        $tempFilename = 'teacher_import_'.Str::uuid()->toString().'.'.$extension;
        $tempPath = $file->storeAs($this->importDirectory(), $tempFilename, 'local');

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
     * Confirm and execute teacher import in batches.
     */
    public function confirm(string $tempPath, string $originalFilename, ?User $user = null): TeacherImportBatch
    {
        abort_unless(dirname($tempPath) === $this->importDirectory()
            && preg_match('/^teacher_import_[a-f0-9-]{36}\.(?:xlsx?|csv)\z/', basename($tempPath)), 404);

        if (! Storage::disk('local')->exists($tempPath)) {
            throw new \RuntimeException('El archivo temporal de importación ha expirado o no existe.');
        }

        $fullPath = Storage::disk('local')->path($tempPath);
        $parsed = $this->parseFile($fullPath);

        $batch = TeacherImportBatch::forceCreate([
            'institution_id' => $this->context->idOrFail(),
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
        $nextCodeCounter = $this->resolveNextCodeNumber();

        foreach (array_chunk($validRows, $batchSize) as $chunk) {
            DB::transaction(function () use ($chunk, &$importedCount, &$nextCodeCounter): void {
                foreach ($chunk as $row) {
                    $code = $row['codigo'];
                    if (empty($code)) {
                        while (Teacher::withTrashed()->where('institution_id', $this->context->idOrFail())->where('code', "ESC-{$nextCodeCounter}")->exists()) {
                            $nextCodeCounter++;
                        }
                        $code = "ESC-{$nextCodeCounter}";
                        $nextCodeCounter++;
                    }

                    $status = $row['estado'] ?? 'ACTIVE';
                    $workflowStage = $status === 'INACTIVE' ? 'INACTIVE' : 'ACTIVE';

                    Teacher::forceCreate([
                        'institution_id' => $this->context->idOrFail(),
                        'code' => $code,
                        'title' => $row['titulo'] ?? null,
                        'first_name' => $row['nombres'],
                        'last_name' => $row['apellidos'],
                        'document_type' => $row['tipo_documento'] ?? 'DNI',
                        'document_number' => $row['numero_documento'] ?? null,
                        'specialty' => $row['especialidad'] ?? null,
                        'sub_specialty' => $row['sub_especialidad'] ?? null,
                        'educational_level_id' => $row['educational_level_id'] ?? null,
                        'school_shift_id' => $row['school_shift_id'] ?? null,
                        'contract_type' => $row['tipo_contrato'] ?? 'CONTRATADO',
                        'plaza_code' => $row['codigo_plaza'] ?? null,
                        'cppe_number' => $row['cppe'] ?? null,
                        'cppe_enabled' => true,
                        'phone' => $row['telefono'] ?? null,
                        'email' => $row['email'] ?? null,
                        'hire_date' => $row['fecha_ingreso'] ?? null,
                        'max_weekly_hours' => $row['horas_maximas'] ?? 30,
                        'weekly_hours' => 0,
                        'non_teaching_hours' => 6,
                        'status' => $status,
                        'workflow_stage' => $workflowStage,
                        'siagie_status' => 'VALIDATED',
                        'notes' => $row['observaciones'] ?? null,
                    ]);

                    $importedCount++;
                }
            });
        }

        $batch->update([
            'imported_rows' => $importedCount,
            'status' => 'COMPLETED',
            'completed_at' => Carbon::now(),
        ]);

        Storage::disk('local')->delete($tempPath);

        return $batch;
    }

    /**
     * Parse and validate spreadsheet rows.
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

        $rawHeaders = array_map(function (mixed $header): string {
            $cleaned = mb_strtolower(trim((string) $header), 'UTF-8');
            $cleaned = str_replace(
                ['á', 'é', 'í', 'ó', 'ú', 'ñ'],
                ['a', 'e', 'i', 'o', 'u', 'ni'],
                $cleaned
            );
            $cleaned = str_replace([' ', '-', '.'], '_', $cleaned);

            return match ($cleaned) {
                'dni', 'documento', 'nro_documento' => 'numero_documento',
                'correo', 'correo_electronico' => 'email',
                'celular', 'movil' => 'telefono',
                'contrato' => 'tipo_contrato',
                'plaza' => 'codigo_plaza',
                'cppe_number', 'nro_cppe' => 'cppe',
                'nivel_educativo' => 'nivel',
                'turno_escolar' => 'turno',
                'notas' => 'observaciones',
                default => $cleaned,
            };
        }, $rawRows[0]);

        $levels = EducationalLevel::where('institution_id', $this->context->idOrFail())->get();
        $shifts = SchoolShift::where('institution_id', $this->context->idOrFail())->get();

        $utf8Eq = static fn (?string $a, ?string $b): bool => mb_strtoupper(trim((string) $a), 'UTF-8') === mb_strtoupper(trim((string) $b), 'UTF-8');

        $existingCodes = Teacher::withTrashed()->where('institution_id', $this->context->idOrFail())->pluck('code')->all();
        $existingCodesMap = array_fill_keys(
            array_map(fn (mixed $c): string => mb_strtoupper(trim((string) $c), 'UTF-8'), $existingCodes),
            true
        );

        $existingDocs = Teacher::withTrashed()->where('institution_id', $this->context->idOrFail())
            ->whereNotNull('document_number')
            ->pluck('document_number')
            ->all();
        $existingDocsMap = array_fill_keys(
            array_map(fn (mixed $d): string => mb_strtoupper(trim((string) $d), 'UTF-8'), $existingDocs),
            true
        );

        $fileCodesSeen = [];
        $fileDocsSeen = [];

        $validRows = [];
        $errorRows = [];
        $allRowsFormatted = [];
        $totalRows = 0;

        for ($i = 1; $i < count($rawRows); $i++) {
            $rawRow = $rawRows[$i];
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

            if (empty($rowData['nombres'])) {
                $rowErrors[] = 'Los nombres son obligatorios.';
            }
            if (empty($rowData['apellidos'])) {
                $rowErrors[] = 'Los apellidos son obligatorios.';
            }

            $code = ! empty($rowData['codigo'])
                ? mb_strtoupper(trim((string) $rowData['codigo']), 'UTF-8')
                : null;
            if ($code !== null) {
                if (isset($existingCodesMap[$code])) {
                    $rowErrors[] = "El código '{$code}' ya está registrado en el sistema.";
                }
                if (isset($fileCodesSeen[$code])) {
                    $rowErrors[] = "El código '{$code}' está repetido en el archivo (fila {$fileCodesSeen[$code]}).";
                } else {
                    $fileCodesSeen[$code] = $excelRowNum;
                }
            }

            $docType = ! empty($rowData['tipo_documento'])
                ? mb_strtoupper(trim((string) $rowData['tipo_documento']), 'UTF-8')
                : 'DNI';
            if (! in_array($docType, ['DNI', 'CE', 'PASAPORTE'], true)) {
                $rowErrors[] = "El tipo de documento '{$docType}' no es válido (use DNI, CE o PASAPORTE).";
            }

            $doc = ! empty($rowData['numero_documento'])
                ? mb_strtoupper(trim((string) $rowData['numero_documento']), 'UTF-8')
                : null;
            if ($doc !== null) {
                if ($docType === 'DNI' && preg_match('/^\d{8}$/', $doc) !== 1) {
                    $rowErrors[] = "El DNI '{$doc}' debe contener exactamente 8 dígitos numéricos.";
                } elseif ($docType === 'CE' && preg_match('/^[A-Z0-9]{9,12}$/', $doc) !== 1) {
                    $rowErrors[] = "El Carnet de Extranjería '{$doc}' debe tener entre 9 y 12 caracteres alfanuméricos.";
                } elseif ($docType === 'PASAPORTE' && preg_match('/^[A-Z0-9]{6,15}$/', $doc) !== 1) {
                    $rowErrors[] = "El Pasaporte '{$doc}' debe tener entre 6 y 15 caracteres alfanuméricos.";
                }

                if (isset($existingDocsMap[$doc])) {
                    $rowErrors[] = "El número de documento '{$doc}' ya pertenece a otro docente.";
                }
                if (isset($fileDocsSeen[$doc])) {
                    $rowErrors[] = "El documento '{$doc}' está duplicado en el archivo (fila {$fileDocsSeen[$doc]}).";
                } else {
                    $fileDocsSeen[$doc] = $excelRowNum;
                }
            }

            $levelInput = $rowData['nivel'] ?? null;
            $matchedLevelId = null;
            if (! empty($levelInput)) {
                $matchedLevel = $levels->first(fn (EducationalLevel $l): bool => $utf8Eq($l->name, $levelInput) || $utf8Eq($l->code, $levelInput));
                if ($matchedLevel === null) {
                    $rowErrors[] = "El nivel educativo '{$levelInput}' no existe.";
                } else {
                    $matchedLevelId = $matchedLevel->id;
                }
            }

            $shiftInput = $rowData['turno'] ?? null;
            $matchedShiftId = null;
            if (! empty($shiftInput)) {
                $matchedShift = $shifts->first(fn (SchoolShift $s): bool => $utf8Eq($s->name, $shiftInput) || $utf8Eq($s->code, $shiftInput));
                if ($matchedShift === null) {
                    $rowErrors[] = "El turno '{$shiftInput}' no existe.";
                } else {
                    $matchedShiftId = $matchedShift->id;
                }
            }

            $contractType = ! empty($rowData['tipo_contrato'])
                ? mb_strtoupper(trim((string) $rowData['tipo_contrato']), 'UTF-8')
                : 'CONTRATADO';
            if (! in_array($contractType, ['NOMBRADO', 'CONTRATADO', 'DESTACADO'], true)) {
                $rowErrors[] = "El tipo de contrato '{$contractType}' no es válido (use NOMBRADO, CONTRATADO o DESTACADO).";
            }

            $email = ! empty($rowData['email'])
                ? mb_strtolower(trim((string) $rowData['email']), 'UTF-8')
                : null;
            if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $rowErrors[] = "El correo electrónico '{$email}' no tiene un formato válido.";
            }

            $hireDate = null;
            if (! empty($rowData['fecha_ingreso'])) {
                try {
                    if (is_numeric($rowData['fecha_ingreso'])) {
                        $hireDate = ExcelDate::excelToDateTimeObject((float) $rowData['fecha_ingreso'])->format('Y-m-d');
                    } else {
                        $hireDate = Carbon::parse($rowData['fecha_ingreso'])->format('Y-m-d');
                    }
                } catch (\Throwable) {
                    $rowErrors[] = 'La fecha de ingreso no tiene un formato válido.';
                }
            }

            $maxHours = 30;
            if (isset($rowData['horas_maximas']) && $rowData['horas_maximas'] !== '') {
                if (! is_numeric($rowData['horas_maximas']) || (int) $rowData['horas_maximas'] < 1 || (int) $rowData['horas_maximas'] > 60) {
                    $rowErrors[] = 'Las horas máximas semanales deben ser un número entre 1 y 60.';
                } else {
                    $maxHours = (int) $rowData['horas_maximas'];
                }
            }

            $rawStatus = ! empty($rowData['estado'])
                ? mb_strtoupper(trim((string) $rowData['estado']), 'UTF-8')
                : 'ACTIVE';
            $status = match ($rawStatus) {
                'ACTIVE', 'ACTIVO' => 'ACTIVE',
                'ON_LEAVE', 'LICENCIA', 'CON LICENCIA' => 'ON_LEAVE',
                'INACTIVE', 'INACTIVO' => 'INACTIVE',
                default => null,
            };
            if ($status === null) {
                $rowErrors[] = "El estado '{$rawStatus}' no es válido (use ACTIVE, ON_LEAVE o INACTIVE).";
                $status = 'ACTIVE';
            }

            $formattedRow = [
                'row' => $excelRowNum,
                'codigo' => $code,
                'titulo' => ! empty($rowData['titulo']) ? mb_strtoupper($rowData['titulo'], 'UTF-8') : null,
                'nombres' => $rowData['nombres'] ?? '',
                'apellidos' => $rowData['apellidos'] ?? '',
                'tipo_documento' => $docType,
                'numero_documento' => $doc,
                'especialidad' => $rowData['especialidad'] ?? null,
                'sub_especialidad' => $rowData['sub_especialidad'] ?? null,
                'nivel' => $levelInput,
                'turno' => $shiftInput,
                'educational_level_id' => $matchedLevelId,
                'school_shift_id' => $matchedShiftId,
                'tipo_contrato' => $contractType,
                'codigo_plaza' => $rowData['codigo_plaza'] ?? null,
                'cppe' => $rowData['cppe'] ?? null,
                'telefono' => $rowData['telefono'] ?? null,
                'email' => $email,
                'fecha_ingreso' => $hireDate,
                'horas_maximas' => $maxHours,
                'estado' => $status,
                'observaciones' => $rowData['observaciones'] ?? null,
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

    protected function resolveNextCodeNumber(): int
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

        return $maxNumber + 1;
    }
}
