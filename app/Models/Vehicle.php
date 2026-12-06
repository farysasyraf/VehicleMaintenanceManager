<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class Vehicle extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return [
            'odometer_updated_at' => 'datetime',
            'purchase_date' => 'date',
            'purchase_price' => 'decimal:2',
            'archived_at' => 'datetime',
        ];
    }

    private ?float $avgKmPerDayCache = null;
    private bool $avgComputed = false;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function serviceRecords(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class)->chaperone();
    }

    public function odometerReadings(): HasMany
    {
        return $this->hasMany(OdometerReading::class);
    }

    public function fuelLogs(): HasMany
    {
        return $this->hasMany(FuelLog::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VehicleDocument::class);
    }

    public const TYPES = [
        'car' => 'Car',
        'motorcycle' => 'Motorcycle',
        'scooter' => 'Scooter',
    ];

    public static function isTwoWheelerType(?string $type): bool
    {
        return in_array($type, ['motorcycle', 'scooter'], true);
    }

    public function isTwoWheeler(): bool
    {
        return self::isTwoWheelerType($this->type);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? 'Vehicle';
    }

    /**
     * Put a job type on this vehicle's schedule using the right intervals for
     * the vehicle type, with warning thresholds scaled to the interval
     * (so a 500 km chain lube doesn't sit permanently on "due soon").
     */
    public function addSchedule(ServiceType $type, array $attributes = []): MaintenanceSchedule
    {
        [$km, $months] = $type->intervalsFor($this->type ?? 'car');
        $km = array_key_exists('interval_km', $attributes) ? $attributes['interval_km'] : $km;
        $months = array_key_exists('interval_months', $attributes) ? $attributes['interval_months'] : $months;

        $defaults = array_merge(
            ['interval_km' => $km, 'interval_months' => $months],
            MaintenanceSchedule::thresholdsFor($km, $months),
        );

        $attributes = array_filter($attributes, fn ($v) => $v !== null && $v !== '');

        return $this->schedules()->firstOrCreate(
            ['service_type_id' => $type->id],
            array_merge($defaults, $attributes),
        );
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->nickname ?: trim("{$this->make} {$this->model}");
    }

    public function getFullNameAttribute(): string
    {
        return trim(($this->year ? $this->year.' ' : '')."{$this->make} {$this->model}");
    }

    public function getPhotoUrlAttribute(): ?string
    {
        // Served through a route (not /storage) so it works on the phone app too.
        // The ?v= part changes with each new photo, so the browser never shows a stale one.
        return $this->photo_path
            ? route('vehicles.photo.show', ['vehicle' => $this, 'v' => substr(md5($this->photo_path), 0, 8)], false)
            : null;
    }

    /**
     * Log an odometer reading. The vehicle's odometer only ever moves forward.
     */
    public function recordOdometer(?int $km, $date = null, string $source = 'manual'): void
    {
        if ($km === null || $km <= 0) {
            return;
        }

        $date = $date ? Carbon::parse($date) : now();

        $this->odometerReadings()->create([
            'reading' => $km,
            'recorded_on' => $date->toDateString(),
            'source' => $source,
        ]);

        if ($km > $this->odometer) {
            $this->odometer = $km;
            $this->odometer_updated_at = now();
            $this->save();
        }

        $this->avgComputed = false;
    }

    /**
     * Fix a mistyped (too high) mileage: set the odometer to $km and drop the
     * readings above it, so the wrong number no longer counts anywhere.
     */
    public function correctOdometer(int $km, $date = null): void
    {
        $this->odometerReadings()->where('reading', '>', $km)->delete();

        $this->odometerReadings()->create([
            'reading' => $km,
            'recorded_on' => ($date ? Carbon::parse($date) : now())->toDateString(),
            'source' => 'correction',
        ]);

        $this->odometer = $km;
        $this->odometer_updated_at = now();
        $this->save();
        $this->avgComputed = false;
    }

    /**
     * Average km driven per day, based on odometer readings from the last
     * 180 days (falls back to all history). Null when there isn't enough data.
     */
    public function averageKmPerDay(): ?float
    {
        if ($this->avgComputed) {
            return $this->avgKmPerDayCache;
        }
        $this->avgComputed = true;

        $readings = $this->odometerReadings()
            ->where('recorded_on', '>=', now()->subDays(180)->toDateString())
            ->orderBy('recorded_on')->get(['reading', 'recorded_on']);

        if ($readings->count() < 2) {
            $readings = $this->odometerReadings()->orderBy('recorded_on')->get(['reading', 'recorded_on']);
        }

        if ($readings->count() < 2) {
            return $this->avgKmPerDayCache = null;
        }

        $first = $readings->first();
        $last = $readings->sortByDesc('reading')->first();
        $days = Carbon::parse($first->recorded_on)->diffInDays(Carbon::parse($last->recorded_on));
        $km = $last->reading - $first->reading;

        if ($days < 7 || $km <= 0) {
            return $this->avgKmPerDayCache = null;
        }

        return $this->avgKmPerDayCache = round($km / $days, 1);
    }

    /** Count of overdue and coming-up items (schedules + documents). */
    public function attentionCounts(): array
    {
        $states = $this->schedules->where('active', true)->map(fn ($s) => $s->status()->state)
            ->merge($this->documents->map(fn ($d) => $d->status()));

        return [
            'overdue' => $states->filter(fn ($s) => $s === 'overdue')->count(),
            'due_soon' => $states->filter(fn ($s) => $s === 'due_soon')->count(),
        ];
    }

    /** One-line health summary, e.g. "2 things need attention". */
    public function healthSummary(): string
    {
        ['overdue' => $o, 'due_soon' => $d] = $this->attentionCounts();
        if ($o) {
            return $o === 1 ? '1 thing needs attention' : "{$o} things need attention";
        }
        if ($d) {
            return $d === 1 ? '1 thing coming up' : "{$d} things coming up";
        }

        return $this->schedules->isEmpty() ? 'No reminders set up yet' : 'All good';
    }

    /** Worst status across active schedules and documents. */
    public function overallStatus(): string
    {
        $statuses = $this->schedules->where('active', true)->map(fn ($s) => $s->status()->state)
            ->merge($this->documents->map(fn ($d) => $d->status()));

        foreach (['overdue', 'due_soon', 'ok'] as $s) {
            if ($statuses->contains($s)) {
                return $s;
            }
        }

        return 'unknown';
    }

    public function lastService(): ?ServiceRecord
    {
        return $this->serviceRecords->sortByDesc(fn ($r) => $r->performed_on->format('Ymd').str_pad($r->id, 10, '0', STR_PAD_LEFT))->first();
    }

    /** The next schedule item to come due (soonest effective date / fewest km). */
    public function nextService(): ?MaintenanceSchedule
    {
        return $this->schedules->where('active', true)
            ->filter(fn ($s) => $s->status()->state !== 'unknown')
            ->sortBy(fn ($s) => $s->status()->sortKey())
            ->first();
    }

    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }
}
