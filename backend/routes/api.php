<?php

use App\Core\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// --- Autenticacion (publicas) ---
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/login/csrf', [AuthController::class, 'csrf']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/login/mfa', [AuthController::class, 'verificarMfa']);
});

// --- Rutas autenticadas ---
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    require __DIR__.'/api/inventario.php';
    require __DIR__.'/api/facturacion.php';
    require __DIR__.'/api/finanzas.php';
    require __DIR__.'/api/rrhh.php';
    require __DIR__.'/api/panel.php';
});
