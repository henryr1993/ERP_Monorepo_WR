<?php

namespace App\Core\Services;

use App\Core\Models\User;
use Illuminate\Support\Facades\Cache;

class PermissionService
{
    private const TTL_MINUTES = 30;

    public function permisosDe(int $userId): array
    {
        return Cache::remember(
            $this->cacheKey($userId),
            now()->addMinutes(self::TTL_MINUTES),
            function () use ($userId) {
                $user = User::find($userId);

                if (! $user) {
                    return [];
                }

                return $user->roles()
                    ->with('permissions')
                    ->get()
                    ->pluck('permissions')
                    ->flatten()
                    ->pluck('codigo')
                    ->unique()
                    ->values()
                    ->all();
            }
        );
    }

    /**
     * Invalidar cuando se reasignan roles/permisos del usuario
     * o de cualquier rol que el usuario tenga.
     */
    public function invalidar(int $userId): void
    {
        Cache::forget($this->cacheKey($userId));
    }

    private function cacheKey(int $userId): string
    {
        return "user_permissions_{$userId}";
    }
}
