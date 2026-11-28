<?php

namespace App\Modules\InstitutionalManagement\Models;

use App\Modules\Attendance\Enums\UnclosedDeparturePolicy;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $name
 * @property string|null $trade_name
 * @property string|null $modular_code
 * @property string|null $local_code
 * @property string|null $ruc
 * @property string $country
 * @property string|null $department
 * @property string|null $province
 * @property string|null $district
 * @property string $address
 * @property string|null $reference
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $website
 * @property int $entry_tolerance_minutes
 * @property int $early_exit_tolerance_minutes
 * @property UnclosedDeparturePolicy $unclosed_departure_policy
 * @property string|null $logo_path
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string|null $logo_url
 */
class Institution extends Model
{
    use HasFactory;

    protected $table = 'institutions';

    protected $fillable = [
        'name',
        'trade_name',
        'modular_code',
        'local_code',
        'ruc',
        'country',
        'department',
        'province',
        'district',
        'address',
        'reference',
        'phone',
        'email',
        'website',
        'entry_tolerance_minutes',
        'early_exit_tolerance_minutes',
        'unclosed_departure_policy',
        'logo_path',
        'is_active',
    ];

    protected $appends = [
        'logo_url',
    ];

    protected static function booted(): void
    {
        $upperFields = [
            'name',
            'trade_name',
            'modular_code',
            'local_code',
            'ruc',
            'country',
            'department',
            'province',
            'district',
            'address',
            'reference',
            'phone',
        ];

        static::retrieved(function (Institution $institution) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($institution->attributes[$field]) && is_string($institution->attributes[$field])) {
                    $institution->attributes[$field] = mb_strtoupper(trim($institution->attributes[$field]), 'UTF-8');
                    $institution->syncOriginalAttribute($field);
                }
            }
        });

        static::saving(function (Institution $institution) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($institution->attributes[$field]) && is_string($institution->attributes[$field])) {
                    $institution->attributes[$field] = mb_strtoupper(trim($institution->attributes[$field]), 'UTF-8');
                }
            }

            if (isset($institution->attributes['email']) && is_string($institution->attributes['email'])) {
                $institution->attributes['email'] = mb_strtolower(trim($institution->attributes['email']), 'UTF-8');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'entry_tolerance_minutes' => 'integer',
            'early_exit_tolerance_minutes' => 'integer',
            'unclosed_departure_policy' => UnclosedDeparturePolicy::class,
        ];
    }

    /**
     * Get the singleton current active institution.
     */
    public static function current(): ?self
    {
        return static::where('is_active', true)->first() ?: static::first();
    }

    /**
     * Public storage URL for the institutional logo.
     */
    protected function logoUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (! $this->logo_path) {
                    return null;
                }

                return Storage::disk('public')->url($this->logo_path);
            }
        );
    }
}
