-- ============================================================================
-- Migración: agregar columna `codigo` (identificador público) a `facturas`
-- ----------------------------------------------------------------------------
-- Para la base de datos QUE YA EXISTE en el servidor (tiene filas en facturas).
-- En una instalación nueva NO se usa este archivo: ahí basta con schema.sql,
-- que ya crea la columna directamente como NOT NULL UNIQUE.
--
-- El id AUTO_INCREMENT se conserva: detalle_factura lo sigue referenciando
-- internamente (factura_id = facturas.id). `codigo` es solo el identificador
-- público, no secuencial, que viaja en la URL (ver_factura.php?codigo=...).
--
-- Ejecutar una sola vez:
--   mysql -u <user> -p tienda_lab < database/migracion_codigo_facturas.sql
-- ============================================================================

-- ----------------------------------------------------------------------------
-- Paso 1: agregar la columna como NULL (temporalmente), justo después de id.
-- Se crea NULL porque las filas existentes todavía no tienen un código asignado;
-- si la creáramos NOT NULL ahora, el ALTER fallaría sobre una tabla con datos.
-- ----------------------------------------------------------------------------
ALTER TABLE facturas
    ADD COLUMN codigo VARCHAR(12) NULL AFTER id;

-- ----------------------------------------------------------------------------
-- Paso 2: backfill de las filas existentes con un código aleatorio de 8 hex.
-- Recorremos fila por fila con un procedimiento. Para cada factura sin código
-- generamos SUBSTRING(MD5(RAND()),1,8) y REPETIMOS la generación mientras ese
-- código ya exista en la tabla (verificación de unicidad), de modo que nunca
-- choque con el índice UNIQUE que se agrega en el Paso 3.
-- ----------------------------------------------------------------------------
DELIMITER //

DROP PROCEDURE IF EXISTS backfill_codigo_facturas //

CREATE PROCEDURE backfill_codigo_facturas()
BEGIN
    DECLARE v_id INT;
    DECLARE v_codigo CHAR(8);
    DECLARE v_existe INT;
    DECLARE done INT DEFAULT 0;

    -- Cursor sobre las facturas que aún no tienen código
    DECLARE cur CURSOR FOR
        SELECT id FROM facturas WHERE codigo IS NULL;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

    OPEN cur;

    bucle: LOOP
        FETCH cur INTO v_id;
        IF done = 1 THEN
            LEAVE bucle;
        END IF;

        -- Generar un código único: reintenta mientras ya exista
        repetir: LOOP
            SET v_codigo = SUBSTRING(MD5(RAND()), 1, 8);
            SELECT COUNT(*) INTO v_existe FROM facturas WHERE codigo = v_codigo;
            IF v_existe = 0 THEN
                LEAVE repetir;
            END IF;
        END LOOP repetir;

        UPDATE facturas SET codigo = v_codigo WHERE id = v_id;
    END LOOP bucle;

    CLOSE cur;
END //

DELIMITER ;

CALL backfill_codigo_facturas();
DROP PROCEDURE backfill_codigo_facturas;

-- ----------------------------------------------------------------------------
-- Paso 3: una vez que todas las filas tienen código, dejar la columna como
-- NOT NULL y agregar la restricción UNIQUE (queda igual que en schema.sql).
-- ----------------------------------------------------------------------------
ALTER TABLE facturas
    MODIFY COLUMN codigo VARCHAR(12) NOT NULL,
    ADD UNIQUE KEY uq_facturas_codigo (codigo);
