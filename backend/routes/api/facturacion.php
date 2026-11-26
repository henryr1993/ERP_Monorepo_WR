<?php

use App\Domain\Facturacion\Http\Controllers\FacturaController;
use Illuminate\Support\Facades\Route;

Route::prefix('facturacion')->group(function () {
    Route::get('/facturas', [FacturaController::class, 'index'])
        ->middleware('permission:facturacion.ver');

    Route::post('/facturas', [FacturaController::class, 'store'])
        ->middleware('permission:facturacion.crear');
});
