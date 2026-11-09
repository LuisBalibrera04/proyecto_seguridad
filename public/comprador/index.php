<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';

require_role('comprador');

// Mensaje de una sola vez dejado por carrito.php (patrón PRG)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$en_carrito = array_sum($_SESSION['carrito'] ?? []);

$db = get_db_connection();
$stmt = $db->prepare("SELECT id, nombre, descripcion, precio, stock, imagen FROM productos WHERE activo = 1 AND stock > 0 ORDER BY nombre");
$stmt->execute();
$productos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comprar - Tienda Lab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <main class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Comprador</span>
                <h1>Productos disponibles</h1>
            </div>
        </div>
        <nav class="subnav" aria-label="Comprador">
            <a href="carrito.php">Mi carrito (<?= htmlspecialchars((string) $en_carrito) ?>)</a>
            <a href="mis_facturas.php">Mis compras</a>
        </nav>
        <?php if ($flash): ?>
            <p class="alert <?= $flash['tipo'] === 'ok' ? 'alert-ok' : 'alert-error' ?>" role="status"><?= htmlspecialchars($flash['msg']) ?></p>
        <?php endif; ?>

        <?php if (empty($productos)): ?>
            <p class="empty">No hay productos disponibles.</p>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($productos as $p): ?>
                    <article class="card">
                        <div class="card__media">
                            <?php if (!empty($p['imagen'])): ?>
                                <img src="/uploads/<?= htmlspecialchars(rawurlencode($p['imagen'])) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>" width="150">
                            <?php else: ?>
                                <span class="card__placeholder" aria-hidden="true"></span>
                            <?php endif; ?>
                        </div>
                        <div class="card__body">
                            <h2 class="card__title"><?= htmlspecialchars($p['nombre']) ?></h2>
                            <p class="card__desc"><?= htmlspecialchars($p['descripcion'] ?? '') ?></p>
                            <p class="card__meta">
                                <span class="price">$<?= htmlspecialchars(number_format((float) $p['precio'], 2)) ?></span>
                                <span class="stock">Disponibles: <?= htmlspecialchars((string) $p['stock']) ?></span>
                            </p>
                            <form class="card__actions" method="POST" action="carrito.php">
                                <input type="hidden" name="accion" value="agregar">
                                <input type="hidden" name="producto_id" value="<?= htmlspecialchars((string) $p['id']) ?>">
                                <label class="card__qty">Cantidad <input type="number" name="cantidad" value="1" min="1" max="<?= htmlspecialchars((string) $p['stock']) ?>" required></label>
                                <button class="btn btn-primary" type="submit">Agregar al carrito</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
