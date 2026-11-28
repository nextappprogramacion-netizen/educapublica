<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! User::where('email', 'test@example.com')->exists()) {
            User::factory()->create([
                'name' => 'DIRECTOR ADMINISTRADOR',
                'email' => 'test@example.com',
                'role' => 'admin',
                'permissions' => ['*'],
            ]);
        }

        $this->call([
            AcademicStructureSeeder::class,
            InstitutionalManagementSeeder::class,
            AttendanceGateSeeder::class,
            StudentSeeder::class,
            AttendanceDemoSeeder::class,
        ]);
    }
}
