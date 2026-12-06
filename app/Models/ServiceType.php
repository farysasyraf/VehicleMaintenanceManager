<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceType extends Model
{
    protected $guarded = ['id', 'user_id'];

    public const CATEGORIES = [
        'maintenance' => 'Maintenance',
        'drivetrain' => 'Drivetrain (chain / CVT)',
        'repair' => 'Repair',
        'tyres' => 'Tyres & wheels',
        'electrical' => 'Electrical',
        'inspection' => 'Inspection',
        'cosmetic' => 'Cosmetic',
        'other' => 'Other',
    ];

    /** Choices for custom job types. */
    public const APPLIES_TO = [
        '' => 'All vehicles',
        'car' => 'Cars only',
        'motorcycle,scooter' => 'Motorcycles & scooters',
        'motorcycle' => 'Motorcycles only',
        'scooter' => 'Scooters only',
    ];

    /** Schedule items ticked by default when adding a vehicle of each type. */
    public const STARTER_SETS = [
        'car' => ['Engine oil', 'Oil filter', 'Air filter', 'Spark plugs', 'Coolant', 'Brake fluid', 'Tyre rotation'],
        'motorcycle' => ['Engine oil', 'Oil filter', 'Chain clean & lube', 'Chain slack adjustment', 'Spark plugs', 'Air filter', 'Brake fluid'],
        'scooter' => ['Engine oil', 'Gear oil (final drive)', 'CVT service (clean, rollers)', 'CVT drive belt', 'Spark plugs', 'Air filter'],
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPreset(): bool
    {
        return $this->user_id === null;
    }

    /** Presets plus the given user's own custom types. */
    public function scopeAvailableTo(Builder $query, User $user): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id))
            ->orderBy('name');
    }

    /** Only types that make sense for this vehicle type. */
    public function scopeForVehicleType(Builder $query, string $type): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('applies_to')->orWhere('applies_to', '')
            ->orWhere('applies_to', 'like', "%{$type}%"));
    }

    public function appliesTo(string $vehicleType): bool
    {
        return ! $this->applies_to || in_array($vehicleType, explode(',', $this->applies_to), true);
    }

    /** @return array{0: ?int, 1: ?int} [km, months] for a vehicle type */
    public function intervalsFor(string $vehicleType): array
    {
        if (Vehicle::isTwoWheelerType($vehicleType) && ($this->moto_interval_km || $this->moto_interval_months)) {
            return [$this->moto_interval_km, $this->moto_interval_months];
        }

        return [$this->default_interval_km, $this->default_interval_months];
    }

    public function hasIntervalFor(string $vehicleType): bool
    {
        [$km, $months] = $this->intervalsFor($vehicleType);

        return (bool) ($km || $months);
    }

    public function defaultIntervalLabel(?string $vehicleType = null): string
    {
        [$km, $months] = $vehicleType
            ? $this->intervalsFor($vehicleType)
            : [$this->default_interval_km, $this->default_interval_months];

        $parts = [];
        if ($km) {
            $parts[] = number_format($km).' km';
        }
        if ($months) {
            $parts[] = $months.' '.($months == 1 ? 'month' : 'months');
        }

        return $parts ? implode(' or ', $parts) : '—';
    }

    public function appliesToLabel(): string
    {
        return self::APPLIES_TO[$this->applies_to ?? ''] ?? ucwords(str_replace(',', ' & ', $this->applies_to));
    }
}
