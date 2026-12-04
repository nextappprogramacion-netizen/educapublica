<?php

namespace App\Support\Tenancy;

use App\Modules\InstitutionalManagement\Models\Institution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

trait BelongsToInstitution
{
    public static function bootBelongsToInstitution(): void
    {
        static::addGlobalScope('institution', function (Builder $builder): void {
            $institutionId = app(TenantContext::class)->idOrFail();
            $builder->where($builder->getModel()->qualifyColumn('institution_id'), $institutionId);
        });

        static::creating(function (Model $model): void {
            $activeInstitutionId = app(TenantContext::class)->idOrFail();
            $currentValue = $model->getAttribute('institution_id');

            if ($currentValue === null) {
                $model->setAttribute('institution_id', $activeInstitutionId);

                return;
            }

            if ((int) $currentValue !== $activeInstitutionId) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Cannot create %s for institution %d while active institution context is %d.',
                        $model::class,
                        (int) $currentValue,
                        $activeInstitutionId
                    )
                );
            }
        });

        static::updating(function (Model $model): void {
            $activeInstitutionId = app(TenantContext::class)->idOrFail();

            if ($model->isDirty('institution_id') && (int) $model->getAttribute('institution_id') !== $activeInstitutionId) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Cannot reassign %s to institution %d while active institution context is %d.',
                        $model::class,
                        (int) $model->getAttribute('institution_id'),
                        $activeInstitutionId
                    )
                );
            }
        });
    }

    /**
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'institution_id');
    }
}
