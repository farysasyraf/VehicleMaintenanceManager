<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * The computed state of one maintenance schedule item.
 *
 * Rules ("whichever comes first"):
 *  - overdue  : km remaining <= 0 OR the due date has passed
 *  - due_soon : km remaining <= due_soon_km OR due date within due_soon_days
 *               OR (based on average driving) the km limit is predicted to be
 *               reached within due_soon_days
 *  - ok       : otherwise
 *  - unknown  : no baseline (never done / no last-done info) or no interval set
 */
class ScheduleStatus
{
    public function __construct(
        public readonly string $state,
        public readonly ?int $nextDueKm,
        public readonly ?Carbon $nextDueDate,
        public readonly ?int $kmRemaining,
        public readonly ?int $daysRemaining,
        public readonly ?Carbon $estimatedDateByKm,
        public readonly ?Carbon $effectiveDueDate,
        public readonly string $trigger, // 'km', 'time', 'estimate' or ''
        public readonly ?float $percentUsed,
    ) {}

    public function label(): string
    {
        return self::labelFor($this->state);
    }

    public static function labelFor(string $state): string
    {
        return match ($state) {
            'overdue' => 'Overdue',
            'due_soon' => 'Coming up',
            'ok' => 'All good',
            default => 'Not set up',
        };
    }

    /** Sort key: overdue first, then the most urgent. */
    public function sortKey(): string
    {
        $rank = ['overdue' => 0, 'due_soon' => 1, 'ok' => 2, 'unknown' => 3][$this->state] ?? 3;
        $days = $this->effectiveDueDate
            ? (int) now()->startOfDay()->diffInDays($this->effectiveDueDate, false)
            : ($this->kmRemaining !== null ? (int) ($this->kmRemaining / 50) : 99999);

        return $rank.str_pad((string) ($days + 100000), 7, '0', STR_PAD_LEFT);
    }

    /**
     * Plain-language summary, e.g. "Due in 1,250 km or about 3 weeks"
     * or "Overdue by 300 km".
     */
    public function summary(): string
    {
        if ($this->state === 'unknown') {
            return 'Add when it was last done';
        }

        if ($this->state === 'overdue') {
            $over = [];
            if ($this->kmRemaining !== null && $this->kmRemaining <= 0) {
                $over[] = number_format(abs($this->kmRemaining)).' km';
            }
            if ($this->daysRemaining !== null && $this->daysRemaining < 0) {
                $over[] = self::humanDays(abs($this->daysRemaining));
            }

            return $over ? 'Overdue by '.implode(' and ', $over) : 'Due now';
        }

        $parts = [];
        if ($this->kmRemaining !== null) {
            $parts[] = number_format($this->kmRemaining).' km';
        }
        if ($this->effectiveDueDate) {
            $days = (int) now()->startOfDay()->diffInDays($this->effectiveDueDate, false);
            $parts[] = $days <= 0 ? 'today' : 'about '.self::humanDays($days);
        }

        return 'Due in '.implode(' or ', $parts);
    }

    public static function humanDays(int $days): string
    {
        if ($days >= 60) {
            return round($days / 30.4).' months';
        }
        if ($days >= 14) {
            return round($days / 7).' weeks';
        }

        return $days.' '.($days === 1 ? 'day' : 'days');
    }
}
