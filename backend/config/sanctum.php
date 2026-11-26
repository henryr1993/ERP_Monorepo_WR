<?php

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;

return [

    // Solo aplica al modo SPA con cookies. Este proyecto autentica con tokens Bearer
    // (ver bootstrap/app.php), asi que estos dominios no se usan.
    'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', 'localhost,localhost:5173,127.0.0.1,127.0.0.1:8000')),

    'guard' => ['web'],

    // Minutos de vida de cada token. Pasado ese tiempo el usuario debe iniciar sesion de nuevo.
    'expiration' => 480,

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

    'middleware' => [
        'authenticate_session' => AuthenticateSession::class,
        'encrypt_cookies' => EncryptCookies::class,
        'validate_csrf_token' => ValidateCsrfToken::class,
    ],

];
