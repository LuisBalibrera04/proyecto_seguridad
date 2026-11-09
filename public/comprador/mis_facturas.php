<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';

require_role('comprador');

$comprador_id = current_user_id();
$db = get_db_connection();

// Solo las facturas del comprador en sesión
$stmt = $db->prepare("SELECT id, fecha, total FROM facturas WHERE comprador_id = ? ORDER BY fecha DESC, id DESC");
$stmt->bind_param("i", $comprador_id);
$stmt->execute();
$facturas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mis compras - Tienda Lab</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <h2>Mis compras</h2>
    <p>
        <a href="index.php">Seguir comprando</a>
        | <a href="carrito.php">Mi carrito</a>
        | <a href="/">Catálogo</a>
        | <a href="/logout.php">Cerrar sesión</a>
    </p>

    <?php if (empty($facturas)): ?>
        <p>Todavía no has realizado compras.</p>
    <?php else: ?>
        <table border="1" cellpadding="5">
            <tr>
                <th>Factura</th>
                <th>Fecha</th>
                <th>Total</th>
                <th></th>
            </tr>
            <?php foreach ($facturas as $f): ?>
                <tr>
                    <td>#<?= htmlspecialchars((string) $f['id']) ?></td>
                    <td><?= htmlspecialchars($f['fecha']) ?></td>
                    <td>$<?= htmlspecialchars(number_format((float) $f['total'], 2)) ?></td>
                    <td><a href="ver_factura.php?id=<?= htmlspecialchars((string) $f['id']) ?>">Ver ticket</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
