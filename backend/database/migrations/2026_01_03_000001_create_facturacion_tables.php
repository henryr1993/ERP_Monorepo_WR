<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facturas', function (Blueprint $table) {
            $table->id();
            $table->string('numero_factura', 30)->unique();
            $table->unsignedBigInteger('cliente_id');
            $table->foreignId('bodega_id')->constrained('bodegas');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('impuesto', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->enum('estado', ['borrador', 'emitida', 'anulada'])->default('borrador');
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('detalle_factura', function (Blueprint $table) {
            $table->id();
            $table->foreignId('factura_id')->constrained('facturas')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos');
            $table->integer('cantidad');
            $table->decimal('precio_unitario', 12, 2);
            // Costo congelado al momento de la venta: necesario para que el KPI
            // de margen bruto sea correcto históricamente aunque el costo del
            // producto cambie después (ver docs/KPIs).
            $table->decimal('costo_unitario', 12, 2);
            $table->decimal('subtotal_linea', 12, 2);
        });

        DB::statement('ALTER TABLE detalle_factura ADD CONSTRAINT chk_cantidad_positiva CHECK (cantidad > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_factura');
        Schema::dropIfExists('facturas');
    }
};
