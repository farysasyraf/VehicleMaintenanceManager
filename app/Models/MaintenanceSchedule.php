<?php

namespace App\Models;

use App\Support\ScheduleStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class MaintenanceSchedule extends Model
{
    protected $guarded = ['id', 'vehicle_id'];

    protected function casts(): array
    {
        return [
            'last_done_on' => 'date',
            'active' => 'boolean',
        ];
    }

    private ?ScheduleStatus $statusCache = null;

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    /**
     * Sensible "warn me" windows for an interval: ~15% of the distance
     * (100–1,000 km) and ~20% of the time (5–30 days).
     *
     * @return array{due_soon_km: int, due_soon_days: int}
     */
    public static function thresholdsFor(?int $intervalKm, ?int $intervalMonths): array
    {
        $km = $intervalKm ? (int) max(100, min(1000, round($intervalKm * 0.15 / 50) * 50)) : 1000;
        $days = $intervalMonths ? (int) max(5, min(30, round($intervalMonths * 30 * 0.2))) : 30;

        return ['due_soon_km' => $km, 'due_soon_days' => $days];
    }

    public function refreshStatus(): ScheduleStatus
    {
        $this->statusCache = null;

        return $this->status();
    }

    /**
     * Compute OK / due soon / overdue using km OR months, whichever comes first.
     */
    public function status(?Carbon $today = null): ScheduleStatus
    {
        if ($this->statusCache && ! $today) {
            return $this->statusCache;
        }

        $today = ($today ?? now())->copy()->startOfDay();
        $currentKm = (int) $this->vehicle->odometer;

        $nextDueKm = ($this->interval_km && $this->last_done_km !== null)
            ? $this->last_done_km + $this->interval_km
            : null;

        $nextDueDate = ($this->interval_months && $this->last_done_on)
            ? $this->last_done_on->copy()->startOfDay()->addMonthsNoOverflow($this->interval_months)
            : null;

        if ($nextDueKm === null && $nextDueDate === null) {
            return $this->statusCache = new ScheduleStatus('unknown', null, null, null, null, null, null, '', null);
        }

        $kmRemaining = $nextDueKm !== null ? $nextDueKm - $currentKm : null;
        $daysRemaining = $nextDueDate !== null ? (int) $today->diffInDays($nextDueDate, false) : null;

        // Predict when the km limit will be hit from average daily driving.
        $estimatedDateByKm = null;
        $avg = $this->vehicle->averageKmPerDay();
        if ($kmRemaining !== null && $avg && $avg > 0) {
            $estimatedDateByKm = $kmRemaining > 0
                ? $today->copy()->addDays((int) ceil($kmRemaining / $avg))
                : $today->copy();
        }

        // Whichever comes first.
        $candidates = array_filter([
            'time' => $nextDueDate,
            'estimate' => $estimatedDateByKm,
        ]);
        $effective = null;
        $trigger = '';
        foreach ($candidates as $key => $date) {
            if (! $effective || $date->lt($effective)) {
                $effective = $date;
                $trigger = $key;
            }
        }

        $overdueByKm = $kmRemaining !== null && $kmRemaining <= 0;
        $overdueByTime = $daysRemaining !== null && $daysRemaining < 0;

        if ($overdueByKm || $overdueByTime) {
            $state = 'overdue';
            $trigger = $overdueByKm ? 'km' : 'time';
        } elseif (
            ($kmRemaining !== null && $kmRemaining <= $this->due_soon_km)
            || ($daysRemaining !== null && $daysRemaining <= $this->due_soon_days)
            || ($estimatedDateByKm && $today->diffInDays($estimatedDateByKm, false) <= $this->due_soon_days)
        ) {
            $state = 'due_soon';
            if ($kmRemaining !== null && $kmRemaining <= $this->due_soon_km) {
                $trigger = 'km';
            }
        } else {
            $state = 'ok';
        }

        // How much of the interval has been used up (max of km and time).
        $pcts = [];
        if ($nextDueKm !== null) {
            $pcts[] = ($currentKm - $this->last_done_km) / max(1, $this->interval_km) * 100;
        }
        if ($nextDueDate !== null) {
            $totalDays = max(1, $this->last_done_on->copy()->startOfDay()->diffInDays($nextDueDate));
            $pcts[] = $this->last_done_on->copy()->startOfDay()->diffInDays($today, false) / $totalDays * 100;
        }
        $percentUsed = $pcts ? max(0, round(max($pcts), 1)) : null;

        return $this->statusCache = new ScheduleStatus(
            $state, $nextDueKm, $nextDueDate, $kmRemaining, $daysRemaining,
            $estimatedDateByKm, $effective, $trigger, $percentUsed,
        );
    }

    public function intervalLabel(): string
    {
        $parts = [];
        if ($this->interval_km) {
            $parts[] = 'every '.number_format($this->interval_km).' km';
        }
        if ($this->interval_months) {
            $parts[] = ($this->interval_km ? '' : 'every ').$this->interval_months.' '.($this->interval_months == 1 ? 'month' : 'months');
        }

        return $parts ? implode(' or ', $parts) : 'No interval';
    }

    /**
     * Mark as done from a service record, only if that record is at least as
     * recent as what we already know.
     */
    public function applyService(ServiceRecord $record): void
    {
        $isNewer = ! $this->last_done_on || $record->performed_on->gte($this->last_done_on);

        if ($isNewer) {
            $this->last_done_on = $record->performed_on;
            if ($record->odometer) {
                $this->last_done_km = $record->odometer;
            }
            $this->save();
            $this->statusCache = null;
        }
    }

    /** Re-derive last-done from the most recent remaining service record. */
    public function recalculateFromHistory(): void
    {
        $latest = ServiceRecord::where('vehicle_id', $this->vehicle_id)
            ->whereHas('serviceTypes', fn ($q) => $q->where('service_types.id', $this->service_type_id))
            ->orderByDesc('performed_on')->orderByDesc('id')->first();

        if ($latest) {
            $this->last_done_on = $latest->performed_on;
            $this->last_done_km = $latest->odometer ?? $this->last_done_km;
            $this->save();
            $this->statusCache = null;
        }
    }
}
