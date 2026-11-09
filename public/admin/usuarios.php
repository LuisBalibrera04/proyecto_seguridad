<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';

require_role('administrador');

$mensajes = [
    'creado'      => 'Usuario creado correctamente.',
    'editado'     => 'Usuario actualizado correctamente.',
    'activado'    => 'Usuario activado.',
    'desactivado' => 'Usuario desactivado.',
];
$errores = [
    'propio' => 'No puedes desactivar tu propia cuenta.',
];
$ok = $mensajes[$_GET['ok'] ?? ''] ?? '';
$error = $errores[$_GET['error'] ?? ''] ?? '';

$yo = current_user_id();
$db = get_db_connection();

$stmt = $db->prepare("SELECT id, nombre, email, rol, activo FROM usuarios ORDER BY id");
$stmt->execute();
$usuarios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Usuarios - Administración - Tienda Lab</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <h2>Usuarios</h2>
    <p>
        <a href="index.php">Panel</a>
        | <a href="productos.php">Productos</a>
        | <a href="/">Catálogo</a>
        | <a href="/logout.php">Cerrar sesión</a>
    </p>
    <?php if ($ok): ?>
        <p style="color: green;"><strong><?= htmlspecialchars($ok) ?></strong></p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p style="color: red;"><strong><?= htmlspecialchars($error) ?></strong></p>
    <?php endif; ?>
    <p><a href="usuarios_crear.php">Nuevo usuario</a></p>

    <table border="1" cellpadding="5">
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Email</th>
            <th>Rol</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
        <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><?= htmlspecialchars((string) $u['id']) ?></td>
                <td><?= htmlspecialchars($u['nombre']) ?><?= (int) $u['id'] === $yo ? ' (tú)' : '' ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= htmlspecialchars($u['rol']) ?></td>
                <td><?= $u['activo'] ? 'Activo' : 'Inactivo' ?></td>
                <td>
                    <a href="usuarios_editar.php?id=<?= htmlspecialchars((string) $u['id']) ?>">Editar</a>
                    <?php if ((int) $u['id'] !== $yo): ?>
                        <form method="POST" action="usuarios_estado.php">
                            <input type="hidden" name="id" value="<?= htmlspecialchars((string) $u['id']) ?>">
                            <input type="hidden" name="activo" value="<?= $u['activo'] ? '0' : '1' ?>">
                            <button type="submit"><?= $u['activo'] ? 'Desactivar' : 'Activar' ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
