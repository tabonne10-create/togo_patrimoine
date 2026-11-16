<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory, HasUuids;

    public const ADMIN = 'admin';
    public const COMPTABLE = 'comptable_matieres';
    public const GESTIONNAIRE = 'gestionnaire_patrimonial';
    public const AGENT = 'agent_inventaire';
    public const REGIONAL = 'responsable_regional';
    public const AUDITEUR = 'auditeur';
    public const DECIDEUR = 'decideur';

    protected $fillable = [
        'name',
        'label',
        'description',
    ];

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permission')
            ->withTimestamps();
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_role')
            ->withPivot('assigned_by', 'assigned_at')
            ->withTimestamps();
    }
}
