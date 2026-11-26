<?php

namespace App\Domain\Facturacion\Http\Controllers;

use App\Domain\Facturacion\Http\Requests\StoreFacturaRequest;
use App\Domain\Facturacion\Http\Resources\FacturaResource;
use App\Domain\Facturacion\Models\Factura;
use App\Domain\Facturacion\Services\FacturacionService;
use App\Domain\Facturacion\Services\StockInsuficienteException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class FacturaController extends Controller
{
    public function __construct(private readonly FacturacionService $facturacionService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $facturas = Factura::with('detalles')
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        return FacturaResource::collection($facturas)->response();
    }

    public function store(StoreFacturaRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $datos['creado_por'] = $request->user()->id;

        try {
            $factura = $this->facturacionService->crear($datos);
        } catch (StockInsuficienteException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new FacturaResource($factura))
            ->response()
            ->setStatusCode(201);
    }
}
