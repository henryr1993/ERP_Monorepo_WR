<?php

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'employee_code',
        'password',
        'is_active',
    ];

    /** El modelo vive en App\Core\Models, asi que Laravel no adivina la factory por convencion. */
    protected static function newFactory(): \Database\Factories\UserFactory
    {
        return \Database\Factories\UserFactory::new();
    }

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    /**
     * Todos los codigos de permiso del usuario, vía sus roles.
     * Se recomienda cachear el resultado (ver Core\Services\PermissionService).
     */
    public function permissionCodes(): array
    {
        return $this->roles()
            ->with('permissions')
            ->get()
            ->pluck('permissions')
            ->flatten()
            ->pluck('codigo')
            ->unique()
            ->values()
            ->all();
    }

    public function hasPermission(string $codigo): bool
    {
        return app(\App\Core\Services\PermissionService::class)
            ->permisosDe($this->id) !== [] &&
            in_array($codigo, app(\App\Core\Services\PermissionService::class)->permisosDe($this->id), true);
    }

    public function hasAnyPermission(array $codigos): bool
    {
        $permisos = app(\App\Core\Services\PermissionService::class)->permisosDe($this->id);

        return count(array_intersect($codigos, $permisos)) > 0;
    }
}
