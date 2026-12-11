<?php

use App\Http\Middleware\ResolveTenant;
use App\Modules\Attendance\Controllers\AttendanceGateController;
use App\Modules\Attendance\Controllers\AttendanceHistoryController;
use App\Modules\Attendance\Controllers\AttendanceScanController;
use App\Modules\AttendanceRegister\Controllers\AttendanceDashboardController;
use App\Modules\AttendanceRegister\Controllers\AttendanceIncidentController;
use App\Modules\AttendanceRegister\Controllers\AttendanceJustificationController;
use App\Modules\AttendanceRegister\Controllers\AttendanceRegisterController;
use App\Modules\AttendanceRegister\Controllers\AttendanceReportController;
use App\Modules\InstitutionalManagement\Controllers\AcademicStructureController;
use App\Modules\InstitutionalManagement\Controllers\InstitutionController;
use App\Modules\InstitutionalManagement\Controllers\SchoolCalendarController;
use App\Modules\InstitutionalManagement\Controllers\SchoolYearController as InstitutionalSchoolYearController;
use App\Modules\InstitutionalManagement\Controllers\TeacherController;
use App\Modules\InstitutionalManagement\Controllers\TeacherImportController;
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

    // Compatibilidad de rutas anteriores /students/* -> redirige vistas a /institutional/students/*
    Route::prefix('students')->name('students.')->group(function () {
        Route::get('export', [StudentController::class, 'export'])->middleware(ResolveTenant::class)->name('export');
        Route::get('import', [StudentImportController::class, 'index'])->middleware(ResolveTenant::class)->name('import.index');
        Route::get('import/template', [StudentImportController::class, 'template'])->middleware(ResolveTenant::class)->name('import.template');
        Route::post('import/preview', [StudentImportController::class, 'preview'])->middleware(ResolveTenant::class)->name('import.preview');
        Route::post('import/confirm', [StudentImportController::class, 'confirm'])->middleware(ResolveTenant::class)->name('import.confirm');
        Route::get('import/{batch}/errors', [StudentImportController::class, 'errors'])->middleware(ResolveTenant::class)->name('import.errors');

        Route::get('', [StudentController::class, 'index'])->middleware(ResolveTenant::class)->name('index');
        Route::get('create', [StudentController::class, 'create'])->middleware(ResolveTenant::class)->name('create');
        Route::post('', [StudentController::class, 'store'])->middleware(ResolveTenant::class)->name('store');
        Route::get('{student}', [StudentController::class, 'show'])->middleware(ResolveTenant::class)->name('show');
        Route::get('{student}/edit', [StudentController::class, 'edit'])->middleware(ResolveTenant::class)->name('edit');
        Route::put('{student}', [StudentController::class, 'update'])->middleware(ResolveTenant::class)->name('update');
        Route::patch('{student}/status', [StudentController::class, 'changeStatus'])->middleware(ResolveTenant::class)->name('status.update');

        // Enrollments
        Route::post('{student}/enrollments', [StudentEnrollmentController::class, 'store'])->middleware(ResolveTenant::class)->name('enrollments.store');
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
    Route::redirect('attendance', '/attendance/scan')->name('attendance.index');
    Route::prefix('attendance')->name('attendance.')->group(function () {
        Route::get('scan', [AttendanceScanController::class, 'index'])->name('scan');
        Route::get('scanner', [AttendanceScanController::class, 'scanner'])->name('scanner');
        Route::post('scan', [AttendanceScanController::class, 'scan'])
            ->middleware('throttle:120,1')
            ->name('scan.process');
        Route::post('entry', [AttendanceScanController::class, 'registerEntry'])
            ->middleware('throttle:120,1')
            ->name('entry');
        Route::post('exit', [AttendanceScanController::class, 'registerExit'])
            ->middleware('throttle:120,1')
            ->name('exit');
        Route::get('metrics', [AttendanceScanController::class, 'metrics'])->name('metrics');
        Route::get('students/{student}/status', [AttendanceScanController::class, 'studentStatus'])
            ->name('students.status');

        Route::get('history', [AttendanceHistoryController::class, 'index'])->name('history');
        Route::get('history/{event}', [AttendanceHistoryController::class, 'show'])->name('history.show');
        Route::post('events/{event}/void', [AttendanceHistoryController::class, 'void'])->name('events.void');
        Route::get('events/{event}/audit', [AttendanceHistoryController::class, 'audit'])->name('events.audit');

        Route::get('gates', [AttendanceGateController::class, 'index'])->name('gates.index');
        Route::post('gates', [AttendanceGateController::class, 'store'])->name('gates.store');
        Route::put('gates/{gate}', [AttendanceGateController::class, 'update'])->name('gates.update');
        Route::patch('gates/{gate}/toggle', [AttendanceGateController::class, 'toggle'])->name('gates.toggle');
        Route::delete('gates/{gate}', [AttendanceGateController::class, 'destroy'])->name('gates.destroy');
    });

    // Módulo Registro de Asistencia Escolar
    Route::redirect('attendance-register', '/attendance-register/dashboard')->name('attendance-register.index');
    Route::prefix('attendance-register')->name('attendance-register.')->group(function () {
        Route::get('dashboard', [AttendanceDashboardController::class, 'index'])->name('dashboard');
        Route::get('daily', [AttendanceRegisterController::class, 'daily'])->name('daily');

        Route::get('students/{student}', [AttendanceRegisterController::class, 'studentDetail'])->name('students.show');
        Route::get('students/{student}/history', [AttendanceRegisterController::class, 'studentHistory'])->name('students.history');

        Route::post('events/{event}/void', [AttendanceRegisterController::class, 'voidEvent'])->name('events.void');
        Route::post('corrections', [AttendanceRegisterController::class, 'manualCorrection'])->name('corrections.store');

        Route::get('incidents', [AttendanceIncidentController::class, 'index'])->name('incidents.index');
        Route::post('incidents', [AttendanceIncidentController::class, 'store'])->name('incidents.store');
        Route::patch('incidents/{incident}', [AttendanceIncidentController::class, 'update'])->name('incidents.update');

        Route::get('justifications', [AttendanceJustificationController::class, 'index'])->name('justifications.index');
        Route::post('justifications', [AttendanceJustificationController::class, 'store'])->name('justifications.store');
        Route::post('justifications/{justification}/approve', [AttendanceJustificationController::class, 'approve'])->name('justifications.approve');
        Route::post('justifications/{justification}/reject', [AttendanceJustificationController::class, 'reject'])->name('justifications.reject');
        Route::get('justifications/{justification}/document', [AttendanceJustificationController::class, 'downloadDocument'])->name('justifications.document');

        Route::get('reports', [AttendanceReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [AttendanceReportController::class, 'export'])->name('reports.export');
    });

    // Módulo de Gestión Institucional
    Route::redirect('institutional', '/institutional/structure/classrooms');
    Route::prefix('institutional')->name('institutional.')->group(function () {
        Route::get('settings', [InstitutionController::class, 'edit'])
            ->middleware(ResolveTenant::class)
            ->name('settings.edit');
        Route::post('settings', [InstitutionController::class, 'update'])
            ->middleware(ResolveTenant::class)
            ->name('settings.update');
        Route::delete('settings/logo', [InstitutionController::class, 'deleteLogo'])
            ->middleware(ResolveTenant::class)
            ->name('settings.logo.delete');

        // Años Escolares
        Route::middleware(ResolveTenant::class)->group(function () {
            Route::get('school-years', [InstitutionalSchoolYearController::class, 'index'])->name('school-years.index');
            Route::post('school-years', [InstitutionalSchoolYearController::class, 'store'])->name('school-years.store');
            Route::put('school-years/{schoolYear}', [InstitutionalSchoolYearController::class, 'update'])->name('school-years.update');
            Route::patch('school-years/{schoolYear}/activate', [InstitutionalSchoolYearController::class, 'activate'])->name('school-years.activate');
            Route::patch('school-years/{schoolYear}/close', [InstitutionalSchoolYearController::class, 'close'])->name('school-years.close');
            Route::patch('school-years/{schoolYear}/archive', [InstitutionalSchoolYearController::class, 'archive'])->name('school-years.archive');
            Route::delete('school-years/{schoolYear}', [InstitutionalSchoolYearController::class, 'destroy'])->name('school-years.destroy');
        });

        // Estructura Educativa (Vistas independientes: Aulas, Grados, Niveles, Turnos, Tutores, Aforos, Período Lectivo)
        Route::redirect('structure', '/institutional/structure/classrooms');
        Route::middleware(ResolveTenant::class)->group(function () {
            Route::get('structure/classrooms', [AcademicStructureController::class, 'classrooms'])->name('structure.classrooms');
            Route::get('structure/classrooms/create', [AcademicStructureController::class, 'createClassroom'])->name('structure.classrooms.create');
            Route::get('structure/classrooms/{classroom}/edit', [AcademicStructureController::class, 'editClassroom'])->name('structure.classrooms.edit');
        });
        Route::get('structure/grades', [AcademicStructureController::class, 'grades'])
            ->middleware(ResolveTenant::class)
            ->name('structure.grades');
        Route::get('structure/levels', [AcademicStructureController::class, 'levels'])
            ->middleware(ResolveTenant::class)
            ->name('structure.levels');
        Route::get('structure/rooms', [AcademicStructureController::class, 'rooms'])
            ->middleware(ResolveTenant::class)
            ->name('structure.rooms');
        Route::get('structure/shifts', [AcademicStructureController::class, 'shifts'])
            ->middleware(ResolveTenant::class)
            ->name('structure.shifts');
        Route::get('structure/capacity', [AcademicStructureController::class, 'capacity'])
            ->middleware(ResolveTenant::class)
            ->name('structure.capacity');
        Route::get('structure/academic-period', [AcademicStructureController::class, 'academicPeriod'])
            ->middleware(ResolveTenant::class)
            ->name('structure.academic-period');

        Route::middleware(ResolveTenant::class)->group(function () {
            Route::post('levels', [AcademicStructureController::class, 'storeLevel'])->name('levels.store');
            Route::put('levels/{educationalLevel}', [AcademicStructureController::class, 'updateLevel'])->name('levels.update');
            Route::delete('levels/{educationalLevel}', [AcademicStructureController::class, 'destroyLevel'])->name('levels.destroy');
        });

        Route::middleware(ResolveTenant::class)->group(function () {
            Route::post('grades', [AcademicStructureController::class, 'storeGrade'])->name('grades.store');
            Route::put('grades/{grade}', [AcademicStructureController::class, 'updateGrade'])->name('grades.update');
            Route::delete('grades/{grade}', [AcademicStructureController::class, 'destroyGrade'])->name('grades.destroy');
        });

        Route::middleware(ResolveTenant::class)->group(function () {
            Route::post('classrooms', [AcademicStructureController::class, 'storeClassroom'])->name('classrooms.store');
            Route::put('classrooms/{classroom}', [AcademicStructureController::class, 'updateClassroom'])->name('classrooms.update');
            Route::delete('classrooms/{classroom}', [AcademicStructureController::class, 'destroyClassroom'])->name('classrooms.destroy');
        });

        Route::middleware(ResolveTenant::class)->group(function () {
            Route::post('shifts', [AcademicStructureController::class, 'storeShift'])->name('shifts.store');
            Route::put('shifts/{schoolShift}', [AcademicStructureController::class, 'updateShift'])->name('shifts.update');
            Route::delete('shifts/{schoolShift}', [AcademicStructureController::class, 'destroyShift'])->name('shifts.destroy');
        });

        // Calendario Escolar y Feriados
        Route::get('calendar', [SchoolCalendarController::class, 'index'])
            ->middleware(ResolveTenant::class)
            ->name('calendar.index');
        Route::post('calendar/events', [SchoolCalendarController::class, 'storeEvent'])
            ->middleware(ResolveTenant::class)
            ->name('calendar.events.store');
        Route::put('calendar/events/{event}', [SchoolCalendarController::class, 'updateEvent'])
            ->middleware(ResolveTenant::class)
            ->name('calendar.events.update');
        Route::delete('calendar/events/{event}', [SchoolCalendarController::class, 'destroyEvent'])
            ->middleware(ResolveTenant::class)
            ->name('calendar.events.destroy');

        // Matrículas, Estudiantes y Docentes
        Route::get('enrollments', [AcademicStructureController::class, 'enrollments'])->middleware(ResolveTenant::class)->name('enrollments.index');
        Route::get('enrollments/create', [AcademicStructureController::class, 'createEnrollment'])->middleware(ResolveTenant::class)->name('enrollments.create');
        Route::post('enrollments', [AcademicStructureController::class, 'storeEnrollment'])->middleware(ResolveTenant::class)->name('enrollments.store');
        Route::prefix('students')->name('students.')->group(function () {
            Route::get('export', [StudentController::class, 'export'])->middleware(ResolveTenant::class)->name('export');
            Route::get('import', [StudentImportController::class, 'index'])->middleware(ResolveTenant::class)->name('import');
            Route::get('import/template', [StudentImportController::class, 'template'])->middleware(ResolveTenant::class)->name('import.template');
            Route::post('import/preview', [StudentImportController::class, 'preview'])->middleware(ResolveTenant::class)->name('import.preview');
            Route::post('import/confirm', [StudentImportController::class, 'confirm'])->middleware(ResolveTenant::class)->name('import.confirm');
            Route::get('import/{batch}/errors', [StudentImportController::class, 'errors'])->middleware(ResolveTenant::class)->name('import.errors');

            Route::get('', [StudentController::class, 'index'])->middleware(ResolveTenant::class)->name('index');
            Route::get('create', [StudentController::class, 'create'])->middleware(ResolveTenant::class)->name('create');
            Route::post('', [StudentController::class, 'store'])->middleware(ResolveTenant::class)->name('store');
            Route::get('{student}', [StudentController::class, 'show'])->middleware(ResolveTenant::class)->name('show');
            Route::get('{student}/edit', [StudentController::class, 'edit'])->middleware(ResolveTenant::class)->name('edit');
            Route::put('{student}', [StudentController::class, 'update'])->middleware(ResolveTenant::class)->name('update');
            Route::patch('{student}/status', [StudentController::class, 'changeStatus'])->middleware(ResolveTenant::class)->name('status.update');
            Route::post('{student}/enrollments', [StudentEnrollmentController::class, 'store'])->middleware(ResolveTenant::class)->name('enrollments.store');
        });
        Route::get('teachers', [TeacherController::class, 'index'])->middleware(ResolveTenant::class)->name('teachers.index');
        Route::get('teachers/import', [TeacherImportController::class, 'index'])->middleware(ResolveTenant::class)->name('teachers.import');
        Route::get('teachers/import/template', [TeacherImportController::class, 'template'])->middleware(ResolveTenant::class)->name('teachers.import.template');
        Route::post('teachers/import/preview', [TeacherImportController::class, 'preview'])->middleware(ResolveTenant::class)->name('teachers.import.preview');
        Route::post('teachers/import/confirm', [TeacherImportController::class, 'confirm'])->middleware(ResolveTenant::class)->name('teachers.import.confirm');
        Route::get('teachers/import/{batch}/errors', [TeacherImportController::class, 'errors'])->middleware(ResolveTenant::class)->name('teachers.import.errors');
        Route::get('teachers/create', [TeacherController::class, 'create'])->middleware(ResolveTenant::class)->name('teachers.create');
        Route::get('teachers/{teacher}/edit', [TeacherController::class, 'edit'])->middleware(ResolveTenant::class)->name('teachers.edit');
        Route::post('teachers', [TeacherController::class, 'store'])->middleware(ResolveTenant::class)->name('teachers.store');
        Route::put('teachers/{teacher}', [TeacherController::class, 'update'])->middleware(ResolveTenant::class)->name('teachers.update');
        Route::delete('teachers/{teacher}', [TeacherController::class, 'destroy'])->middleware(ResolveTenant::class)->name('teachers.destroy');
    });
});

require __DIR__.'/settings.php';
