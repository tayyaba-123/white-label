<?php

namespace App\Models;

use App\Enums\CentralRole;
use Database\Factories\CentralAdminFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A member of the central platform team (lives in the central database).
 */
class CentralAdmin extends Authenticatable
{
    /** @use HasFactory<CentralAdminFactory> */
    use CentralConnection, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => CentralRole::class,
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === CentralRole::SuperAdmin;
    }

    public function isSupport(): bool
    {
        return $this->role === CentralRole::Support;
    }
}
