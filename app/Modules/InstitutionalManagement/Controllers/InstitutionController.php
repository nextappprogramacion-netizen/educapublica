<?php

namespace App\Modules\InstitutionalManagement\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InstitutionalManagement\Actions\UpdateInstitution;
use App\Modules\InstitutionalManagement\Requests\UpdateInstitutionRequest;
use App\Modules\InstitutionalManagement\Services\InstitutionService;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
    public function edit(Request $request, TenantContext $context, TenantPermissions $permissions): Response
    {
        $user = $request->user();
        abort_unless($user && $permissions->allows($user, 'institutional.settings.view'), 403);

        return Inertia::render('institutional/Settings', [
            'institution' => $this->service->getInstitution($context->idOrFail()),
            'canManage' => $permissions->allows($user, 'institutional.settings.update'),
        ]);
    }

    /**
     * Update institutional data and logo.
     */
    public function update(
        UpdateInstitutionRequest $request,
        UpdateInstitution $action,
        TenantContext $context,
        TenantPermissions $permissions,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user && $permissions->allows($user, 'institutional.settings.update'), 403);

        $data = $request->validated();
        $logo = $request->file('logo');

        $reason = is_string($request->input('reason'))
            ? mb_strtoupper(trim($request->input('reason')), 'UTF-8')
            : null;

        $action->execute(
            institutionId: $context->idOrFail(),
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
    public function deleteLogo(Request $request, TenantContext $context, TenantPermissions $permissions): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $permissions->allows($user, 'institutional.settings.update'), 403);

        $this->service->deleteLogo($context->idOrFail(), $user);

        return back()->with('success', 'Logo institucional eliminado correctamente.');
    }
}
