<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'phone', 'avatar_path', 'phone_notifications', 'notify_time', 'notify_services', 'notify_documents'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Same defaults as the database, so a new (unsaved/unreloaded) user has them too. */
    protected $attributes = [
        'phone_notifications' => false,
        'notify_time' => '09:00',
        'notify_services' => true,
        'notify_documents' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'phone_notifications' => 'boolean',
            'notify_services' => 'boolean',
            'notify_documents' => 'boolean',
        ];
    }

    /** Served through an app route (the phone app can't reach /storage). */
    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar_path
            ? route('profile.photo.show', ['v' => substr(md5($this->avatar_path), 0, 8)], false)
            : null;
    }

    public function getInitialsAttribute(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $first = mb_substr($words[0] ?? '?', 0, 1);
        $last = count($words) > 1 ? mb_substr(end($words), 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function serviceTypes(): HasMany
    {
        return $this->hasMany(ServiceType::class);
    }
}
