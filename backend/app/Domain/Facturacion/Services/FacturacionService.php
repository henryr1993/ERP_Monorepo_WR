<?php

namespace App\Domain\Facturacion\Services;

use App\Domain\Facturacion\Models\Factura;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class FacturacionService
{
    /**
     * Crea una factura con sus lineas de detalle dentro de una unica
     * transaccion. El descuento de stock lo ejecuta el trigger de BD al
     * insertar cada linea; si el trigger revierte por falta de stock,
     * toda la transaccion (factura + detalle) se revierte tambien.
     *
     * @param  array{cliente_id:int, bodega_id:int, creado_por:int, lineas: array<int, array{producto_id:int, cantidad:int, precio_unitario:float, costo_unitario:float}>}  $datos
     */
    public function crear(array $datos): Factura
    {
        return DB::transaction(function () use ($datos) {
            $subtotal = collect($datos['lineas'])
                ->sum(fn ($l) => $l['cantidad'] * $l['precio_unitario']);
            $impuesto = round($subtotal * 0.15, 2); // ISV Honduras 15%, ajustar segun caso
            $total = $subtotal + $impuesto;

            $factura = Factura::create([
                'numero_factura' => $this->siguienteNumero(),
                'cliente_id' => $datos['cliente_id'],
                'bodega_id' => $datos['bodega_id'],
                'subtotal' => $subtotal,
                'impuesto' => $impuesto,
                'total' => $total,
                'estado' => 'emitida',
                'creado_por' => $datos['creado_por'],
            ]);

            try {
                foreach ($datos['lineas'] as $linea) {
                    // Este INSERT dispara el trigger de BD que valida y
                    // descuenta stock de forma atomica (FOR UPDATE + SIGNAL).
                    $factura->detalles()->create([
                        'producto_id' => $linea['producto_id'],
                        'cantidad' => $linea['cantidad'],
                        'precio_unitario' => $linea['precio_unitario'],
                        'costo_unitario' => $linea['costo_unitario'],
                        'subtotal_linea' => $linea['cantidad'] * $linea['precio_unitario'],
                    ]);
                }
            } catch (QueryException $e) {
                // SQLSTATE 45000 = error de negocio lanzado por el trigger (stock)
                if (str_contains($e->getMessage(), 'Stock insuficiente')
                    || str_contains($e->getMessage(), 'No existe registro de stock')) {
                    throw new StockInsuficienteException(
                        'No se pudo emitir la factura: stock insuficiente en uno o mas productos.'
                    );
                }

                throw $e;
            }

            return $factura->fresh('detalles');
        });
    }

    private function siguienteNumero(): string
    {
        $ultimo = Factura::max('id') ?? 0;

        return sprintf('FAC-%06d', $ultimo + 1);
    }
}
