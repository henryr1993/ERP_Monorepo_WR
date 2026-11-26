<?php

namespace App\Domain\Facturacion\Services;

use Exception;

/**
 * Se lanza cuando el trigger de BD (trg_after_insert_detalle_factura) rechaza
 * la operacion por falta de stock. Traduce el error crudo de MySQL
 * (SIGNAL SQLSTATE '45000') a una excepcion de negocio legible.
 */
class StockInsuficienteException extends Exception
{
}
