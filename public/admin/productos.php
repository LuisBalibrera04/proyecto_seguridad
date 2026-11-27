<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';

require_role('administrador');

$mensajes = [
    'creado'      => 'Producto creado correctamente.',
    'editado'     => 'Producto actualizado correctamente.',
    'activado'    => 'Producto activado.',
    'desactivado' => 'Producto desactivado.',
];
$ok = $mensajes[$_GET['ok'] ?? ''] ?? '';

$db = get_db_connection();

// Todos los productos, activos e inactivos, de cualquier vendedor
$stmt = $db->prepare("SELECT p.id, p.nombre, p.precio, p.stock, p.imagen, p.activo, u.nombre AS vendedor FROM productos p JOIN usuarios u ON u.id = p.vendedor_id ORDER BY p.nombre");
$stmt->execute();
$productos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark light">
    <title>Productos - Administración - TechStore SV</title>
    <script src="/assets/js/theme-init.js"></script>
    <link rel="preload" href="/assets/fonts/inter-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body class="page-dash">
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <div class="dash">
        <?php $tl_activo = 'productos'; require __DIR__ . '/../../src/partials/sidebar.php'; ?>
        <main id="contenido" class="dash__main">
            <div class="toast-region">
                <?php if ($ok): ?>
                    <?= tl_toast('ok', $ok) ?>
                <?php endif; ?>
            </div>
            <?php
            // Métricas calculadas solo con $productos (ya cargado en esta página)
            $tl_activos = count(array_filter($productos, fn($tl_p) => (bool) $tl_p['activo']));
            $tl_unidades = array_sum(array_map(fn($tl_p) => (int) $tl_p['stock'], $productos));
            ?>
            <div class="page-head">
                <div>
                    <span class="eyebrow">Administración</span>
                    <h1>Productos</h1>
                    <p>Todo el catálogo, de todos los vendedores.</p>
                </div>
                <div class="page-head__actions">
                    <a class="btn btn-primary btn-glow" href="productos_crear.php"><?= tl_icon('plus') ?> Nuevo producto</a>
                </div>
            </div>

            <div class="metrics">
                <div class="metric glass" style="--i: 0">
                    <span class="metric__icon"><?= tl_icon('box') ?></span>
                    <span class="metric__label">Productos</span>
                    <span class="metric__value"><?= htmlspecialchars((string) count($productos)) ?></span>
                </div>
                <div class="metric metric--3 glass" style="--i: 1">
                    <span class="metric__icon"><?= tl_icon('check') ?></span>
                    <span class="metric__label">Activos</span>
                    <span class="metric__value"><?= htmlspecialchars((string) $tl_activos) ?></span>
                </div>
                <div class="metric metric--4 glass" style="--i: 2">
                    <span class="metric__icon"><?= tl_icon('power') ?></span>
                    <span class="metric__label">Inactivos</span>
                    <span class="metric__value"><?= htmlspecialchars((string) (count($productos) - $tl_activos)) ?></span>
                </div>
                <div class="metric metric--2 glass" style="--i: 3">
                    <span class="metric__icon"><?= tl_icon('layers') ?></span>
                    <span class="metric__label">Unidades en stock</span>
                    <span class="metric__value"><?= htmlspecialchars((string) $tl_unidades) ?></span>
                </div>
            </div>

            <section class="table-card glass" aria-labelledby="productos-title">
                <div class="table-card__head">
                    <h2 id="productos-title">Catálogo completo</h2>
                    <span class="catalog-count"><?= htmlspecialchars((string) count($productos)) ?> productos</span>
                </div>
                <?php if (empty($productos)): ?>
                    <?= tl_empty('box', 'No hay productos registrados.', 'Crea el primero y asígnalo a un vendedor.', 'productos_crear.php', 'Nuevo producto') ?>
                <?php else: ?>
                    <div class="table-scroll">
                        <table class="data-table data-table--stack">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Producto</th>
                                    <th>Vendedor</th>
                                    <th class="num">Precio</th>
                                    <th class="num">Stock</th>
                                    <th>Estado</th>
                                    <th class="num">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($productos as $p): ?>
                                    <?php $tl_t = tl_producto_tipo($p['nombre']); $tl_stock = (int) $p['stock']; ?>
                                    <tr>
                                        <td class="id" data-label="ID">#<?= htmlspecialchars((string) $p['id']) ?></td>
                                        <td class="cell-main" data-label="Producto">
                                            <div class="cell-product">
                                                <span class="thumb">
                                                    <?php if (!empty($p['imagen'])): ?>
                                                        <img src="/uploads/<?= htmlspecialchars(rawurlencode($p['imagen'])) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>" width="80">
                                                    <?php else: ?>
                                                        <?= tl_icon($tl_t['icon']) ?>
                                                    <?php endif; ?>
                                                </span>
                                                <span>
                                                    <span class="strong"><?= htmlspecialchars($p['nombre']) ?></span>
                                                    <span class="cell-sub"><?= htmlspecialchars($tl_t['label']) ?></span>
                                                </span>
                                            </div>
                                        </td>
                                        <td data-label="Vendedor"><?= htmlspecialchars($p['vendedor']) ?></td>
                                        <td class="num strong" data-label="Precio">$<?= htmlspecialchars(number_format((float) $p['precio'], 2)) ?></td>
                                        <td class="num" data-label="Stock">
                                            <?= htmlspecialchars((string) $p['stock']) ?>
                                            <?php if ($tl_stock === 0): ?>
                                                <span class="cell-sub">agotado</span>
                                            <?php elseif ($tl_stock < 10): ?>
                                                <span class="cell-sub">pocas unidades</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Estado"><span class="badge <?= $p['activo'] ? 'badge--ok' : 'badge--off' ?>"><?= $p['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                                        <td data-label="Acciones">
                                            <div class="row-actions">
                                                <a class="icon-btn icon-btn--sm" href="productos_editar.php?id=<?= htmlspecialchars((string) $p['id']) ?>" aria-label="Editar <?= htmlspecialchars($p['nombre']) ?>" title="Editar"><?= tl_icon('edit') ?></a>
                                                <form method="POST" action="productos_estado.php">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id" value="<?= htmlspecialchars((string) $p['id']) ?>">
                                                    <input type="hidden" name="activo" value="<?= $p['activo'] ? '0' : '1' ?>">
                                                    <button class="icon-btn icon-btn--sm <?= $p['activo'] ? 'icon-btn--danger' : 'icon-btn--ok' ?>" type="submit" aria-label="<?= $p['activo'] ? 'Desactivar' : 'Activar' ?> <?= htmlspecialchars($p['nombre']) ?>" title="<?= $p['activo'] ? 'Desactivar' : 'Activar' ?>"><?= tl_icon('power') ?></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
