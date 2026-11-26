<?php

use Illuminate\Support\Facades\Route;

Route::prefix('rrhh')->group(function () {
    Route::get('/ping', fn () => response()->json(['modulo' => 'rrhh', 'status' => 'ok']))
        ->middleware('permission:rrhh.ver');
});
