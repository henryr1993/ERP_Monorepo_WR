<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bodegas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('ubicacion', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 50)->unique();
            $table->string('nombre', 150);
            $table->decimal('costo_unitario', 12, 2)->default(0);
            $table->decimal('precio_venta', 12, 2)->default(0);
            $table->integer('stock_minimo')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('stock_por_bodega', function (Blueprint $table) {
            $table->foreignId('producto_id')->constrained('productos');
            $table->foreignId('bodega_id')->constrained('bodegas');
            $table->integer('cantidad')->default(0);
            $table->primary(['producto_id', 'bodega_id']);
        });

        // Constraint de no-negatividad (MySQL 8+ soporta CHECK)
        DB::statement('ALTER TABLE stock_por_bodega ADD CONSTRAINT chk_stock_no_negativo CHECK (cantidad >= 0)');

        Schema::create('movimientos_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos');
            $table->foreignId('bodega_id')->constrained('bodegas');
            $table->enum('tipo', ['entrada', 'salida_venta', 'ajuste', 'devolucion']);
            $table->integer('cantidad');
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->string('referencia_tipo', 50)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_stock');
        Schema::dropIfExists('stock_por_bodega');
        Schema::dropIfExists('productos');
        Schema::dropIfExists('bodegas');
    }
};
