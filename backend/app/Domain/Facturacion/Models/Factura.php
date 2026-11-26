<?php

namespace App\Domain\Facturacion\Models;

use App\Core\Models\User;
use App\Domain\Inventario\Models\Bodega;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Factura extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'numero_factura', 'cliente_id', 'bodega_id', 'subtotal', 'impuesto', 'total', 'estado', 'creado_por',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleFactura::class);
    }

    public function bodega(): BelongsTo
    {
        return $this->belongsTo(Bodega::class);
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
}
