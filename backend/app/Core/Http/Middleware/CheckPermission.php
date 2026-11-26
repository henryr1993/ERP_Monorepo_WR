<?php

namespace App\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Uso en rutas: ->middleware('permission:inventario.editar')
     * Soporta multiples permisos separados por coma (logica OR):
     * ->middleware('permission:facturacion.anular,facturacion.admin')
     */
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $requiredPermissions = explode(',', $permissions);

        if (! $user->hasAnyPermission($requiredPermissions)) {
            return response()->json([
                'message' => 'No tiene permisos suficientes para esta accion.',
            ], 403);
        }

        return $next($request);
    }
}
