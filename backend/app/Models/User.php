<?php

namespace App\Models;

use App\Models\Admin\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/** Compte de connexion (table « utilisateurs »). */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'utilisateurs';

    protected $fillable = ['name', 'identifiant', 'email', 'password', 'role', 'actif'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['actif' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'actif' => 'boolean',
        ];
    }

    public function roleDetail(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role', 'code');
    }

    /** L'administrateur a tous les droits. */
    public function aUnRole(string ...$roles): bool
    {
        return $this->role === 'ADM' || in_array($this->role, $roles, true);
    }
}
