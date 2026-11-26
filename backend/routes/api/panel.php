<?php

use App\Core\Http\Controllers\PanelController;
use Illuminate\Support\Facades\Route;

// Panel de control (tablero World Renew). Dentro del grupo auth:sanctum de routes/api.php.
Route::prefix('panel')->middleware('throttle:120,1')->group(function () {
    Route::middleware('permission:panel.ver')->group(function () {
        Route::get('/menu', [PanelController::class, 'menu']);
        Route::get('/resumen', [PanelController::class, 'resumen']);
        Route::get('/notificaciones', [PanelController::class, 'notificaciones']);
        Route::get('/programas/{slug}', [PanelController::class, 'programa'])->where('slug', '[a-z0-9_-]+');
    });

    Route::get('/programas/{slug}/exportar', [PanelController::class, 'exportar'])
        ->where('slug', '[a-z0-9_-]+')->middleware('permission:panel.exportar');
    Route::post('/programas/{slug}/proyectos', [PanelController::class, 'crearProyecto'])
        ->where('slug', '[a-z0-9_-]+')->middleware('permission:proyectos.crear');
});
