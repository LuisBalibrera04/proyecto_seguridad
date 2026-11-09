<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';

require_role('comprador');

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

$factura = null;
if ($id !== false) {
    $db = get_db_connection();

    // VULNERABILIDAD INTENCIONAL (IDOR) - Proyecto SED. Falta: AND f.comprador_id = ?. Documentada en README.
    $stmt = $db->prepare("SELECT f.id, f.fecha, f.total, u.nombre, u.email FROM facturas f JOIN usuarios u ON u.id = f.comprador_id WHERE f.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $factura = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$factura) {
    http_response_code(404);
    exit("Factura no encontrada.");
}

$stmt = $db->prepare("SELECT p.nombre, d.cantidad, d.precio_unitario FROM detalle_factura d JOIN productos p ON p.id = d.producto_id WHERE d.factura_id = ? ORDER BY d.id");
$stmt->bind_param("i", $id);
$stmt->execute();
$detalle = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Factura #<?= htmlspecialchars((string) $factura['id']) ?> - Tienda Lab</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <h2>Factura #<?= htmlspecialchars((string) $factura['id']) ?></h2>
    <p>
        <a href="mis_facturas.php">Mis compras</a>
        | <a href="index.php">Seguir comprando</a>
        | <a href="/">Catálogo</a>
        | <a href="/logout.php">Cerrar sesión</a>
    </p>
    <p>
        <strong>Fecha:</strong> <?= htmlspecialchars($factura['fecha']) ?><br>
        <strong>Comprador:</strong> <?= htmlspecialchars($factura['nombre']) ?><br>
        <strong>Email:</strong> <?= htmlspecialchars($factura['email']) ?>
    </p>
    <table border="1" cellpadding="5">
        <tr>
            <th>Producto</th>
            <th>Cantidad</th>
            <th>Precio unitario</th>
            <th>Subtotal</th>
        </tr>
        <?php foreach ($detalle as $d): ?>
            <tr>
                <td><?= htmlspecialchars($d['nombre']) ?></td>
                <td><?= htmlspecialchars((string) $d['cantidad']) ?></td>
                <td>$<?= htmlspecialchars(number_format((float) $d['precio_unitario'], 2)) ?></td>
                <td>$<?= htmlspecialchars(number_format((int) $d['cantidad'] * (float) $d['precio_unitario'], 2)) ?></td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="3"><strong>Total</strong></td>
            <td><strong>$<?= htmlspecialchars(number_format((float) $factura['total'], 2)) ?></strong></td>
        </tr>
    </table>
</body>
</html>
