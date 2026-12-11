<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'tenant' => fn (): ?array => $this->tenantData($request),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * @return array{activeInstitutionId: int, institutions: list<array{id: int, name: string}>}|null
     */
    private function tenantData(Request $request): ?array
    {
        $user = $request->user();
        $activeInstitutionId = $request->attributes->get('activeInstitutionId');

        if ($user === null || ! is_int($activeInstitutionId)) {
            return null;
        }

        $institutionIds = app(TenantResolver::class)->authorizedInstitutionIds($user);
        $institutions = DB::table('institutions')
            ->whereIn('id', $institutionIds)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn (object $institution): array => [
                'id' => (int) $institution->id,
                'name' => $institution->name,
            ])
            ->values()
            ->all();

        return [
            'activeInstitutionId' => $activeInstitutionId,
            'institutions' => $institutions,
        ];
    }
}
