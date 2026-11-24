<?php

use App\Modules\AcademicStructure\Controllers\ClassroomController;
use App\Modules\AcademicStructure\Controllers\EducationalLevelController;
use App\Modules\AcademicStructure\Controllers\SchoolYearController;
use App\Modules\Attendance\Controllers\AttendanceHistoryController;
use App\Modules\Attendance\Controllers\AttendanceScanController;
use App\Modules\InstitutionalManagement\Controllers\AcademicStructureController;
use App\Modules\InstitutionalManagement\Controllers\InstitutionController;
use App\Modules\InstitutionalManagement\Controllers\SchoolCalendarController;
use App\Modules\InstitutionalManagement\Controllers\SchoolYearController as InstitutionalSchoolYearController;
use App\Modules\QrIdentification\Controllers\StudentQrController;
use App\Modules\QrIdentification\Controllers\StudentQrIssuanceController;
use App\Modules\QrIdentification\Controllers\StudentQrPrintController;
use App\Modules\Students\Controllers\StudentController;
use App\Modules\Students\Controllers\StudentEnrollmentController;
use App\Modules\Students\Controllers\StudentImportController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    // Módulo de Alumnos - Import & Export & Classrooms (must be declared before /{student})
    Route::prefix('students')->name('students.')->group(function () {
        Route::get('export', [StudentController::class, 'export'])->name('export');
        Route::get('import', [StudentImportController::class, 'index'])->name('import.index');
        Route::get('import/template', [StudentImportController::class, 'template'])->name('import.template');
        Route::post('import/preview', [StudentImportController::class, 'preview'])->name('import.preview');
        Route::post('import/confirm', [StudentImportController::class, 'confirm'])->name('import.confirm');
        Route::get('import/{batch}/errors', [StudentImportController::class, 'errors'])->name('import.errors');

        // Aulas (Grados y Secciones) bajo /students/classrooms
        Route::get('classrooms', [ClassroomController::class, 'index'])->name('classrooms.index');
        Route::post('classrooms', [ClassroomController::class, 'store'])->name('classrooms.store');
        Route::put('classrooms/{classroom}', [ClassroomController::class, 'update'])->name('classrooms.update');

        // Niveles Educativos bajo /students/levels
        Route::get('levels', [EducationalLevelController::class, 'index'])->name('levels.index');
        Route::post('levels', [EducationalLevelController::class, 'store'])->name('levels.store');
        Route::put('levels/{level}', [EducationalLevelController::class, 'update'])->name('levels.update');

        // Años Escolares bajo /students/school-years
        Route::get('school-years', [SchoolYearController::class, 'index'])->name('school-years.index');
        Route::post('school-years', [SchoolYearController::class, 'store'])->name('school-years.store');
        Route::patch('school-years/{schoolYear}/activate', [SchoolYearController::class, 'activate'])->name('school-years.activate');

        Route::get('', [StudentController::class, 'index'])->name('index');
        Route::get('create', [StudentController::class, 'create'])->name('create');
        Route::post('', [StudentController::class, 'store'])->name('store');
        Route::get('{student}', [StudentController::class, 'show'])->name('show');
        Route::get('{student}/edit', [StudentController::class, 'edit'])->name('edit');
        Route::put('{student}', [StudentController::class, 'update'])->name('update');
        Route::patch('{student}/status', [StudentController::class, 'changeStatus'])->name('status.update');

        // Enrollments
        Route::post('{student}/enrollments', [StudentEnrollmentController::class, 'store'])->name('enrollments.store');
    });

    // Módulo de Estructura Académica (Niveles, Aulas, Años Escolares)
    Route::prefix('academic')->name('academic.')->group(function () {
        // Redirección y compatibilidad hacia /students/levels
        Route::get('levels', fn () => redirect()->route('students.levels.index'))->name('levels.index');
        Route::post('levels', [EducationalLevelController::class, 'store'])->name('levels.store');
        Route::put('levels/{level}', [EducationalLevelController::class, 'update'])->name('levels.update');

        // Redirección y compatibilidad hacia /students/classrooms
        Route::get('classrooms', fn () => redirect()->route('students.classrooms.index'))->name('classrooms.index');
        Route::post('classrooms', [ClassroomController::class, 'store'])->name('classrooms.store');
        Route::put('classrooms/{classroom}', [ClassroomController::class, 'update'])->name('classrooms.update');

        // Redirección y compatibilidad hacia /students/school-years
        Route::get('school-years', fn () => redirect()->route('students.school-years.index'))->name('school-years.index');
        Route::post('school-years', [SchoolYearController::class, 'store'])->name('school-years.store');
        Route::patch('school-years/{schoolYear}/activate', [SchoolYearController::class, 'activate'])->name('school-years.activate');
    });

    // Módulo de Identificación QR
    Route::prefix('qr-identification')->name('qr.')->group(function () {
        Route::get('bulk-issue', [StudentQrIssuanceController::class, 'create'])->name('bulk.create');
        Route::post('bulk-issue', [StudentQrIssuanceController::class, 'bulkIssue'])->name('bulk.store');
        Route::get('bulk-candidates', [StudentQrIssuanceController::class, 'candidates'])->name('bulk.candidates');

        Route::get('batches', [StudentQrIssuanceController::class, 'batches'])->name('batches.index');
        Route::get('batches/{batch}', [StudentQrIssuanceController::class, 'showBatch'])->name('batches.show');

        Route::get('history', [StudentQrController::class, 'history'])->name('history');

        Route::get('export/cards', [StudentQrPrintController::class, 'exportCards'])->name('export.cards');

        Route::get('', [StudentQrController::class, 'index'])->name('index');
        Route::get('{student}', [StudentQrController::class, 'show'])->name('show');
        Route::post('{student}/generate', [StudentQrController::class, 'generate'])->name('generate');
        Route::post('{student}/revoke', [StudentQrController::class, 'revoke'])->name('revoke');
        Route::post('{student}/regenerate', [StudentQrController::class, 'regenerate'])->name('regenerate');

        Route::get('{student}/card', [StudentQrPrintController::class, 'card'])->name('card');
        Route::get('{student}/card/pdf', [StudentQrPrintController::class, 'individualPdf'])->name('card.pdf');
    });

    // Módulo Motor de Asistencia
    Route::prefix('attendance')->name('attendance.')->group(function () {
        Route::get('scan', [AttendanceScanController::class, 'index'])->name('scan');
        Route::post('scan', [AttendanceScanController::class, 'scan'])->name('scan.process');
        Route::get('metrics', [AttendanceScanController::class, 'metrics'])->name('metrics');

        Route::get('history', [AttendanceHistoryController::class, 'index'])->name('history');
        Route::post('events/{event}/void', [AttendanceHistoryController::class, 'void'])->name('events.void');
    });

    // Módulo de Gestión Institucional
    Route::prefix('institutional')->name('institutional.')->group(function () {
        Route::get('', [InstitutionController::class, 'dashboard'])->name('dashboard');
        Route::get('settings', [InstitutionController::class, 'edit'])->name('settings.edit');
        Route::post('settings', [InstitutionController::class, 'update'])->name('settings.update');
        Route::delete('settings/logo', [InstitutionController::class, 'deleteLogo'])->name('settings.logo.delete');

        // Años Escolares
        Route::get('school-years', [InstitutionalSchoolYearController::class, 'index'])->name('school-years.index');
        Route::post('school-years', [InstitutionalSchoolYearController::class, 'store'])->name('school-years.store');
        Route::put('school-years/{schoolYear}', [InstitutionalSchoolYearController::class, 'update'])->name('school-years.update');
        Route::patch('school-years/{schoolYear}/activate', [InstitutionalSchoolYearController::class, 'activate'])->name('school-years.activate');
        Route::patch('school-years/{schoolYear}/close', [InstitutionalSchoolYearController::class, 'close'])->name('school-years.close');
        Route::patch('school-years/{schoolYear}/archive', [InstitutionalSchoolYearController::class, 'archive'])->name('school-years.archive');

        // Estructura Educativa (Niveles, Grados, Secciones, Turnos)
        Route::get('structure', [AcademicStructureController::class, 'index'])->name('structure.index');
        Route::post('grades', [AcademicStructureController::class, 'storeGrade'])->name('grades.store');
        Route::put('grades/{grade}', [AcademicStructureController::class, 'updateGrade'])->name('grades.update');
        Route::delete('grades/{grade}', [AcademicStructureController::class, 'destroyGrade'])->name('grades.destroy');

        Route::post('classrooms', [AcademicStructureController::class, 'storeClassroom'])->name('classrooms.store');
        Route::put('classrooms/{classroom}', [AcademicStructureController::class, 'updateClassroom'])->name('classrooms.update');

        Route::post('shifts', [AcademicStructureController::class, 'storeShift'])->name('shifts.store');
        Route::put('shifts/{schoolShift}', [AcademicStructureController::class, 'updateShift'])->name('shifts.update');

        // Calendario Escolar y Feriados
        Route::get('calendar', [SchoolCalendarController::class, 'index'])->name('calendar.index');
        Route::post('calendar/events', [SchoolCalendarController::class, 'storeEvent'])->name('calendar.events.store');
        Route::put('calendar/events/{event}', [SchoolCalendarController::class, 'updateEvent'])->name('calendar.events.update');
        Route::delete('calendar/events/{event}', [SchoolCalendarController::class, 'destroyEvent'])->name('calendar.events.destroy');
    });
});

require __DIR__.'/settings.php';
