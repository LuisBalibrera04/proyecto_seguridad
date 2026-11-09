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
    <title>Comprar - Tienda Lab</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <h2>Productos disponibles</h2>
    <p>
        <a href="carrito.php">Mi carrito (<?= htmlspecialchars((string) $en_carrito) ?>)</a>
        | <a href="mis_facturas.php">Mis compras</a>
        | <a href="/">Catálogo</a>
        | <a href="/logout.php">Cerrar sesión</a>
    </p>
    <?php if ($flash): ?>
        <p style="color: <?= $flash['tipo'] === 'ok' ? 'green' : 'red' ?>;"><strong><?= htmlspecialchars($flash['msg']) ?></strong></p>
    <?php endif; ?>

    <?php if (empty($productos)): ?>
        <p>No hay productos disponibles.</p>
    <?php else: ?>
        <?php foreach ($productos as $p): ?>
            <article>
                <?php if (!empty($p['imagen'])): ?>
                    <img src="/uploads/<?= htmlspecialchars(rawurlencode($p['imagen'])) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>" width="150">
                <?php endif; ?>
                <h3><?= htmlspecialchars($p['nombre']) ?></h3>
                <p><?= htmlspecialchars($p['descripcion'] ?? '') ?></p>
                <p>Precio: $<?= htmlspecialchars(number_format((float) $p['precio'], 2)) ?> | Disponibles: <?= htmlspecialchars((string) $p['stock']) ?></p>
                <form method="POST" action="carrito.php">
                    <input type="hidden" name="accion" value="agregar">
                    <input type="hidden" name="producto_id" value="<?= htmlspecialchars((string) $p['id']) ?>">
                    <label>Cantidad: <input type="number" name="cantidad" value="1" min="1" max="<?= htmlspecialchars((string) $p['stock']) ?>" required></label>
                    <button type="submit">Agregar al carrito</button>
                </form>
            </article>
            <hr>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
