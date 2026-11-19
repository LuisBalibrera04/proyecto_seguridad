<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';

require_role('comprador');

$comprador_id = current_user_id();
$db = get_db_connection();

// Solo las facturas del comprador en sesión
$stmt = $db->prepare("SELECT id, codigo, fecha, total FROM facturas WHERE comprador_id = ? ORDER BY fecha DESC, id DESC");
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
    <meta name="color-scheme" content="dark light">
    <title>Mis compras - TechStore SV</title>
    <script src="/assets/js/theme-init.js"></script>
    <link rel="preload" href="/assets/fonts/inter-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body class="page-shop">
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <main id="contenido" class="container">
        <nav aria-label="Navegación del comprador">
            <ul class="breadcrumb">
                <li><a href="index.php"><?= tl_icon('arrow-left') ?> Seguir comprando</a></li>
                <li><a href="carrito.php"><?= tl_icon('cart') ?> Mi carrito</a></li>
            </ul>
        </nav>

        <div class="page-head">
            <div>
                <span class="eyebrow">Comprador</span>
                <h1>Mis compras</h1>
                <p>Historial de tus pedidos y tickets.</p>
            </div>
        </div>

        <?php if (empty($facturas)): ?>
            <div class="glass">
                <?= tl_empty('receipt', 'Todavía no has realizado compras.', 'Cuando confirmes tu primer pedido, aquí verás su ticket.', 'index.php', 'Ir a la tienda') ?>
            </div>
        <?php else: ?>
            <div class="metrics">
                <div class="metric glass" style="--i: 0">
                    <span class="metric__icon"><?= tl_icon('receipt') ?></span>
                    <span class="metric__label">Compras realizadas</span>
                    <span class="metric__value"><?= htmlspecialchars((string) count($facturas)) ?></span>
                </div>
                <div class="metric metric--2 glass" style="--i: 1">
                    <span class="metric__icon"><?= tl_icon('coins') ?></span>
                    <span class="metric__label">Total gastado</span>
                    <span class="metric__value">$<?= htmlspecialchars(number_format(array_sum(array_map('floatval', array_column($facturas, 'total'))), 2)) ?></span>
                </div>
                <div class="metric metric--3 glass" style="--i: 2">
                    <span class="metric__icon"><?= tl_icon('truck') ?></span>
                    <span class="metric__label">Última compra</span>
                    <span class="metric__value metric__value--sm"><?= htmlspecialchars(substr((string) $facturas[0]['fecha'], 0, 10)) ?></span>
                </div>
            </div>

            <section class="table-card glass" aria-labelledby="facturas-title">
                <div class="table-card__head">
                    <h2 id="facturas-title">Facturas</h2>
                </div>
                <div class="table-scroll">
                    <table class="data-table data-table--stack">
                        <thead>
                            <tr>
                                <th>Factura</th>
                                <th>Fecha</th>
                                <th class="num">Total</th>
                                <th class="num"><span class="visually-hidden">Acciones</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($facturas as $f): ?>
                                <tr>
                                    <td class="id" data-label="Factura">#<?= htmlspecialchars((string) $f['id']) ?></td>
                                    <td data-label="Fecha"><?= htmlspecialchars($f['fecha']) ?></td>
                                    <td class="num strong" data-label="Total">$<?= htmlspecialchars(number_format((float) $f['total'], 2)) ?></td>
                                    <td class="num" data-label="Acciones"><a class="btn btn-secondary btn-sm" href="ver_factura.php?codigo=<?= htmlspecialchars(urlencode((string) $f['codigo'])) ?>"><?= tl_icon('receipt', 'icon icon--sm') ?> Ver ticket</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
