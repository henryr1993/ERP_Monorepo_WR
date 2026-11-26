<?php

namespace App\Core\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Bitacora de seguridad. Nunca debe romper la peticion si falla el registro. */
class Auditoria
{
    public static function registrar(string $evento, ?int $userId = null, array $detalle = [], ?Request $request = null): void
    {
        try {
            $request ??= request();
            DB::table('auditoria')->insert([
                'user_id' => $userId ?? $request?->user()?->id,
                'evento' => $evento,
                'detalle' => $detalle ? json_encode($detalle, JSON_UNESCAPED_UNICODE) : null,
                'ip' => $request?->ip(),
                'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
