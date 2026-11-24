<?php

namespace App\Modules\QrIdentification\Exports;

use App\Modules\QrIdentification\Services\StudentCardService;
use App\Modules\Students\Models\Student;
use Barryvdh\DomPDF\PDF;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\Response;

class StudentCardsPdf
{
    /**
     * @param  Collection<int, Student>|array<int, Student>  $students
     */
    public function __construct(
        protected iterable $students,
        protected ?StudentCardService $cardService = null
    ) {
        $this->cardService = $this->cardService ?? app(StudentCardService::class);
    }

    /**
     * Generate the PDF instance.
     */
    public function generate(): PDF
    {
        return $this->cardService->renderBulkPdf($this->students);
    }

    /**
     * Return download response.
     */
    public function download(string $filename = 'carnets-escolares.pdf'): Response
    {
        return $this->generate()->download($filename);
    }

    /**
     * Return stream response for inline browser view / print.
     */
    public function stream(string $filename = 'carnets-escolares.pdf'): Response
    {
        return $this->generate()->stream($filename);
    }
}
