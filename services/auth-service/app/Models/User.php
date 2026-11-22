<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'password',
        'region',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Rôles de l'utilisateur (via la table pivot user_role).
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_role')
            ->withPivot('assigned_by', 'assigned_at')
            ->withTimestamps();
    }

    /**
     * Entrées du journal d'audit produites par cet utilisateur.
     */
    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Notifications internes adressées à cet utilisateur
     * (fan-out : une ligne par destinataire, read_at personnel).
     */
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Vérifie si l'utilisateur possède un rôle donné.
     */
    public function hasRole(string $role): bool
    {
        return $this->roles->contains('name', $role);
    }

    /**
     * Vérifie si l'utilisateur possède au moins un des rôles donnés.
     */
    public function hasAnyRole(array $roles): bool
    {
        return $this->roles->whereIn('name', $roles)->isNotEmpty();
    }

    /**
     * Vérifie si l'utilisateur possède une permission (via ses rôles).
     */
    public function hasPermission(string $permission): bool
    {
        return $this->roles
            ->loadMissing('permissions')
            ->flatMap(fn (Role $role) => $role->permissions)
            ->contains('name', $permission);
    }

    /**
     * Attribue un rôle à l'utilisateur (sans doublon).
     */
    public function assignRole(Role $role, ?string $assignedBy = null): void
    {
        $this->roles()->syncWithoutDetaching([
            $role->id => ['assigned_by' => $assignedBy, 'assigned_at' => now()],
        ]);
    }

    /**
     * Retire un rôle à l'utilisateur.
     */
    public function removeRole(Role $role): void
    {
        $this->roles()->detach($role->id);
    }
}
