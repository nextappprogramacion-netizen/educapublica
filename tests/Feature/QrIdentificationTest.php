<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\QrIdentification\Actions\GenerateStudentQr;
use App\Modules\QrIdentification\Actions\RegenerateStudentQr;
use App\Modules\QrIdentification\Actions\RevokeStudentQr;
use App\Modules\QrIdentification\Enums\QrCodeStatus;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\QrIdentification\Services\QrGeneratorService;
use App\Modules\QrIdentification\Services\QrTokenService;
use App\Modules\QrIdentification\Services\StudentCardService;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->user = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);

    $this->level = EducationalLevel::firstOrCreate(
        ['code' => 'SEC'],
        ['name' => 'Secundaria', 'is_active' => true]
    );

    $this->year = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_active' => true]
    );

    $this->classroom = Classroom::firstOrCreate(
        [
            'educational_level_id' => $this->level->id,
            'grade' => '3.º grado',
            'section' => 'B',
        ],
        ['is_active' => true]
    );

    $this->student = Student::create([
        'code' => 'ALU-2026-0099',
        'first_name' => 'Cesar',
        'last_name' => 'Vallejo',
        'document_type' => 'DNI',
        'document_number' => '71829304',
        'status' => StudentStatus::Active,
    ]);

    StudentEnrollment::create([
        'student_id' => $this->student->id,
        'classroom_id' => $this->classroom->id,
        'school_year_id' => $this->year->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => now(),
    ]);

    $this->tokenService = app(QrTokenService::class);
    $this->generatorService = app(QrGeneratorService::class);
    $this->cardService = app(StudentCardService::class);
});

test('generates secure random token with 256-bit entropy and matching SHA-256 hash', function () {
    $tokenObj = $this->tokenService->generateToken();

    expect($tokenObj->plainToken)
        ->toBeString()
        ->toHaveLength(64) // 32 bytes hex encoded = 64 characters
        ->and(ctype_xdigit($tokenObj->plainToken))->toBeTrue()
        ->and($tokenObj->tokenHash)->toBe(hash('sha256', $tokenObj->plainToken));
});

test('generates unique tokens across multiple calls', function () {
    $tokens = [];
    for ($i = 0; $i < 50; $i++) {
        $t = $this->tokenService->generateToken();
        $tokens[] = $t->plainToken;
    }

    expect(count(array_unique($tokens)))->toBe(50);
});

test('generates high contrast PNG binary and data URI from Endroid QR Code', function () {
    $token = $this->tokenService->generateToken();

    $binary = $this->generatorService->generatePngBinary($token->plainToken);
    expect($binary)->toBeString()->not->toBeEmpty();
    // Check PNG signature: \x89PNG\r\n\x1a\n
    expect(substr($binary, 0, 8))->toBe("\x89PNG\r\n\x1a\n");

    $dataUri = $this->generatorService->generatePngDataUri($token->plainToken);
    expect($dataUri)->toStartWith('data:image/png;base64,');
});

test('generates active QR code for student and saves image securely in private storage', function () {
    $action = app(GenerateStudentQr::class);
    $result = $action->execute($this->student, $this->user);

    expect($result['qrCode'])->toBeInstanceOf(StudentQrCode::class)
        ->and($result['qrCode']->student_id)->toBe($this->student->id)
        ->and($result['qrCode']->status)->toBe(QrCodeStatus::ACTIVE)
        ->and($result['qrCode']->created_by)->toBe($this->user->id);

    // Verify token hash is stored, not plain token
    expect($result['qrCode']->token_hash)->toBe(hash('sha256', $result['plainToken']));
    $this->assertDatabaseHas('student_qr_codes', [
        'id' => $result['qrCode']->id,
        'student_id' => $this->student->id,
        'token_hash' => $result['qrCode']->token_hash,
        'status' => 'ACTIVE',
    ]);

    // Verify QR image was saved to storage
    $imagePath = "qr-codes/{$result['qrCode']->token_hash}.png";
    expect(Storage::disk('local')->exists($imagePath))->toBeTrue();
});

test('prevents generating a duplicate active QR code for a student', function () {
    $action = app(GenerateStudentQr::class);
    $action->execute($this->student, $this->user);

    expect(fn () => $action->execute($this->student, $this->user))
        ->toThrow(ValidationException::class);
});

test('revokes an active QR code with reason and revoking user recorded', function () {
    $generateAction = app(GenerateStudentQr::class);
    $issued = $generateAction->execute($this->student, $this->user);

    $revokeAction = app(RevokeStudentQr::class);
    $revoked = $revokeAction->execute($issued['qrCode'], 'Carnet extraviado por el alumno', $this->user);

    expect($revoked->status)->toBe(QrCodeStatus::REVOKED)
        ->and($revoked->revoked_at)->not->toBeNull()
        ->and($revoked->revoked_by)->toBe($this->user->id)
        ->and($revoked->revocation_reason)->toBe('Carnet extraviado por el alumno');

    // Cannot re-revoke an already revoked code
    expect(fn () => $revokeAction->execute($revoked, 'Intento duplicado', $this->user))
        ->toThrow(ValidationException::class);
});

