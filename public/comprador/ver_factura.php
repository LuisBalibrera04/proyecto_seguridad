<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';

require_role('comprador');

// El identificador público es el código no secuencial que viaja en la URL.
$codigo = $_GET['codigo'] ?? '';

$factura = null;
if (is_string($codigo) && $codigo !== '') {
    $db = get_db_connection();

    // IDOR intencional (laboratorio): se busca por codigo pero NO se valida el
    // dueño. Falta a propósito "AND f.comprador_id = ?": cualquiera que conozca
    // el código puede ver la factura.
    $stmt = $db->prepare("SELECT f.id, f.fecha, f.total, u.nombre, u.email FROM facturas f JOIN usuarios u ON u.id = f.comprador_id WHERE f.codigo = ?");
    $stmt->bind_param("s", $codigo);
    $stmt->execute();
    $factura = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$factura) {
    http_response_code(404);
    exit("Factura no encontrada.");
}

// El detalle se sigue uniendo por el id interno de la factura.
$factura_id = (int) $factura['id'];
$stmt = $db->prepare("SELECT p.nombre, d.cantidad, d.precio_unitario FROM detalle_factura d JOIN productos p ON p.id = d.producto_id WHERE d.factura_id = ? ORDER BY d.id");
$stmt->bind_param("i", $factura_id);
$stmt->execute();
$detalle = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark light">
    <title>Factura #<?= htmlspecialchars((string) $factura['id']) ?> - TechStore SV</title>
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
                <li><a href="mis_facturas.php"><?= tl_icon('arrow-left') ?> Mis compras</a></li>
                <li><a href="index.php"><?= tl_icon('store') ?> Seguir comprando</a></li>
            </ul>
        </nav>

        <div class="ticket-wrap">
            <div class="ticket-actions">
                <button class="btn btn-primary" type="button" data-print hidden><?= tl_icon('printer') ?> Imprimir</button>
            </div>
            <div class="ticket-shadow">
                <article class="ticket" aria-labelledby="ticket-title">
                    <div class="ticket__head">
                        <?= tl_icon('chip', 'ticket__logo') ?>
                        <span class="ticket__brand">TechStore SV</span>
                        <span class="ticket__sub">Electrónica y componentes</span>
                        <h1 class="ticket__title" id="ticket-title">Factura #<?= htmlspecialchars((string) $factura['id']) ?></h1>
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
                                <td colspan="3">Total</td>
                                <td class="num">$<?= htmlspecialchars(number_format((float) $factura['total'], 2)) ?></td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="ticket__code">
                        <?= tl_barcode((int) $factura['id']) ?>
                        <span class="ticket__digits"><?= htmlspecialchars(str_pad((string) (int) $factura['id'], 10, '0', STR_PAD_LEFT)) ?></span>
                    </div>
                    <p class="ticket__thanks">Gracias por su compra</p>
                    <p class="ticket__fine">Conserve este ticket · Garantía 12 meses</p>
                </article>
            </div>
        </div>
    </main>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
