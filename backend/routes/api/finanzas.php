<?php

use Illuminate\Support\Facades\Route;

Route::prefix('finanzas')->group(function () {
    // Endpoints de Finanzas se agregan en el Sprint donde se construya el modulo.
    // Placeholder de ejemplo protegido por permiso:
    Route::get('/ping', fn () => response()->json(['modulo' => 'finanzas', 'status' => 'ok']))
        ->middleware('permission:finanzas.ver');
});
