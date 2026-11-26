<?php

namespace App\Core\Http\Controllers;

use App\Core\Services\Auditoria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * API del panel de control (tablero World Renew). Todas las rutas exigen token Sanctum y permiso
 * (ver routes/api/panel.php). Solo consultas parametrizadas (query builder): sin SQL concatenado.
 */
class PanelController extends Controller
{
    /** Menu lateral: solo los programas que el usuario puede ver. */
    public function menu(Request $request): JsonResponse
    {
        $items = DB::table('programas')->orderBy('orden')->get()
            ->filter(fn ($p) => $this->puedeVer($request, $p))
            ->map(fn ($p) => ['id' => $p->slug, 'label' => $p->nombre, 'icon' => $p->icono])
            ->values();

        return response()->json(['items' => $items]);
    }

    /** Vista "Inicio": KPIs y 6 graficos del periodo pedido. */
    public function resumen(Request $request): JsonResponse
    {
        $periodos = DB::table('panel_periodos')->orderBy('orden')->get();
        $clave = $request->validate(['periodo' => ['nullable', 'string', 'max:20']])['periodo'] ?? null;
        $periodo = $periodos->firstWhere('clave', $clave) ?? $periodos->first();
        if (! $periodo) {
            return response()->json(['message' => 'No hay datos del panel cargados.'], 404);
        }

        $kpis = DB::table('panel_kpis')->where('periodo_id', $periodo->id)->orderBy('orden')->get()
            ->map(fn ($k) => [
                'title' => $k->titulo, 'value' => $k->valor, 'trend' => $k->tendencia,
                'up' => (bool) $k->sube, 'sub' => $k->subtitulo, 'icon' => $k->icono,
            ]);

        $series = DB::table('panel_series')->where('periodo_id', $periodo->id)->orderBy('serie')->orderBy('orden')->get()->groupBy('serie');
        $datos = fn (string $s) => ($series[$s] ?? collect())->map(fn ($r) => (float) $r->valor)->values();
        $etiquetas = fn (string $s) => ($series[$s] ?? collect())->pluck('etiqueta')->values();

        return response()->json([
            'periodos' => $periodos->map(fn ($p) => ['clave' => $p->clave, 'etiqueta' => $p->etiqueta])->values(),
            'periodo' => ['clave' => $periodo->clave, 'etiqueta' => $periodo->etiqueta],
            'kpis' => $kpis,
            'tendencia' => ['labels' => $etiquetas('tendencia'), 'data' => $datos('tendencia')],
            'impacto' => ['centro' => $periodo->impacto_centro, 'labels' => $etiquetas('impacto'), 'data' => $datos('impacto')],
            'paises' => ['labels' => $etiquetas('paises'), 'data' => $datos('paises')],
            'donantes' => ['labels' => $etiquetas('donantes'), 'data' => $datos('donantes')],
            'combo' => ['labels' => $etiquetas('combo_barras'), 'barras' => $datos('combo_barras'), 'linea' => $datos('combo_linea')],
            'gastos' => ['centro' => $periodo->gastos_centro, 'labels' => $etiquetas('gastos'), 'data' => $datos('gastos')],
        ]);
    }

    /** Subpagina de un programa: encabezado, 4 KPIs y tabla de proyectos. */
    public function programa(Request $request, string $slug): JsonResponse
    {
        $programa = $this->cargarPrograma($request, $slug);

        $kpis = DB::table('programa_kpis')->where('programa_id', $programa->id)->orderBy('orden')->get()
            ->map(fn ($k) => ['label' => $k->etiqueta, 'value' => $k->valor, 'change' => $k->cambio]);

        $items = $this->proyectos($programa->id)->map(fn ($p) => $this->formatearProyecto($p));

        return response()->json([
            'slug' => $programa->slug,
            'title' => $programa->titulo,
            'subtitle' => $programa->subtitulo,
            'badge' => $programa->insignia,
            'icon' => $programa->icono,
            'kpis' => $kpis,
            'items' => $items,
            'can_create' => $request->user()->hasPermission('proyectos.crear'),
            'can_export' => $request->user()->hasPermission('panel.exportar'),
        ]);
    }

