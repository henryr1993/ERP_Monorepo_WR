<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- Tablero "Inicio": indicadores agregados por periodo (tablas de reporte, tambien consumibles por Power BI)
        Schema::create('panel_periodos', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 20)->unique();
            $table->string('etiqueta', 60);
            $table->string('impacto_centro', 30);
            $table->string('gastos_centro', 30);
            $table->integer('orden')->default(0);
        });

        Schema::create('panel_kpis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_id')->constrained('panel_periodos')->cascadeOnDelete();
            $table->integer('orden');
            $table->string('titulo', 80);
            $table->string('valor', 30);
            $table->string('tendencia', 20);
            $table->boolean('sube')->default(true);
            $table->string('subtitulo', 60);
            $table->string('icono', 40);
        });

        Schema::create('panel_series', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_id')->constrained('panel_periodos')->cascadeOnDelete();
            $table->string('serie', 30);
            $table->integer('orden');
            $table->string('etiqueta', 80)->nullable();
            $table->decimal('valor', 12, 2);
            $table->index(['periodo_id', 'serie']);
        });

        // ---- Programas (areas de la organizacion) y sus proyectos
        Schema::create('programas', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('nombre', 100);   // etiqueta del menu lateral
            $table->string('titulo', 120);   // titulo de la pagina
            $table->string('icono', 40);
            $table->text('subtitulo')->nullable();
            $table->string('insignia', 100)->nullable();
            $table->integer('orden')->default(0);
            // Permiso adicional requerido para ver el programa (NULL = basta panel.ver)
            $table->string('permiso', 60)->nullable();
        });

        Schema::create('programa_kpis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programa_id')->constrained('programas')->cascadeOnDelete();
            $table->integer('orden');
            $table->string('etiqueta', 80);
            $table->string('valor', 30);
            $table->string('cambio', 80);
        });

        Schema::create('proyectos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programa_id')->constrained('programas')->cascadeOnDelete();
            $table->string('nombre', 150);
            $table->string('pais', 80);
            $table->unsignedBigInteger('beneficiarios')->nullable();
            $table->string('beneficiarios_etiqueta', 30)->nullable(); // para valores no numericos: N/A, Interno, 4.32 M
            $table->string('estado', 20)->default('Activo');
            $table->integer('progreso')->default(0);
            $table->unsignedBigInteger('creado_por')->nullable();
            $table->timestamps();
        });

        Schema::create('panel_notificaciones', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 120);
            $table->string('detalle', 255);
            $table->string('destino', 40); // slug del programa al que lleva
            $table->integer('orden')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });

        // ---- Bitacora de auditoria (inicios de sesion, 2FA, exportaciones, altas)
        Schema::create('auditoria', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('evento', 60);
            $table->text('detalle')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['evento', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['auditoria', 'panel_notificaciones', 'proyectos', 'programa_kpis', 'programas', 'panel_series', 'panel_kpis', 'panel_periodos'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
