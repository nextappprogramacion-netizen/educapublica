<?php

namespace App\Modules\InstitutionalManagement\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InstitutionalManagement\Actions\UpdateInstitution;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Requests\UpdateInstitutionRequest;
use App\Modules\InstitutionalManagement\Services\InstitutionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InstitutionController extends Controller
{
    public function __construct(
        protected InstitutionService $service
    ) {}

    /**
     * Institutional settings view.
     */
    public function edit(Request $request): Response
    {
        Gate::authorize('view', Institution::class);

        return Inertia::render('institutional/Settings', [
            'institution' => $this->service->getInstitution(),
            'canManage' => $request->user()?->can('manageInstitution', Institution::class) ?? false,
        ]);
    }

    /**
     * Update institutional data and logo.
     */
    public function update(
        UpdateInstitutionRequest $request,
        UpdateInstitution $action
    ): RedirectResponse {
        Gate::authorize('manageInstitution', Institution::class);

        $data = $request->validated();
        $logo = $request->file('logo');

        $reason = is_string($request->input('reason'))
            ? mb_strtoupper(trim($request->input('reason')), 'UTF-8')
            : null;

        $action->execute(
            data: $data,
            logo: $logo,
            user: $request->user(),
            reason: $reason
        );

        return back()->with('success', 'Datos institucionales actualizados correctamente.');
    }

    /**
     * Delete institutional logo.
     */
    public function deleteLogo(Request $request): RedirectResponse
    {
        Gate::authorize('manageInstitution', Institution::class);

        $this->service->deleteLogo($request->user());

        return back()->with('success', 'Logo institucional eliminado correctamente.');
    }
}
