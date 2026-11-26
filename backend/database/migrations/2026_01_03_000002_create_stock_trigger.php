<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Trigger critico: descuenta stock de forma atomica al insertar una linea
 * de detalle_factura, valida disponibilidad, y registra el movimiento.
 * Vive en la BD (no solo en el backend) porque es la ultima linea de
 * defensa contra inconsistencias de inventario.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_after_insert_detalle_factura');

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_after_insert_detalle_factura
            AFTER INSERT ON detalle_factura
            FOR EACH ROW
            BEGIN
                DECLARE v_bodega_id BIGINT UNSIGNED;
                DECLARE v_stock_actual INT;

                SELECT bodega_id INTO v_bodega_id
                FROM facturas
                WHERE id = NEW.factura_id;

                SELECT cantidad INTO v_stock_actual
                FROM stock_por_bodega
                WHERE producto_id = NEW.producto_id AND bodega_id = v_bodega_id
                FOR UPDATE;

                IF v_stock_actual IS NULL THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'No existe registro de stock para este producto en la bodega indicada';
                ELSEIF v_stock_actual < NEW.cantidad THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Stock insuficiente para completar la venta';
                END IF;

                UPDATE stock_por_bodega
                SET cantidad = cantidad - NEW.cantidad
                WHERE producto_id = NEW.producto_id AND bodega_id = v_bodega_id;

                INSERT INTO movimientos_stock (producto_id, bodega_id, tipo, cantidad, referencia_id, referencia_tipo, created_at)
                VALUES (NEW.producto_id, v_bodega_id, 'salida_venta', NEW.cantidad, NEW.factura_id, 'factura', NOW());
            END
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_after_insert_detalle_factura');
    }
};
