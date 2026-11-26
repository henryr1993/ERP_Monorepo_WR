<?php

namespace App\Domain\Inventario\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Producto extends Model
{
    protected $fillable = [
        'sku', 'nombre', 'costo_unitario', 'precio_venta', 'stock_minimo', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'costo_unitario' => 'decimal:2',
            'precio_venta' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    public function bodegas(): BelongsToMany
    {
        return $this->belongsToMany(Bodega::class, 'stock_por_bodega')
            ->withPivot('cantidad');
    }

    public function stockEn(int $bodegaId): int
    {
        return (int) $this->bodegas()
            ->wherePivot('bodega_id', $bodegaId)
            ->first()
            ?->pivot
            ?->cantidad ?? 0;
    }
}
