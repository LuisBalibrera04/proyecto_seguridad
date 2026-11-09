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
    <title>Productos - Administración - Tienda Lab</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <h2>Productos</h2>
    <p>
        <a href="index.php">Panel</a>
        | <a href="usuarios.php">Usuarios</a>
        | <a href="/">Catálogo</a>
        | <a href="/logout.php">Cerrar sesión</a>
    </p>
    <?php if ($ok): ?>
        <p style="color: green;"><strong><?= htmlspecialchars($ok) ?></strong></p>
    <?php endif; ?>
    <p><a href="productos_crear.php">Nuevo producto</a></p>

    <?php if (empty($productos)): ?>
        <p>No hay productos registrados.</p>
    <?php else: ?>
        <table border="1" cellpadding="5">
            <tr>
                <th>ID</th>
                <th>Imagen</th>
                <th>Nombre</th>
                <th>Vendedor</th>
                <th>Precio</th>
                <th>Stock</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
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
                    <td>$<?= htmlspecialchars(number_format((float) $p['precio'], 2)) ?></td>
                    <td><?= htmlspecialchars((string) $p['stock']) ?></td>
                    <td><?= $p['activo'] ? 'Activo' : 'Inactivo' ?></td>
                    <td>
                        <a href="productos_editar.php?id=<?= htmlspecialchars((string) $p['id']) ?>">Editar</a>
                        <form method="POST" action="productos_estado.php">
                            <input type="hidden" name="id" value="<?= htmlspecialchars((string) $p['id']) ?>">
                            <input type="hidden" name="activo" value="<?= $p['activo'] ? '0' : '1' ?>">
                            <button type="submit"><?= $p['activo'] ? 'Desactivar' : 'Activar' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
