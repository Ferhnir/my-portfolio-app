<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Customer extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'uuid',
        'name',
        'email',
        'email_hash',
        'phone',
        'hourly_rate',
        'currency',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'encrypted',
            'email' => 'encrypted',
            'phone' => 'encrypted',
            'hourly_rate' => 'decimal:2',
            'access_token' => 'encrypted',
        ];
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class)
            ->orderByDesc('is_primary')
            ->orderBy('id');
    }

    public function completedTasks(): HasMany
    {
        return $this->hasMany(CompletedTask::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function magicLinks(): HasMany
    {
        return $this->hasMany(CustomerMagicLink::class);
    }
}
