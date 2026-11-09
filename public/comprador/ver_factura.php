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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Factura #<?= htmlspecialchars((string) $factura['id']) ?> - Tienda Lab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <main class="container">
        <nav class="subnav" aria-label="Comprador">
            <a href="mis_facturas.php">Mis compras</a>
            <a href="index.php">Seguir comprando</a>
        </nav>
        <section class="ticket">
            <div class="ticket__head">
                <strong>Tienda Lab</strong>
                <span>Electrónica y componentes</span>
                <h1>Factura #<?= htmlspecialchars((string) $factura['id']) ?></h1>
            </div>
            <dl class="ticket__meta">
                <dt>Fecha</dt>
                <dd><?= htmlspecialchars($factura['fecha']) ?></dd>
                <dt>Comprador</dt>
                <dd><?= htmlspecialchars($factura['nombre']) ?></dd>
                <dt>Email</dt>
                <dd><?= htmlspecialchars($factura['email']) ?></dd>
            </dl>
            <table class="ticket-table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th class="num">Cant.</th>
                        <th class="num">P. unit.</th>
                        <th class="num">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detalle as $d): ?>
                        <tr>
                            <td><?= htmlspecialchars($d['nombre']) ?></td>
                            <td class="num"><?= htmlspecialchars((string) $d['cantidad']) ?></td>
                            <td class="num">$<?= htmlspecialchars(number_format((float) $d['precio_unitario'], 2)) ?></td>
                            <td class="num">$<?= htmlspecialchars(number_format((int) $d['cantidad'] * (float) $d['precio_unitario'], 2)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td colspan="3"><strong>Total</strong></td>
                        <td class="num"><strong>$<?= htmlspecialchars(number_format((float) $factura['total'], 2)) ?></strong></td>
                    </tr>
                </tbody>
            </table>
            <p class="ticket__foot">*** Gracias por su compra ***</p>
        </section>
    </main>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
