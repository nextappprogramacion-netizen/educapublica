<?php

namespace App\Providers;

use App\Modules\Attendance\Commands\ClosePendingDeparturesCommand;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Policies\AttendancePolicy;
use App\Modules\AttendanceRegister\Models\AttendanceIncident;
use App\Modules\AttendanceRegister\Models\AttendanceJustification;
use App\Modules\AttendanceRegister\Policies\AttendanceRegisterPolicy;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Policies\InstitutionalPolicy;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\QrIdentification\Policies\StudentQrPolicy;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Policies\StudentPolicy;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(StudentQrCode::class, StudentQrPolicy::class);
        Gate::policy(AttendanceEvent::class, AttendancePolicy::class);
        Gate::policy(AttendanceIncident::class, AttendanceRegisterPolicy::class);
        Gate::policy(AttendanceJustification::class, AttendanceRegisterPolicy::class);
        Gate::policy(Institution::class, InstitutionalPolicy::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                ClosePendingDeparturesCommand::class,
            ]);
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        setlocale(LC_TIME, 'es_PE.UTF-8', 'es_PE', 'Spanish_Peru', 'Spanish', 'es');

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
