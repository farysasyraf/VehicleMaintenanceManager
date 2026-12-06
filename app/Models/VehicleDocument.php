<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class VehicleDocument extends Model
{
    protected $guarded = ['id', 'vehicle_id'];

    public const TYPES = [
        'road_tax' => 'Road tax',
        'insurance' => 'Insurance',
        'licence' => 'Driving licence',
        'inspection' => 'Inspection',
        'warranty' => 'Warranty',
        'other' => 'Other',
    ];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'expires_on' => 'date',
            'cost' => 'decimal:2',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function getDisplayTitleAttribute(): string
    {
        return $this->title ?: $this->type_label;
    }

    public function daysLeft(): ?int
    {
        return $this->expires_on ? (int) now()->startOfDay()->diffInDays($this->expires_on, false) : null;
    }

    public function status(): string
    {
        $days = $this->daysLeft();
        if ($days === null) {
            return 'unknown';
        }
        if ($days < 0) {
            return 'overdue';
        }

        return $days <= $this->remind_days_before ? 'due_soon' : 'ok';
    }

    public function statusLabel(): string
    {
        return match ($this->status()) {
            'overdue' => 'Expired',
            'due_soon' => 'Renew soon',
            'ok' => 'Valid',
            default => 'No expiry',
        };
    }
}
