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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mis compras - Tienda Lab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <main class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Comprador</span>
                <h1>Mis compras</h1>
            </div>
        </div>
        <nav class="subnav" aria-label="Comprador">
            <a href="index.php">Seguir comprando</a>
            <a href="carrito.php">Mi carrito</a>
        </nav>

        <?php if (empty($facturas)): ?>
            <p class="empty">Todavía no has realizado compras.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Factura</th>
                            <th>Fecha</th>
                            <th class="num">Total</th>
                            <th><span class="visually-hidden">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($facturas as $f): ?>
                            <tr>
                                <td>#<?= htmlspecialchars((string) $f['id']) ?></td>
                                <td><?= htmlspecialchars($f['fecha']) ?></td>
                                <td class="num">$<?= htmlspecialchars(number_format((float) $f['total'], 2)) ?></td>
                                <td><a class="btn btn-secondary btn-sm" href="ver_factura.php?id=<?= htmlspecialchars((string) $f['id']) ?>">Ver ticket</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
