<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';

require_role('vendedor');

$mensajes = [
    'creado'    => 'Producto creado correctamente.',
    'editado'   => 'Producto actualizado correctamente.',
    'eliminado' => 'Producto eliminado correctamente.',
];
$ok = $mensajes[$_GET['ok'] ?? ''] ?? '';

$vendedor_id = current_user_id();
$db = get_db_connection();

// Solo los productos activos del vendedor en sesión
$stmt = $db->prepare("SELECT id, nombre, precio, stock, imagen FROM productos WHERE vendedor_id = ? AND activo = 1 ORDER BY nombre");
$stmt->bind_param("i", $vendedor_id);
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
    <title>Panel de vendedor - TechStore SV</title>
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
            $tl_unidades = array_sum(array_map(fn($tl_p) => (int) $tl_p['stock'], $productos));
            $tl_valor = array_sum(array_map(fn($tl_p) => (float) $tl_p['precio'] * (int) $tl_p['stock'], $productos));
            $tl_bajo = count(array_filter($productos, fn($tl_p) => (int) $tl_p['stock'] < 10));
            ?>
            <div class="page-head">
                <div>
                    <span class="eyebrow">Panel de vendedor</span>
                    <h1>Mis productos</h1>
                    <p>Gestiona tu inventario, precios e imágenes.</p>
                </div>
                <div class="page-head__actions">
                    <a class="btn btn-primary btn-glow" href="crear.php"><?= tl_icon('plus') ?> Nuevo producto</a>
                </div>
            </div>

            <div class="metrics">
                <div class="metric glass" style="--i: 0">
                    <span class="metric__icon"><?= tl_icon('box') ?></span>
                    <span class="metric__label">Productos activos</span>
                    <span class="metric__value"><?= htmlspecialchars((string) count($productos)) ?></span>
                </div>
                <div class="metric metric--2 glass" style="--i: 1">
                    <span class="metric__icon"><?= tl_icon('layers') ?></span>
                    <span class="metric__label">Unidades en stock</span>
                    <span class="metric__value"><?= htmlspecialchars((string) $tl_unidades) ?></span>
                </div>
                <div class="metric metric--3 glass" style="--i: 2">
                    <span class="metric__icon"><?= tl_icon('coins') ?></span>
                    <span class="metric__label">Valor del inventario</span>
                    <span class="metric__value">$<?= htmlspecialchars(number_format($tl_valor, 2)) ?></span>
                </div>
                <div class="metric metric--4 glass" style="--i: 3">
                    <span class="metric__icon"><?= tl_icon('warning') ?></span>
                    <span class="metric__label">Pocas unidades</span>
                    <span class="metric__value"><?= htmlspecialchars((string) $tl_bajo) ?></span>
                    <span class="metric__hint">menos de 10 en stock</span>
                </div>
            </div>

            <section class="table-card glass" aria-labelledby="inventario-title">
                <div class="table-card__head">
                    <h2 id="inventario-title">Inventario</h2>
                    <span class="catalog-count"><?= htmlspecialchars((string) count($productos)) ?> productos</span>
                </div>
                <?php if (empty($productos)): ?>
                    <?= tl_empty('box', 'Aún no tienes productos registrados.', 'Publica tu primer producto para que aparezca en el catálogo.', 'crear.php', 'Nuevo producto') ?>
                <?php else: ?>
                    <div class="table-scroll">
                        <table class="data-table data-table--stack">
                            <thead>
                                <tr>
                                    <th>Producto</th>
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
                                        <td class="num strong" data-label="Precio">$<?= htmlspecialchars(number_format((float) $p['precio'], 2)) ?></td>
                                        <td class="num" data-label="Stock"><?= htmlspecialchars((string) $p['stock']) ?></td>
                                        <td data-label="Estado">
                                            <?php if ($tl_stock === 0): ?>
                                                <span class="badge badge--danger">Agotado</span>
                                            <?php elseif ($tl_stock < 10): ?>
                                                <span class="badge badge--warn">Pocas unidades</span>
                                            <?php else: ?>
                                                <span class="badge badge--ok">En stock</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Acciones">
                                            <div class="row-actions">
                                                <a class="icon-btn icon-btn--sm" href="editar.php?id=<?= htmlspecialchars((string) $p['id']) ?>" aria-label="Editar <?= htmlspecialchars($p['nombre']) ?>" title="Editar"><?= tl_icon('edit') ?></a>
                                                <form method="POST" action="eliminar.php" data-confirm="¿Seguro que deseas eliminar este producto?">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id" value="<?= htmlspecialchars((string) $p['id']) ?>">
                                                    <button class="icon-btn icon-btn--sm icon-btn--danger" type="submit" aria-label="Eliminar <?= htmlspecialchars($p['nombre']) ?>" title="Eliminar"><?= tl_icon('trash') ?></button>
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
