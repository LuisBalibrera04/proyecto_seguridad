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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Usuarios - Administración - Tienda Lab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <main class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Administración</span>
                <h1>Usuarios</h1>
            </div>
            <a class="btn btn-primary" href="usuarios_crear.php">Nuevo usuario</a>
        </div>
        <nav class="subnav" aria-label="Administración">
            <a href="index.php">Panel</a>
            <a href="productos.php">Productos</a>
        </nav>
        <?php if ($ok): ?>
            <p class="alert alert-ok" role="status"><?= htmlspecialchars($ok) ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $u['id']) ?></td>
                            <td><?= htmlspecialchars($u['nombre']) ?><?= (int) $u['id'] === $yo ? ' (tú)' : '' ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><span class="badge badge-role"><?= htmlspecialchars($u['rol']) ?></span></td>
                            <td><span class="badge <?= $u['activo'] ? 'badge-ok' : 'badge-off' ?>"><?= $u['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary btn-sm" href="usuarios_editar.php?id=<?= htmlspecialchars((string) $u['id']) ?>">Editar</a>
                                    <?php if ((int) $u['id'] !== $yo): ?>
                                        <form method="POST" action="usuarios_estado.php">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars((string) $u['id']) ?>">
                                            <input type="hidden" name="activo" value="<?= $u['activo'] ? '0' : '1' ?>">
                                            <button class="btn btn-sm <?= $u['activo'] ? 'btn-danger' : 'btn-primary' ?>" type="submit"><?= $u['activo'] ? 'Desactivar' : 'Activar' ?></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
