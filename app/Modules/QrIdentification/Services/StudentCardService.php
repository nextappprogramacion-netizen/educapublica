<?php

namespace App\Modules\QrIdentification\Services;

use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\Students\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Illuminate\Support\Facades\Storage;

class StudentCardService
{
    public function __construct(
        protected QrGeneratorService $qrGenerator
    ) {}

    /**
     * Prepare complete card data for rendering preview or PDF.
     *
     * @return array<string, mixed>
     */
    public function getCardData(Student $student, ?string $token = null): array
    {
        if (! $student->relationLoaded('currentEnrollment')) {
            $student->load([
                'currentEnrollment.classroom.educationalLevel',
                'currentEnrollment.classroom.shift',
                'currentEnrollment.schoolYear',
            ]);
        } else {
            $student->currentEnrollment?->classroom?->loadMissing('shift');
        }

        if (! $student->relationLoaded('activeQrCode')) {
            $student->load('activeQrCode');
        }

        $currentEnrollment = $student->currentEnrollment;
        $classroom = $currentEnrollment?->classroom;
        $level = $classroom?->educationalLevel;
        $schoolYear = $currentEnrollment?->schoolYear->name ?? (string) date('Y');

        // Resolve QR image as SVG Data URI for crisp vector rendering and 0 GD dependency
        $qrBase64 = null;
        if ($token !== null && $token !== '') {
            $qrBase64 = $this->qrGenerator->generateSvgDataUri($token, 250, 10);
        } elseif ($student->activeQrCode) {
            $qrBase64 = $this->getQrImageDataUri($student->activeQrCode->token_hash);
        }

        // Resolve Student Photo as base64 data URI for reliable offline PDF rendering
        $photoBase64 = $this->getStudentPhotoBase64($student);
        $institution = Institution::current();

        return [
            'institution_name' => $institution?->name ?? config('qr.institution_name', 'I.E. SAN JUAN BAUTISTA'),
            'institution_short_name' => $institution?->trade_name ?: ($institution?->name ?? config('qr.institution_short_name', 'SAN JUAN BAUTISTA')),
            'school_year' => $schoolYear,
            'student' => [
                'id' => $student->id,
                'code' => $student->code,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'full_name' => $student->full_name,
                'photo_url' => $student->photo_url,
                'status' => $student->status->value,
                'has_active_qr' => $student->activeQrCode !== null,
            ],
            'academic_level' => $level->name ?? 'Nivel no asignado',
            'classroom_name' => $classroom->full_name ?? ($classroom ? "{$classroom->grade} - {$classroom->section}" : 'Aula no asignada'),
            'grade' => $classroom?->grade,
            'section' => $classroom?->section,
            'shift_name' => $classroom?->shift?->name,
            'qr_base64' => $qrBase64,
            'photo_base64' => $photoBase64,
            'qr_code_id' => $student->activeQrCode?->id,
            'issued_at' => $student->activeQrCode?->issued_at?->format('d/m/Y H:i'),
        ];
    }

    /**
     * Store generated QR SVG and PNG binary safely in private storage.
     */
    public function storeQrImage(string $tokenHash, string $svgContent, ?string $pngBinary = null): bool
    {
        Storage::disk('local')->put("qr-codes/{$tokenHash}.svg", $svgContent);

        if ($pngBinary !== null && $pngBinary !== '') {
            Storage::disk('local')->put("qr-codes/{$tokenHash}.png", $pngBinary);
        }

        return true;
    }

    /**
     * Retrieve QR image as base64 Data URI from private storage.
     * Prefers SVG for zero-GD requirement and vector quality in DomPDF.
     */
    public function getQrImageDataUri(string $tokenHash): ?string
    {
        $svgPath = "qr-codes/{$tokenHash}.svg";
        if (Storage::disk('local')->exists($svgPath)) {
            $svg = Storage::disk('local')->get($svgPath);

            return 'data:image/svg+xml;base64,'.base64_encode($svg);
        }

        $pngPath = "qr-codes/{$tokenHash}.png";
        if (Storage::disk('local')->exists($pngPath)) {
            $binary = Storage::disk('local')->get($pngPath);

            return 'data:image/png;base64,'.base64_encode($binary);
        }

        // Lazy vector cache for bulk-seeded credentials that do not yet have a rendered SVG file on disk
        if (StudentQrCode::where('token_hash', $tokenHash)->exists()) {
            $svg = $this->qrGenerator->generateSvgString($tokenHash);
            Storage::disk('local')->put($svgPath, $svg);

            return 'data:image/svg+xml;base64,'.base64_encode($svg);
        }

        return null;
    }

    /**
     * Delete QR image from storage (e.g. upon hard cleanup).
     */
    public function deleteQrImage(string $tokenHash): bool
    {
        $deleted = false;
        foreach (["qr-codes/{$tokenHash}.svg", "qr-codes/{$tokenHash}.png"] as $path) {
            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
                $deleted = true;
            }
        }

        return $deleted;
    }

    /**
     * Convert student photo to Base64 URI for DomPDF compatibility.
     * Avoids PNG if PHP-GD extension is missing to prevent DomPDF Cpdf exception.
     */
    protected function getStudentPhotoBase64(Student $student): ?string
    {
        if (! $student->photo_path) {
            return null;
        }

        if (Storage::disk('public')->exists($student->photo_path)) {
            $mime = Storage::disk('public')->mimeType($student->photo_path) ?: 'image/jpeg';

            // If the photo is PNG and the current PHP runtime lacks GD, skip to avoid Cpdf exception
            if ($mime === 'image/png' && ! function_exists('imagecreatefrompng')) {
                return null;
            }

            $contents = Storage::disk('public')->get($student->photo_path);

            return "data:{$mime};base64,".base64_encode($contents);
        }

        return null;
    }

    /**
     * Render an individual student card PDF.
     * Dimensions: 54mm x 85.6mm (CR-80 standard vertical ID card)
     * In points: 153.07pt x 242.65pt
     */
    public function renderIndividualPdf(Student $student, ?string $token = null): DomPdfInstance
    {
        $card = $this->getCardData($student, $token);

        /** @var DomPdfInstance $pdf */
        $pdf = Pdf::loadView('cards.student-card', ['card' => $card]);
        $pdf->setPaper([0, 0, 153.07, 242.65], 'portrait');
        $pdf->setOption('isRemoteEnabled', true);
        $pdf->setOption('isHtml5ParserEnabled', true);

        return $pdf;
    }

    /**
     * Render bulk student cards PDF on A4 sheets (8 cards per page: 2 columns x 4 rows).
     *
     * @param  iterable<Student>  $students
     */
    public function renderBulkPdf(iterable $students): DomPdfInstance
    {
        $cards = [];
        foreach ($students as $student) {
            $cards[] = $this->getCardData($student);
        }

        // Chunk into 8 cards per A4 page
        $chunks = array_chunk($cards, 8);

        /** @var DomPdfInstance $pdf */
        $pdf = Pdf::loadView('cards.bulk-cards', ['chunks' => $chunks]);
        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('isRemoteEnabled', true);
        $pdf->setOption('isHtml5ParserEnabled', true);

        return $pdf;
    }
}
