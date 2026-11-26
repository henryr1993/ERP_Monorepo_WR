<?php

namespace App\Domain\Inventario\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'nombre' => $this->nombre,
            'costo_unitario' => $this->costo_unitario,
            'precio_venta' => $this->precio_venta,
            'stock_minimo' => $this->stock_minimo,
            'activo' => $this->activo,
        ];
    }
}
