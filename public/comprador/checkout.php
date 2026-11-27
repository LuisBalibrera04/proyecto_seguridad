<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';

require_role('comprador');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header("Allow: POST");
    exit("Método no permitido.");
}

require_csrf();

$carrito = $_SESSION['carrito'] ?? [];
if (!is_array($carrito) || empty($carrito)) {
    $_SESSION['flash'] = ['tipo' => 'error', 'msg' => 'Tu carrito está vacío.'];
    header("Location: carrito.php");
    exit;
}

// Orden fijo por id para que dos compras simultáneas bloqueen filas en el mismo orden (evita deadlocks)
ksort($carrito);

$comprador_id = current_user_id();
$db = get_db_connection();

$db->begin_transaction();
try {
    $items = [];
    $total_centavos = 0;

    // Bloquea cada fila de producto hasta el commit/rollback y verifica que el vendedor siga activo
    $stmt = $db->prepare("SELECT p.id, p.nombre, p.precio, p.stock, p.activo, (SELECT u.activo FROM usuarios u WHERE u.id = p.vendedor_id) AS vendedor_activo FROM productos p WHERE p.id = ? FOR UPDATE");
    foreach ($carrito as $producto_id => $cantidad) {
        $producto_id = (int) $producto_id;
        $cantidad = (int) $cantidad;
        if ($cantidad < 1) {
            continue;
        }

        $stmt->bind_param("i", $producto_id);
        $stmt->execute();
        $p = $stmt->get_result()->fetch_assoc();

        if (!$p || !(int) $p['activo'] || !(int) $p['vendedor_activo']) {
            throw new RuntimeException("Uno de los productos de tu carrito ya no está disponible.");
        }
        if ((int) $p['stock'] < $cantidad) {
            throw new RuntimeException('Stock insuficiente para "' . $p['nombre'] . '" (disponibles: ' . $p['stock'] . ').');
        }

        // El precio sale de la base, nunca del cliente; se calcula en centavos para evitar errores de redondeo
        $precio_centavos = (int) round((float) $p['precio'] * 100);
        $total_centavos += $precio_centavos * $cantidad;
        $items[] = [$producto_id, $cantidad, $p['precio']];
    }
    $stmt->close();

    if (empty($items)) {
        throw new RuntimeException("Tu carrito está vacío.");
    }

    $total = sprintf('%d.%02d', intdiv($total_centavos, 100), $total_centavos % 100);

    // El identificador público de la factura es un código no secuencial (8 hex).
    // Se genera con random_bytes y se reintenta si choca con el índice UNIQUE.
    $codigo = null;
    $stmt = $db->prepare("INSERT INTO facturas (codigo, comprador_id, total) VALUES (?, ?, ?)");
    for ($intento = 0; $intento < 5; $intento++) {
        $codigo_intento = bin2hex(random_bytes(4)); // 8 caracteres hexadecimales
        $stmt->bind_param("sis", $codigo_intento, $comprador_id, $total);
        try {
            $stmt->execute();
            $codigo = $codigo_intento;
            break;
        } catch (mysqli_sql_exception $e) {
            // 1062 = clave duplicada: el código ya existe, se reintenta con otro
            if ($e->getCode() === 1062) {
                continue;
            }
            throw $e;
        }
    }
    if ($codigo === null) {
        throw new RuntimeException("No se pudo generar un código de factura único. Inténtalo de nuevo.");
    }
    $factura_id = $db->insert_id;
    $stmt->close();

    $stmt_detalle = $db->prepare("INSERT INTO detalle_factura (factura_id, producto_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)");
    $stmt_stock = $db->prepare("UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?");
    foreach ($items as [$producto_id, $cantidad, $precio]) {
        $stmt_detalle->bind_param("iiis", $factura_id, $producto_id, $cantidad, $precio);
        $stmt_detalle->execute();

        $stmt_stock->bind_param("iii", $cantidad, $producto_id, $cantidad);
        $stmt_stock->execute();
        if ($stmt_stock->affected_rows !== 1) {
            throw new RuntimeException("No se pudo reservar el stock. Inténtalo de nuevo.");
        }
    }
    $stmt_detalle->close();
    $stmt_stock->close();

    $db->commit();
} catch (mysqli_sql_exception $e) {
    // mysqli_sql_exception hereda de RuntimeException: se captura primero para no mostrar detalles internos
    $db->rollback();
    error_log("Fallo en checkout: " . $e->getMessage());
    $_SESSION['flash'] = ['tipo' => 'error', 'msg' => 'No se pudo completar la compra. Inténtalo de nuevo.'];
    header("Location: carrito.php");
    exit;
} catch (RuntimeException $e) {
    $db->rollback();
    $_SESSION['flash'] = ['tipo' => 'error', 'msg' => 'No se pudo completar la compra: ' . $e->getMessage()];
    header("Location: carrito.php");
    exit;
}

$_SESSION['carrito'] = [];
header("Location: ver_factura.php?codigo=" . urlencode($codigo));
exit;
