<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Représentation locale de l'utilisateur authentifié.
 *
 * Le patrimoine-service ne possède pas de table users : le middleware
 * VerifyServiceToken appelle l'auth-service (/api/auth/me) et injecte
 * cet objet via Auth::setUser(). Les policies et le middleware
 * 'permission' fonctionnent comme dans l'auth-service.
 */
class ServiceUser extends Authenticatable
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'region',
        'roles',
        'permissions',
    ];

    protected function casts(): array
    {
        return [
            'roles' => 'array',
            'permissions' => 'array',
        ];
    }

    public function hasRole(string $role): bool
    {
        return collect($this->roles)->contains('name', $role);
    }

    public function hasAnyRole(array $roles): bool
    {
        return collect($this->roles)->whereIn('name', $roles)->isNotEmpty();
    }

    public function hasPermission(string $permission): bool
    {
        return collect($this->permissions)->contains('name', $permission);
    }

    public function fullName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
