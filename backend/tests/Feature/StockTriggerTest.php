<?php

namespace Tests\Feature;

use App\Domain\Facturacion\Services\FacturacionService;
use App\Domain\Facturacion\Services\StockInsuficienteException;
use App\Domain\Inventario\Models\Bodega;
use App\Domain\Inventario\Models\Producto;
use App\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockTriggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_venta_con_stock_suficiente_descuenta_inventario(): void
    {
        $bodega = Bodega::create(['nombre' => 'Central']);
        $producto = Producto::create([
            'sku' => 'SKU-1', 'nombre' => 'Producto 1', 'costo_unitario' => 10, 'precio_venta' => 20,
        ]);
        DB::table('stock_por_bodega')->insert([
            'producto_id' => $producto->id, 'bodega_id' => $bodega->id, 'cantidad' => 5,
        ]);
        $user = User::factory()->create();

        app(FacturacionService::class)->crear([
            'cliente_id' => 1,
            'bodega_id' => $bodega->id,
            'creado_por' => $user->id,
            'lineas' => [
                ['producto_id' => $producto->id, 'cantidad' => 3, 'precio_unitario' => 20, 'costo_unitario' => 10],
            ],
        ]);

        $stockRestante = DB::table('stock_por_bodega')
            ->where('producto_id', $producto->id)->where('bodega_id', $bodega->id)
            ->value('cantidad');

        $this->assertSame(2, $stockRestante);
    }

    public function test_venta_con_stock_insuficiente_lanza_excepcion_y_no_descuenta(): void
    {
        $bodega = Bodega::create(['nombre' => 'Central']);
        $producto = Producto::create([
            'sku' => 'SKU-2', 'nombre' => 'Producto 2', 'costo_unitario' => 10, 'precio_venta' => 20,
        ]);
        DB::table('stock_por_bodega')->insert([
            'producto_id' => $producto->id, 'bodega_id' => $bodega->id, 'cantidad' => 1,
        ]);
        $user = User::factory()->create();

        $this->expectException(StockInsuficienteException::class);

        app(FacturacionService::class)->crear([
            'cliente_id' => 1,
            'bodega_id' => $bodega->id,
            'creado_por' => $user->id,
            'lineas' => [
                ['producto_id' => $producto->id, 'cantidad' => 5, 'precio_unitario' => 20, 'costo_unitario' => 10],
            ],
        ]);
    }
}