    /** Alta de un proyecto desde el boton "Nuevo Proyecto". */
    public function crearProyecto(Request $request, string $slug): JsonResponse
    {
        $programa = $this->cargarPrograma($request, $slug);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:150'],
            'pais' => ['required', 'string', 'min:2', 'max:80'],
            'beneficiarios' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'estado' => ['nullable', 'in:Activo,En Revisión,Urgente'],
            'progreso' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $id = DB::table('proyectos')->insertGetId([
            'programa_id' => $programa->id,
            'nombre' => strip_tags($datos['nombre']),
            'pais' => strip_tags($datos['pais']),
            'beneficiarios' => $datos['beneficiarios'] ?? null,
            'beneficiarios_etiqueta' => isset($datos['beneficiarios']) ? null : 'N/A',
            'estado' => $datos['estado'] ?? 'Activo',
            'progreso' => $datos['progreso'] ?? 0,
            'creado_por' => $request->user()->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Auditoria::registrar('proyecto.creado', null, ['proyecto_id' => $id, 'programa' => $slug], $request);

        return response()->json(['item' => $this->formatearProyecto(DB::table('proyectos')->find($id))], 201);
    }

    /** Descarga CSV del programa. */
    public function exportar(Request $request, string $slug): StreamedResponse
    {
        $programa = $this->cargarPrograma($request, $slug);
        $filas = $this->proyectos($programa->id);
        Auditoria::registrar('panel.exportar', null, ['programa' => $slug, 'filas' => $filas->count()], $request);

        $nombre = 'world-renew-'.Str::slug($programa->slug).'-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($filas) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel lea bien los acentos
            fputcsv($out, ['Proyecto', 'País / Región', 'Beneficiarios', 'Estado', 'Progreso (%)']);
            foreach ($filas as $p) {
                $f = $this->formatearProyecto($p);
                fputcsv($out, array_map([$this, 'neutralizarFormula'], [$f['name'], $f['country'], $f['beneficiaries'], $f['status'], $f['progress']]));
            }
            fclose($out);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function notificaciones(): JsonResponse
    {
        $items = DB::table('panel_notificaciones')->orderBy('orden')->get()
            ->map(fn ($n) => ['title' => $n->titulo, 'detail' => $n->detalle, 'target' => $n->destino]);

        return response()->json(['items' => $items, 'count' => $items->count()]);
    }

    // ---------------------------------------------------------------- helpers

    private function puedeVer(Request $request, object $programa): bool
    {
        return $programa->permiso === null || $request->user()->hasPermission($programa->permiso);
    }

    private function cargarPrograma(Request $request, string $slug): object
    {
        $programa = DB::table('programas')->where('slug', $slug)->first();
        abort_if(! $programa, 404, 'Sección no encontrada.');
        abort_if(! $this->puedeVer($request, $programa), 403, 'No tiene permisos suficientes para esta sección.');

        return $programa;
    }

    private function proyectos(int $programaId)
    {
        return DB::table('proyectos')->where('programa_id', $programaId)->orderBy('id')->get();
    }

    private function formatearProyecto(object $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->nombre,
            'country' => $p->pais,
            'beneficiaries' => $p->beneficiarios !== null ? number_format((int) $p->beneficiarios) : ($p->beneficiarios_etiqueta ?? 'N/A'),
            'status' => $p->estado,
            'progress' => (int) $p->progreso,
        ];
    }

    /** Evita inyeccion de formulas al abrir el CSV en Excel (= + - @ al inicio de la celda). */
    private function neutralizarFormula(mixed $valor): mixed
    {
        return is_string($valor) && preg_match('/^[=+\-@\t\r]/', $valor) ? "'".$valor : $valor;
    }
}
