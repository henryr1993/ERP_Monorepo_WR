<?php

namespace App\Core\Http\Controllers;

use App\Core\Models\User;
use App\Core\Services\Auditoria;
use App\Core\Services\TotpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Inicio de sesion en 2 pasos:
 *   1) GET  /login/csrf  -> token de formulario de un solo uso (anti-CSRF / anti-automatizacion)
 *   2) POST /login       -> identificador (correo o WR-12345) + contrasena (+ honeypot)
 *        - sin 2FA activo  -> entrega el token Bearer
 *        - con 2FA activo  -> { mfa_required, mfa_token } (valido 5 min)
 *   3) POST /login/mfa   -> codigo TOTP de 6 digitos -> token Bearer
 *
 * Bloqueo: 5 intentos fallidos por (identificador + IP) -> 30 s (HTTP 429 con retry_after).
 */
class AuthController extends Controller
{
    private const MAX_INTENTOS = 5;

    private const BLOQUEO_SEGUNDOS = 30;

    private const CONFIANZA_HORAS = 12;

    private const REGEX_CORREO = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';

    private const REGEX_ID_EMPLEADO = '/^WR-\d{5,8}$/i';

    public function csrf(): JsonResponse
    {
        $token = Str::random(48);
        Cache::put('login_csrf:'.hash('sha256', $token), 1, now()->addMinutes(15));

        return response()->json(['csrf_token' => $token]);
    }

    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'identifier' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:255'],
            'remember_device' => ['sometimes', 'boolean'],
            'csrf_token' => ['required', 'string', 'max:100'],
            'device_trust' => ['nullable', 'string', 'max:300'],
            'website_url' => ['nullable', 'string'], // honeypot: los humanos lo dejan vacio
        ]);

        $identificador = $this->sanitizar($datos['identifier']);
        $clave = 'login:'.sha1(strtolower($identificador).'|'.$request->ip());

        if ($respuesta = $this->bloqueado($clave)) {
            return $respuesta;
        }

        // Token de formulario de un solo uso
        if (! Cache::pull('login_csrf:'.hash('sha256', $datos['csrf_token']))) {
            return response()->json(['message' => 'La sesión del formulario expiró. Recargue e intente de nuevo.'], 419);
        }

        // Honeypot lleno = bot: se responde igual que una credencial invalida
        if (! empty($datos['website_url'])) {
            RateLimiter::hit($clave, self::BLOQUEO_SEGUNDOS);

            return $this->credencialesInvalidas();
        }

        $esCorreo = (bool) preg_match(self::REGEX_CORREO, $identificador);
        $esIdEmpleado = (bool) preg_match(self::REGEX_ID_EMPLEADO, $identificador);
        if (! $esCorreo && ! $esIdEmpleado) {
            return response()->json([
                'message' => 'Formato inválido. Use correo corporativo o WR-XXXXX.',
                'errors' => ['identifier' => ['Formato inválido. Use correo corporativo o WR-XXXXX.']],
            ], 422);
        }

        if (! $this->cumplePoliticaClave($datos['password'])) {
            RateLimiter::hit($clave, self::BLOQUEO_SEGUNDOS);

            return response()->json([
                'message' => 'La contraseña debe cumplir los 5 requisitos de seguridad.',
                'errors' => ['password' => ['La contraseña debe cumplir los 5 requisitos de seguridad.']],
            ], 422);
        }

        $user = $esCorreo
            ? User::where('email', $identificador)->first()
            : User::where('employee_code', strtoupper($identificador))->first();

        // Se compara SIEMPRE contra un hash (real o falso) para no revelar por tiempo si el usuario existe
        $hash = $user?->password ?? Hash::make(Str::random(16));
        $claveOk = Hash::check($datos['password'], $hash);

        if (! $user || ! $user->is_active || ! $claveOk) {
            Auditoria::registrar('login.fallido', $user?->id, ['identificador' => $identificador], $request);
            RateLimiter::hit($clave, self::BLOQUEO_SEGUNDOS);

            return $this->credencialesInvalidas();
        }

        RateLimiter::clear($clave);

        $tieneMfa = $user->two_factor_secret && $user->two_factor_confirmed_at;
        if ($tieneMfa && ! $this->dispositivoDeConfianza($user, $datos['device_trust'] ?? null)) {
            $mfaToken = Str::random(64);
            Cache::put('mfa:'.hash('sha256', $mfaToken), [
                'user_id' => $user->id,
                'remember' => (bool) ($datos['remember_device'] ?? false),
            ], now()->addMinutes(5));

            return response()->json(['mfa_required' => true, 'mfa_token' => $mfaToken]);
        }

        return $this->emitirSesion($user, (bool) ($datos['remember_device'] ?? false) && $tieneMfa);
    }

    public function verificarMfa(Request $request, TotpService $totp): JsonResponse
    {
        $datos = $request->validate([
            'mfa_token' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        $claveCache = 'mfa:'.hash('sha256', $datos['mfa_token']);
        $pendiente = Cache::get($claveCache);
        if (! $pendiente) {
            return response()->json(['message' => 'La verificación expiró. Vuelva a ingresar sus credenciales.', 'expired' => true], 419);
        }

        $clave = 'mfa-intentos:'.$pendiente['user_id'].'|'.$request->ip();
        if ($respuesta = $this->bloqueado($clave)) {
            return $respuesta;
        }

        $user = User::find($pendiente['user_id']);
        $contador = ($user && $user->is_active && $user->two_factor_secret)
            ? $totp->verificar($user->two_factor_secret, $datos['code'])
            : null;

        // Un mismo codigo no se puede reutilizar (anti-replay)
        if ($contador === null || ! Cache::add('totp_usado:'.$user->id.':'.$contador, 1, now()->addMinutes(3))) {
            Auditoria::registrar('mfa.fallido', $user?->id, [], $request);
            RateLimiter::hit($clave, self::BLOQUEO_SEGUNDOS);

            return response()->json([
                'message' => 'Código 2FA inválido.',
                'errors' => ['code' => ['Código 2FA inválido.']],
            ], 422);
        }

        RateLimiter::clear($clave);
        Cache::forget($claveCache);

        return $this->emitirSesion($user, (bool) $pendiente['remember']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            'permissions' => $user->permissionCodes(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auditoria::registrar('logout', null, [], $request);
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesion cerrada.']);
    }

    // ---------------------------------------------------------------- helpers

    private function emitirSesion(User $user, bool $confiarDispositivo): JsonResponse
    {
        $user->forceFill(['last_login_at' => now()])->save();
        Auditoria::registrar('login.exitoso', $user->id, ['confia_dispositivo' => $confiarDispositivo]);

        $cuerpo = [
            'token' => $user->createToken('erp-token')->plainTextToken,
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            'permissions' => $user->permissionCodes(),
        ];
        if ($confiarDispositivo) {
            $cuerpo['device_trust'] = $this->firmarDispositivo($user);
        }

        return response()->json($cuerpo);
    }

    /** Token "confiar en este dispositivo": id.expira.firma (HMAC con APP_KEY), sin guardar nada en BD. */
    private function firmarDispositivo(User $user): string
    {
        $cuerpo = $user->id.'.'.now()->addHours(self::CONFIANZA_HORAS)->timestamp;

        return $cuerpo.'.'.hash_hmac('sha256', $cuerpo, (string) config('app.key'));
    }

    private function dispositivoDeConfianza(User $user, ?string $token): bool
    {
        if (! $token || substr_count($token, '.') !== 2) {
            return false;
        }
        [$id, $expira, $firma] = explode('.', $token);
        $esperada = hash_hmac('sha256', $id.'.'.$expira, (string) config('app.key'));

        return hash_equals($esperada, $firma)
            && (int) $id === $user->id
            && (int) $expira > now()->timestamp;
    }

    private function bloqueado(string $clave): ?JsonResponse
    {
        if (! RateLimiter::tooManyAttempts($clave, self::MAX_INTENTOS)) {
            return null;
        }
        $segundos = RateLimiter::availableIn($clave);

        return response()->json([
            'message' => "Demasiados intentos fallidos. Bloqueado por seguridad durante {$segundos}s.",
            'retry_after' => $segundos,
        ], 429)->header('Retry-After', (string) $segundos);
    }

    private function credencialesInvalidas(): JsonResponse
    {
        return response()->json([
            'message' => 'Credenciales inválidas.',
            'errors' => ['identifier' => ['Credenciales inválidas.']],
        ], 422);
    }

    /** Mismo saneado que el formulario: quita < > " ' ` ; ( ) { } \ */
    private function sanitizar(string $valor): string
    {
        return trim(preg_replace('/[<>"\'`;(){}\\\\]/', '', $valor));
    }

    /** >= 12 caracteres, mayuscula, minuscula, digito y simbolo. */
    private function cumplePoliticaClave(string $clave): bool
    {
        return strlen($clave) >= 12
            && preg_match('/[A-Z]/', $clave)
            && preg_match('/[a-z]/', $clave)
            && preg_match('/\d/', $clave)
            && preg_match('/[^A-Za-z0-9]/', $clave);
    }
}
