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
    <title>Panel de vendedor - Tienda Lab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <main class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Panel de vendedor</span>
                <h1>Mis productos</h1>
            </div>
            <a class="btn btn-primary" href="crear.php">Nuevo producto</a>
        </div>
        <?php if ($ok): ?>
            <p class="alert alert-ok" role="status"><?= htmlspecialchars($ok) ?></p>
        <?php endif; ?>

        <?php if (empty($productos)): ?>
            <p class="empty">Aún no tienes productos registrados.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Imagen</th>
                            <th>Nombre</th>
                            <th class="num">Precio</th>
                            <th class="num">Stock</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($productos as $p): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($p['imagen'])): ?>
                                        <img src="/uploads/<?= htmlspecialchars(rawurlencode($p['imagen'])) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>" width="80">
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($p['nombre']) ?></td>
                                <td class="num">$<?= htmlspecialchars(number_format((float) $p['precio'], 2)) ?></td>
                                <td class="num"><?= htmlspecialchars((string) $p['stock']) ?></td>
                                <td>
                                    <div class="actions">
                                        <a class="btn btn-secondary btn-sm" href="editar.php?id=<?= htmlspecialchars((string) $p['id']) ?>">Editar</a>
                                        <form method="POST" action="eliminar.php" onsubmit="return confirm('¿Seguro que deseas eliminar este producto?');">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars((string) $p['id']) ?>">
                                            <button class="btn btn-danger btn-sm" type="submit">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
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
