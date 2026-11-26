<?php

namespace App\Domain\Facturacion\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFacturaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la autorizacion de acceso ya la resuelve el middleware `permission:`
    }

    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'integer', 'min:1'],
            'bodega_id' => ['required', 'integer', 'exists:bodegas,id'],
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.producto_id' => ['required', 'integer', 'exists:productos,id'],
            'lineas.*.cantidad' => ['required', 'integer', 'min:1'],
            'lineas.*.precio_unitario' => ['required', 'numeric', 'min:0'],
            'lineas.*.costo_unitario' => ['required', 'numeric', 'min:0'],
        ];
    }
}
