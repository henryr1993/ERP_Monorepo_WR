<?php

namespace App\Domain\Facturacion\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FacturaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero_factura' => $this->numero_factura,
            'cliente_id' => $this->cliente_id,
            'bodega_id' => $this->bodega_id,
            'subtotal' => $this->subtotal,
            'impuesto' => $this->impuesto,
            'total' => $this->total,
            'estado' => $this->estado,
            'creado_por' => $this->creado_por,
            'created_at' => $this->created_at,
            'lineas' => $this->whenLoaded('detalles', fn () => $this->detalles->map(fn ($d) => [
                'producto_id' => $d->producto_id,
                'cantidad' => $d->cantidad,
                'precio_unitario' => $d->precio_unitario,
                'subtotal_linea' => $d->subtotal_linea,
            ])),
        ];
    }
}
