<?php

namespace App\Domain\Facturacion\Models;

use App\Domain\Inventario\Models\Producto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleFactura extends Model
{
    public $timestamps = false;

    protected $table = 'detalle_factura';

    protected $fillable = [
        'factura_id', 'producto_id', 'cantidad', 'precio_unitario', 'costo_unitario', 'subtotal_linea',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function factura(): BelongsTo
    {
        return $this->belongsTo(Factura::class);
    }
}
