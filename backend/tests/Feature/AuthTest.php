<?php

namespace Tests\Feature;

use App\Core\Models\User;
use App\Core\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const CLAVE = 'ClaveSegura#2026';

    private function crearUsuario(array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'test@erp.local',
            'employee_code' => 'WR-10492',
            'password' => Hash::make(self::CLAVE),
        ], $extra));
    }

    private function intentarLogin(array $extra = [])
    {
        $csrf = $this->getJson('/api/login/csrf')->json('csrf_token');

        return $this->postJson('/api/login', array_merge([
            'identifier' => 'test@erp.local',
            'password' => self::CLAVE,
            'csrf_token' => $csrf,
        ], $extra));
    }

    public function test_login_exitoso_con_correo_retorna_token(): void
    {
        $this->crearUsuario();

        $this->intentarLogin()->assertOk()->assertJsonStructure(['token', 'user', 'permissions']);
    }

    public function test_login_exitoso_con_id_de_empleado(): void
    {
        $this->crearUsuario();

        $this->intentarLogin(['identifier' => 'wr-10492'])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_login_fallido_con_credenciales_invalidas(): void
    {
        $this->crearUsuario();

        $this->intentarLogin(['password' => 'OtraClave#Valida9'])->assertStatus(422);
    }

    public function test_rechaza_clave_que_no_cumple_la_politica(): void
    {
        $this->crearUsuario();

        $this->intentarLogin(['password' => 'corta'])->assertStatus(422);
    }

    public function test_rechaza_identificador_con_formato_invalido(): void
    {
        $this->intentarLogin(['identifier' => 'no-es-correo'])->assertStatus(422);
    }

    public function test_token_de_formulario_es_de_un_solo_uso(): void
    {
        $this->crearUsuario();
        $csrf = $this->getJson('/api/login/csrf')->json('csrf_token');
        $payload = ['identifier' => 'test@erp.local', 'password' => self::CLAVE, 'csrf_token' => $csrf];

        $this->postJson('/api/login', $payload)->assertOk();
        $this->postJson('/api/login', $payload)->assertStatus(419);
    }

    public function test_honeypot_lleno_se_rechaza(): void
    {
        $this->crearUsuario();

        $this->intentarLogin(['website_url' => 'http://spam.example'])->assertStatus(422);
    }

    public function test_bloqueo_tras_cinco_intentos_fallidos(): void
    {
        $this->crearUsuario();
        RateLimiter::clear('login:'.sha1('test@erp.local|127.0.0.1'));

        for ($i = 0; $i < 5; $i++) {
            $this->intentarLogin(['password' => 'OtraClave#Valida9'])->assertStatus(422);
        }

        $this->intentarLogin()->assertStatus(429)->assertJsonStructure(['retry_after']);
    }

    public function test_con_2fa_pide_codigo_y_lo_valida(): void
    {
        $totp = new TotpService;
        $secreto = $totp->generarSecreto();
        $this->crearUsuario(['two_factor_secret' => $secreto, 'two_factor_confirmed_at' => now()]);

        $paso1 = $this->intentarLogin(['remember_device' => true])->assertOk()->assertJson(['mfa_required' => true]);
        $mfaToken = $paso1->json('mfa_token');

        $this->postJson('/api/login/mfa', ['mfa_token' => $mfaToken, 'code' => '000000'])->assertStatus(422);

        $codigo = $totp->codigo($secreto, intdiv(time(), 30));
        $this->postJson('/api/login/mfa', ['mfa_token' => $mfaToken, 'code' => $codigo])
            ->assertOk()
            ->assertJsonStructure(['token', 'user', 'permissions', 'device_trust']);

        // el mismo codigo no se puede reutilizar
        $otro = $this->intentarLogin()->json('mfa_token');
        $this->postJson('/api/login/mfa', ['mfa_token' => $otro, 'code' => $codigo])->assertStatus(422);
    }

    public function test_dispositivo_de_confianza_omite_el_2fa(): void
    {
        $totp = new TotpService;
        $secreto = $totp->generarSecreto();
        $this->crearUsuario(['two_factor_secret' => $secreto, 'two_factor_confirmed_at' => now()]);

        $mfaToken = $this->intentarLogin(['remember_device' => true])->json('mfa_token');
        $confianza = $this->postJson('/api/login/mfa', [
            'mfa_token' => $mfaToken,
            'code' => $totp->codigo($secreto, intdiv(time(), 30)),
        ])->json('device_trust');

        $this->intentarLogin(['device_trust' => $confianza])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_ruta_protegida_rechaza_sin_permiso(): void
    {
        $user = User::factory()->create(); // sin roles asignados

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/inventario/productos');

        $response->assertStatus(403);
    }
}
