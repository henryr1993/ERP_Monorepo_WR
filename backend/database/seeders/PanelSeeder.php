<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Carga el tablero de control con los datos de referencia (database/seeders/data/panel.json).
 * Es idempotente: borra y vuelve a cargar solo las tablas del panel.
 */
class PanelSeeder extends Seeder
{
    private const PERIODOS = ['Este mes' => 'mes', 'Último trimestre' => 'trimestre', 'Este año' => 'anio'];

    private const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun'];

    private const ETIQUETAS = [
        'impacto' => ['Desarrollo Comunitario', 'Respuesta Int. Desastres', 'Respuesta Desastres NA', 'Iniciativas de Justicia'],
        'paises' => ['Guatemala', 'Honduras', 'Uganda', 'Malaui', 'Kenia'],
        'donantes' => ['0-30 Dólares', '31-60 Dólares', '61-90 Dólares', '90+ Dólares'],
        'gastos' => ['Programas de Campo', 'Gastos de Personal', 'Operaciones y Logística', 'Recaudación de Fondos', 'Costos Financieros'],
    ];

    public function run(): void
    {
        $datos = json_decode(file_get_contents(__DIR__.'/data/panel.json'), true, 512, JSON_THROW_ON_ERROR);

        foreach (['panel_notificaciones', 'proyectos', 'programa_kpis', 'programas', 'panel_series', 'panel_kpis', 'panel_periodos'] as $t) {
            DB::table($t)->delete();
        }

        // ---- Periodos, KPIs y series
        $orden = 0;
        foreach ($datos['PERIOD_DATA'] as $etiqueta => $p) {
            $periodoId = DB::table('panel_periodos')->insertGetId([
                'clave' => self::PERIODOS[$etiqueta],
                'etiqueta' => $etiqueta,
                'impacto_centro' => $p['impactCenter'],
                'gastos_centro' => $p['expensesCenter'],
                'orden' => ++$orden,
            ]);

            foreach ($p['kpis'] as $i => $k) {
                DB::table('panel_kpis')->insert([
                    'periodo_id' => $periodoId, 'orden' => $i + 1, 'titulo' => $k['title'], 'valor' => $k['value'],
                    'tendencia' => $k['trend'], 'sube' => $k['up'], 'subtitulo' => $k['sub'], 'icono' => $k['icon'],
                ]);
            }

            $series = [
                'tendencia' => [$p['trendChart'], self::MESES],
                'impacto' => [$p['impactData'], self::ETIQUETAS['impacto']],
                'paises' => [$p['countriesData'], self::ETIQUETAS['paises']],
                'donantes' => [$p['donorsData'], self::ETIQUETAS['donantes']],
                'combo_barras' => [$p['comboBars'], self::MESES],
                'combo_linea' => [$p['comboLine'], self::MESES],
                'gastos' => [$p['expensesData'], self::ETIQUETAS['gastos']],
            ];
            foreach ($series as $nombre => [$valores, $etiquetas]) {
                foreach ($valores as $i => $v) {
                    DB::table('panel_series')->insert([
                        'periodo_id' => $periodoId, 'serie' => $nombre, 'orden' => $i + 1,
                        'etiqueta' => $etiquetas[$i] ?? null, 'valor' => $v,
                    ]);
                }
            }
        }

        // ---- Programas, KPIs y proyectos
        foreach ($datos['NAV_ITEMS'] as $i => $nav) {
            if ($nav['id'] === 'inicio') {
                continue;
            }
            $sub = $datos['SUBPAGES_DATA'][$nav['id']];
            $programaId = DB::table('programas')->insertGetId([
                'slug' => $nav['id'], 'nombre' => $nav['label'], 'titulo' => $sub['title'], 'icono' => $nav['icon'],
                'subtitulo' => $sub['subtitle'], 'insignia' => $sub['badge'], 'orden' => $i,
                // La seccion de Administracion exige permiso de administrador
                'permiso' => $nav['id'] === 'administracion' ? 'admin.roles' : null,
            ]);

            foreach ($sub['kpis'] as $j => $k) {
                DB::table('programa_kpis')->insert([
                    'programa_id' => $programaId, 'orden' => $j + 1,
                    'etiqueta' => $k['label'], 'valor' => $k['value'], 'cambio' => $k['change'],
                ]);
            }
            foreach ($sub['items'] as $it) {
                $numerico = preg_match('/^[\d,]+$/', $it['beneficiaries']);
                DB::table('proyectos')->insert([
                    'programa_id' => $programaId, 'nombre' => $it['name'], 'pais' => $it['country'],
                    'beneficiarios' => $numerico ? (int) str_replace(',', '', $it['beneficiaries']) : null,
                    'beneficiarios_etiqueta' => $numerico ? null : $it['beneficiaries'],
                    'estado' => $it['status'], 'progreso' => $it['progress'],
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // ---- Notificaciones del encabezado
        $notificaciones = [
            ['Alerta de Respuesta Urgente', 'Actualización de suministros en Centroamérica (Hace 15 min).', 'desastres'],
            ['Meta mensual alcanzada al 92%', 'Se registraron $8.64M en donaciones activas.', 'donaciones'],
            ['Nuevos voluntarios en campo', '42 nuevos voluntarios asignados en Uganda y Kenia.', 'voluntariado'],
        ];
        foreach ($notificaciones as $i => [$titulo, $detalle, $destino]) {
            DB::table('panel_notificaciones')->insert(compact('titulo', 'detalle', 'destino') + ['orden' => $i + 1]);
        }
    }
}
