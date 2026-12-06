<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class FuelLog extends Model
{
    protected $guarded = ['id', 'vehicle_id'];

    protected function casts(): array
    {
        return [
            'filled_on' => 'date',
            'litres' => 'decimal:2',
            'price_per_litre' => 'decimal:3',
            'total_cost' => 'decimal:2',
            'full_tank' => 'boolean',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Full-tank to full-tank economy. Returns logs (ordered by odometer) with
     * ->km_per_l and ->distance set where it can be computed, plus totals.
     *
     * @return array{logs: Collection, km_per_l: ?float, l_per_100km: ?float, cost_per_km: ?float, distance: int}
     */
    public static function economy(Collection $logs): array
    {
        $logs = $logs->sortBy([['odometer', 'asc'], ['filled_on', 'asc']])->values();

        $prevFull = null;
        $litresSince = 0.0;
        $costSince = 0.0;
        $totalDistance = 0;
        $totalLitres = 0.0;
        $totalCost = 0.0;

        foreach ($logs as $log) {
            $log->km_per_l = null;
            $log->distance = null;

            if ($prevFull !== null) {
                $litresSince += (float) $log->litres;
                $costSince += (float) $log->total_cost;
            }

            if ($log->full_tank) {
                if ($prevFull !== null && $litresSince > 0) {
                    $distance = $log->odometer - $prevFull->odometer;
                    if ($distance > 0) {
                        $log->distance = $distance;
                        $log->km_per_l = round($distance / $litresSince, 2);
                        $totalDistance += $distance;
                        $totalLitres += $litresSince;
                        $totalCost += $costSince;
                    }
                }
                $prevFull = $log;
                $litresSince = 0.0;
                $costSince = 0.0;
            }
        }

        return [
            'logs' => $logs,
            'km_per_l' => $totalLitres > 0 ? round($totalDistance / $totalLitres, 2) : null,
            'l_per_100km' => $totalDistance > 0 ? round($totalLitres / $totalDistance * 100, 2) : null,
            'cost_per_km' => $totalDistance > 0 ? round($totalCost / $totalDistance, 3) : null,
            'distance' => $totalDistance,
        ];
    }
}
