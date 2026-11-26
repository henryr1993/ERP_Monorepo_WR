<?php

use App\Domain\Inventario\Http\Controllers\ProductoController;
use Illuminate\Support\Facades\Route;

Route::prefix('inventario')->group(function () {
    Route::get('/productos', [ProductoController::class, 'index'])
        ->middleware('permission:inventario.ver');

    Route::post('/productos', [ProductoController::class, 'store'])
        ->middleware('permission:inventario.editar');

    Route::put('/productos/{producto}', [ProductoController::class, 'update'])
        ->middleware('permission:inventario.editar');
});