test('regenerates QR code atomically, invalidating previous code immediately and issuing a new one', function () {
    $generateAction = app(GenerateStudentQr::class);
    $first = $generateAction->execute($this->student, $this->user);

    $regenerateAction = app(RegenerateStudentQr::class);
    $newResult = $regenerateAction->execute($this->student, 'Tarjeta dañada', $this->user);

    // First QR code must be REVOKED
    $firstRecord = $first['qrCode']->fresh();
    expect($firstRecord->status)->toBe(QrCodeStatus::REVOKED)
        ->and($firstRecord->revocation_reason)->toContain('Tarjeta dañada');

    // New QR code must be ACTIVE with a completely distinct hash
    expect($newResult['qrCode']->status)->toBe(QrCodeStatus::ACTIVE)
        ->and($newResult['qrCode']->id)->not->toBe($firstRecord->id)
        ->and($newResult['qrCode']->token_hash)->not->toBe($firstRecord->token_hash);

    // Student has exactly ONE active QR code
    expect($this->student->qrCodes()->where('status', 'ACTIVE')->count())->toBe(1);

    // Old token must fail validation
    $oldValidation = $this->tokenService->validate($first['plainToken']);
    expect($oldValidation->isValid)->toBeFalse()
        ->and($oldValidation->errorMessage)->toContain('revocada');

    // New token must succeed validation
    $newValidation = $this->tokenService->validate($newResult['plainToken']);
    expect($newValidation->isValid)->toBeTrue()
        ->and($newValidation->student?->id)->toBe($this->student->id);
});

test('validation service validates active token and returns complete student payload', function () {
    $generateAction = app(GenerateStudentQr::class);
    $issued = $generateAction->execute($this->student, $this->user);

    $validation = $this->tokenService->validate($issued['plainToken']);

    expect($validation->isValid)->toBeTrue()
        ->and($validation->student)->not->toBeNull()
        ->and($validation->student?->code)->toBe('ALU-2026-0099')
        ->and($validation->payload)->toBeArray()
        ->and($validation->payload['student_code'])->toBe('ALU-2026-0099')
        ->and($validation->payload['educational_level'])->toBe('Secundaria')
        ->and($validation->payload['grade'])->toBe('3.º GRADO')
        ->and($validation->payload['section'])->toBe('B');
});

test('validation service rejects unknown tokens', function () {
    $validation = $this->tokenService->validate('nonexistent-token-string-12345');

    expect($validation->isValid)->toBeFalse()
        ->and($validation->errorMessage)->toContain('no registrada o inexistente');
});

test('validation service rejects QR when student is inactive', function () {
    $generateAction = app(GenerateStudentQr::class);
    $issued = $generateAction->execute($this->student, $this->user);

    // Student becomes INACTIVE
    $this->student->update(['status' => StudentStatus::Inactive]);

    $validation = $this->tokenService->validate($issued['plainToken']);

    expect($validation->isValid)->toBeFalse()
        ->and($validation->errorMessage)->toContain('no se encuentra en estado ACTIVO');
});

test('card service generates card data with fallback when student has no photo', function () {
    $cardData = $this->cardService->getCardData($this->student);

    expect($cardData['photo_base64'])->toBeNull()
        ->and($cardData['student']['full_name'])->toBe('VALLEJO, CESAR')
        ->and($cardData['academic_level'])->toBe('Secundaria')
        ->and($cardData['classroom_name'])->toContain('3.º GRADO - B');
});

test('card service loads photo base64 when student has a photograph', function () {
    $fakeImage = "\x89PNG\r\n\x1a\nfake-image-bytes";
    Storage::disk('public')->put('students/photos/test.png', $fakeImage);
    $this->student->update(['photo_path' => 'students/photos/test.png']);

    $cardData = $this->cardService->getCardData($this->student);

    expect($cardData['photo_base64'])->not->toBeNull()
        ->and($cardData['photo_base64'])->toStartWith('data:image/');
});

test('renders individual PDF and bulk PDF without exceptions', function () {
    $generateAction = app(GenerateStudentQr::class);
    $generateAction->execute($this->student, $this->user);

    $individualPdf = $this->cardService->renderIndividualPdf($this->student);
    $output = $individualPdf->output();

    expect($output)->toBeString()->not->toBeEmpty()
        ->and(substr($output, 0, 4))->toBe('%PDF');

    $bulkPdf = $this->cardService->renderBulkPdf([$this->student]);
    $bulkOutput = $bulkPdf->output();

    expect($bulkOutput)->toBeString()->not->toBeEmpty()
        ->and(substr($bulkOutput, 0, 4))->toBe('%PDF');
});
