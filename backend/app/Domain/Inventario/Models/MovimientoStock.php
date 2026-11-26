<?php

namespace App\Domain\Inventario\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoStock extends Model
{
    public $timestamps = false;

    protected $table = 'movimientos_stock';

    protected $fillable = [
        'producto_id', 'bodega_id', 'tipo', 'cantidad', 'referencia_id', 'referencia_tipo', 'created_at',
    ];
}
