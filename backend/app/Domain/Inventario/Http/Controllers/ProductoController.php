<?php

namespace App\Domain\Inventario\Http\Controllers;

use App\Domain\Inventario\Http\Requests\StoreProductoRequest;
use App\Domain\Inventario\Http\Resources\ProductoResource;
use App\Domain\Inventario\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ProductoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $productos = Producto::query()
            ->when($request->boolean('solo_activos'), fn ($q) => $q->where('activo', true))
            ->paginate($request->integer('per_page', 20));

        return ProductoResource::collection($productos)->response();
    }

    public function store(StoreProductoRequest $request): JsonResponse
    {
        $producto = Producto::create($request->validated());

        return (new ProductoResource($producto))->response()->setStatusCode(201);
    }

    public function update(StoreProductoRequest $request, Producto $producto): JsonResponse
    {
        $producto->update($request->validated());

        return (new ProductoResource($producto))->response();
    }
}
