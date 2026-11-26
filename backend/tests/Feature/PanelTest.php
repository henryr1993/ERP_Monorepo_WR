<?php

namespace Tests\Feature;

use App\Core\Models\Role;
use App\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(); // roles, permisos, admin y datos del panel
    }

    private function admin(): User
    {
        return User::where('email', 'admin@erp.local')->firstOrFail();
    }

    private function usuarioConRol(string $rol): User
    {
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('nombre', $rol)->value('id'));

        return $u;
    }

    public function test_panel_exige_autenticacion(): void
    {
        $this->getJson('/api/panel/resumen')->assertStatus(401);
    }

    public function test_resumen_devuelve_6_kpis_y_series(): void
    {
        $r = $this->actingAs($this->admin(), 'sanctum')->getJson('/api/panel/resumen?periodo=mes')->assertOk();

        $r->assertJsonCount(6, 'kpis')
            ->assertJsonPath('periodo.etiqueta', 'Este mes')
            ->assertJsonPath('kpis.0.value', '$ 8.64 M')
            ->assertJsonPath('impacto.centro', '$ 8.64 M')
            ->assertJsonCount(6, 'tendencia.data')
            ->assertJsonCount(5, 'paises.data');
    }

    public function test_periodo_desconocido_cae_al_primero(): void
    {
        $this->actingAs($this->admin(), 'sanctum')->getJson('/api/panel/resumen?periodo=zzz')
            ->assertOk()->assertJsonPath('periodo.clave', 'mes');
    }

    public function test_menu_oculta_administracion_a_quien_no_es_admin(): void
    {
        $ids = fn ($u) => collect($this->actingAs($u, 'sanctum')->getJson('/api/panel/menu')->assertOk()->json('items'))->pluck('id');

        $this->assertContains('administracion', $ids($this->admin()));
        $this->assertNotContains('administracion', $ids($this->usuarioConRol('finanzas')));
    }

    public function test_administracion_devuelve_403_sin_permiso_de_admin(): void
    {
        $this->actingAs($this->usuarioConRol('finanzas'), 'sanctum')
            ->getJson('/api/panel/programas/administracion')->assertStatus(403);
    }

    public function test_programa_devuelve_kpis_y_tabla(): void
    {
        $this->actingAs($this->admin(), 'sanctum')->getJson('/api/panel/programas/desastres')
            ->assertOk()
            ->assertJsonCount(4, 'kpis')
            ->assertJsonCount(4, 'items')
            ->assertJsonPath('items.0.beneficiaries', '22,000');
    }

    public function test_programa_inexistente_da_404(): void
    {
        $this->actingAs($this->admin(), 'sanctum')->getJson('/api/panel/programas/nope')->assertStatus(404);
    }

    public function test_usuario_sin_permiso_de_creacion_no_puede_crear_proyectos(): void
    {
        $this->actingAs($this->usuarioConRol('finanzas'), 'sanctum')
            ->postJson('/api/panel/programas/desarrollo/proyectos', ['nombre' => 'Prueba', 'pais' => 'Honduras'])
            ->assertStatus(403);
    }

    public function test_crear_proyecto_valida_y_audita(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/panel/programas/desarrollo/proyectos', ['nombre' => 'x'])->assertStatus(422);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/panel/programas/desarrollo/proyectos', [
                'nombre' => 'Escuelas rurales <b>Fase 2</b>', 'pais' => 'Honduras', 'beneficiarios' => 1500, 'progreso' => 10,
            ])->assertStatus(201)->assertJsonPath('item.name', 'Escuelas rurales Fase 2')->assertJsonPath('item.beneficiaries', '1,500');

        $this->assertDatabaseHas('auditoria', ['evento' => 'proyecto.creado', 'user_id' => $admin->id]);
    }

    public function test_exportar_csv_neutraliza_formulas(): void
    {
        $admin = $this->admin();
        $id = DB::table('programas')->where('slug', 'desarrollo')->value('id');
        DB::table('proyectos')->insert([
            'programa_id' => $id, 'nombre' => '=HYPERLINK("http://x")', 'pais' => 'Honduras', 'estado' => 'Activo',
            'progreso' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $r = $this->actingAs($admin, 'sanctum')->get('/api/panel/programas/desarrollo/exportar')->assertOk();

        $this->assertStringContainsString('text/csv', $r->headers->get('Content-Type'));
        $this->assertStringContainsString("'=HYPERLINK", $r->streamedContent());
        $this->assertDatabaseHas('auditoria', ['evento' => 'panel.exportar']);
    }
}
