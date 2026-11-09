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
    <title>Panel de vendedor - Tienda Lab</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <h2>Mis productos</h2>
    <p>
        <a href="/">Catálogo</a>
        | <a href="/logout.php">Cerrar sesión</a>
    </p>
    <?php if ($ok): ?>
        <p style="color: green;"><strong><?= htmlspecialchars($ok) ?></strong></p>
    <?php endif; ?>
    <p><a href="crear.php">Nuevo producto</a></p>

    <?php if (empty($productos)): ?>
        <p>Aún no tienes productos registrados.</p>
    <?php else: ?>
        <table border="1" cellpadding="5">
            <tr>
                <th>Imagen</th>
                <th>Nombre</th>
                <th>Precio</th>
                <th>Stock</th>
                <th>Acciones</th>
            </tr>
            <?php foreach ($productos as $p): ?>
                <tr>
                    <td>
                        <?php if (!empty($p['imagen'])): ?>
                            <img src="/uploads/<?= htmlspecialchars(rawurlencode($p['imagen'])) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>" width="80">
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($p['nombre']) ?></td>
                    <td>$<?= htmlspecialchars(number_format((float) $p['precio'], 2)) ?></td>
                    <td><?= htmlspecialchars((string) $p['stock']) ?></td>
                    <td>
                        <a href="editar.php?id=<?= htmlspecialchars((string) $p['id']) ?>">Editar</a>
                        <form method="POST" action="eliminar.php" onsubmit="return confirm('¿Seguro que deseas eliminar este producto?');">
                            <input type="hidden" name="id" value="<?= htmlspecialchars((string) $p['id']) ?>">
                            <button type="submit">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
