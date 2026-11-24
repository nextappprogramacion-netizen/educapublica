<?php

use App\Modules\AcademicStructure\Controllers\ClassroomController;
use App\Modules\AcademicStructure\Controllers\EducationalLevelController;
use App\Modules\AcademicStructure\Controllers\SchoolYearController;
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
        // Niveles
        Route::get('levels', [EducationalLevelController::class, 'index'])->name('levels.index');
        Route::post('levels', [EducationalLevelController::class, 'store'])->name('levels.store');
        Route::put('levels/{level}', [EducationalLevelController::class, 'update'])->name('levels.update');

        // Redirección y compatibilidad hacia /students/classrooms
        Route::get('classrooms', fn () => redirect()->route('students.classrooms.index'))->name('classrooms.index');
        Route::post('classrooms', [ClassroomController::class, 'store'])->name('classrooms.store');
        Route::put('classrooms/{classroom}', [ClassroomController::class, 'update'])->name('classrooms.update');

        // Años Escolares
        Route::get('school-years', [SchoolYearController::class, 'index'])->name('school-years.index');
        Route::post('school-years', [SchoolYearController::class, 'store'])->name('school-years.store');
        Route::patch('school-years/{schoolYear}/activate', [SchoolYearController::class, 'activate'])->name('school-years.activate');
    });
});

require __DIR__.'/settings.php';
