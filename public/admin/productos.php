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
    <title>Productos - Administración - Tienda Lab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <main class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Administración</span>
                <h1>Productos</h1>
            </div>
            <a class="btn btn-primary" href="productos_crear.php">Nuevo producto</a>
        </div>
        <nav class="subnav" aria-label="Administración">
            <a href="index.php">Panel</a>
            <a href="usuarios.php">Usuarios</a>
        </nav>
        <?php if ($ok): ?>
            <p class="alert alert-ok" role="status"><?= htmlspecialchars($ok) ?></p>
        <?php endif; ?>

        <?php if (empty($productos)): ?>
            <p class="empty">No hay productos registrados.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Imagen</th>
                            <th>Nombre</th>
                            <th>Vendedor</th>
                            <th class="num">Precio</th>
                            <th class="num">Stock</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($productos as $p): ?>
                            <tr>
                                <td><?= htmlspecialchars((string) $p['id']) ?></td>
                                <td>
                                    <?php if (!empty($p['imagen'])): ?>
                                        <img src="/uploads/<?= htmlspecialchars(rawurlencode($p['imagen'])) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>" width="80">
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($p['nombre']) ?></td>
                                <td><?= htmlspecialchars($p['vendedor']) ?></td>
                                <td class="num">$<?= htmlspecialchars(number_format((float) $p['precio'], 2)) ?></td>
                                <td class="num"><?= htmlspecialchars((string) $p['stock']) ?></td>
                                <td><span class="badge <?= $p['activo'] ? 'badge-ok' : 'badge-off' ?>"><?= $p['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                                <td>
                                    <div class="actions">
                                        <a class="btn btn-secondary btn-sm" href="productos_editar.php?id=<?= htmlspecialchars((string) $p['id']) ?>">Editar</a>
                                        <form method="POST" action="productos_estado.php">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars((string) $p['id']) ?>">
                                            <input type="hidden" name="activo" value="<?= $p['activo'] ? '0' : '1' ?>">
                                            <button class="btn btn-sm <?= $p['activo'] ? 'btn-danger' : 'btn-primary' ?>" type="submit"><?= $p['activo'] ? 'Desactivar' : 'Activar' ?></button>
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
