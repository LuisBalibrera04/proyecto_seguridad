-- ============================================================================
-- Facturas de ejemplo con códigos FIJOS y conocidos (demos reproducibles)
-- ----------------------------------------------------------------------------
-- Requiere que ya estén cargados schema.sql y seed_productos.sql.
-- Compradores sembrados por schema.sql: Comprador A = id 3, Comprador B = id 4.
-- Productos sembrados por seed_productos.sql: ids 1..12 en el orden del archivo.
--
-- Los códigos son estables para que reporte.txt (la vuln de Content-Type) pueda
-- listarlos y para que el paso a paso del IDOR del README sea reproducible:
--   a1b2c3d4 -> Comprador A (id 3)
--   e5f6a7b8 -> Comprador B (id 4)
--   c9d0e1f2 -> Comprador A (id 3)
-- El detalle_factura referencia cada factura por su id interno, resuelto con un
-- subselect sobre el codigo, de modo que no dependemos del valor exacto del
-- AUTO_INCREMENT.
-- ============================================================================

-- Factura a1b2c3d4 (Comprador A): Audífonos x1 + Cable USB-C x2 = 38.97
INSERT INTO facturas (codigo, comprador_id, total) VALUES ('a1b2c3d4', 3, 38.97);
INSERT INTO detalle_factura (factura_id, producto_id, cantidad, precio_unitario) VALUES
    ((SELECT id FROM facturas WHERE codigo = 'a1b2c3d4'), 1, 1, 24.99),
    ((SELECT id FROM facturas WHERE codigo = 'a1b2c3d4'), 3, 2, 6.99);

-- Factura e5f6a7b8 (Comprador B): Teclado mecánico x1 + Mouse x1 = 49.89
INSERT INTO facturas (codigo, comprador_id, total) VALUES ('e5f6a7b8', 4, 49.89);
INSERT INTO detalle_factura (factura_id, producto_id, cantidad, precio_unitario) VALUES
    ((SELECT id FROM facturas WHERE codigo = 'e5f6a7b8'), 10, 1, 39.90),
    ((SELECT id FROM facturas WHERE codigo = 'e5f6a7b8'), 9, 1, 9.99);

-- Factura c9d0e1f2 (Comprador A): Power bank x1 + Kit de resistencias x3 = 41.74
INSERT INTO facturas (codigo, comprador_id, total) VALUES ('c9d0e1f2', 3, 41.74);
INSERT INTO detalle_factura (factura_id, producto_id, cantidad, precio_unitario) VALUES
    ((SELECT id FROM facturas WHERE codigo = 'c9d0e1f2'), 12, 1, 19.99),
    ((SELECT id FROM facturas WHERE codigo = 'c9d0e1f2'), 6, 3, 7.25);
