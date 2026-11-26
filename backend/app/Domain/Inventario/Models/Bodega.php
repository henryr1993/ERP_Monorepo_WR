<?php

namespace App\Domain\Inventario\Models;

use Illuminate\Database\Eloquent\Model;

class Bodega extends Model
{
    protected $fillable = ['nombre', 'ubicacion'];
}
