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
    <meta name="color-scheme" content="dark light">
    <title>Usuarios - Administración - TechStore SV</title>
    <script src="/assets/js/theme-init.js"></script>
    <link rel="preload" href="/assets/fonts/inter-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body class="page-dash">
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <div class="dash">
        <?php $tl_activo = 'usuarios'; require __DIR__ . '/../../src/partials/sidebar.php'; ?>
        <main id="contenido" class="dash__main">
            <div class="toast-region">
                <?php if ($ok): ?>
                    <?= tl_toast('ok', $ok) ?>
                <?php endif; ?>
                <?php if ($error): ?>
                    <?= tl_toast('error', $error) ?>
                <?php endif; ?>
            </div>
            <?php
            // Métricas calculadas solo con $usuarios (ya cargado en esta página)
            $tl_por_rol = array_count_values(array_column($usuarios, 'rol'));
            $tl_activos = count(array_filter($usuarios, fn($tl_u) => (bool) $tl_u['activo']));
            ?>
            <div class="page-head">
                <div>
                    <span class="eyebrow">Administración</span>
                    <h1>Usuarios</h1>
                    <p>Cuentas registradas, roles y acceso.</p>
                </div>
                <div class="page-head__actions">
                    <a class="btn btn-primary btn-glow" href="usuarios_crear.php"><?= tl_icon('user-plus') ?> Nuevo usuario</a>
                </div>
            </div>

            <div class="metrics">
                <div class="metric glass" style="--i: 0">
                    <span class="metric__icon"><?= tl_icon('users') ?></span>
                    <span class="metric__label">Usuarios</span>
                    <span class="metric__value"><?= htmlspecialchars((string) count($usuarios)) ?></span>
                    <span class="metric__hint"><?= htmlspecialchars((string) $tl_activos) ?> activos</span>
                </div>
                <div class="metric metric--3 glass" style="--i: 1">
                    <span class="metric__icon"><?= tl_icon('cart') ?></span>
                    <span class="metric__label">Compradores</span>
                    <span class="metric__value"><?= htmlspecialchars((string) ($tl_por_rol['comprador'] ?? 0)) ?></span>
                </div>
                <div class="metric metric--2 glass" style="--i: 2">
                    <span class="metric__icon"><?= tl_icon('store') ?></span>
                    <span class="metric__label">Vendedores</span>
                    <span class="metric__value"><?= htmlspecialchars((string) ($tl_por_rol['vendedor'] ?? 0)) ?></span>
                </div>
                <div class="metric metric--4 glass" style="--i: 3">
                    <span class="metric__icon"><?= tl_icon('shield') ?></span>
                    <span class="metric__label">Administradores</span>
                    <span class="metric__value"><?= htmlspecialchars((string) ($tl_por_rol['administrador'] ?? 0)) ?></span>
                </div>
            </div>

            <section class="table-card glass" aria-labelledby="usuarios-title">
                <div class="table-card__head">
                    <h2 id="usuarios-title">Cuentas</h2>
                    <span class="catalog-count"><?= htmlspecialchars((string) count($usuarios)) ?> usuarios</span>
                </div>
                <?php if (empty($usuarios)): ?>
                    <?= tl_empty('users', 'No hay usuarios registrados.', 'Crea la primera cuenta para empezar.', 'usuarios_crear.php', 'Nuevo usuario') ?>
                <?php else: ?>
                    <div class="table-scroll">
                        <table class="data-table data-table--stack">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Usuario</th>
                                    <th>Email</th>
                                    <th>Rol</th>
                                    <th>Estado</th>
                                    <th class="num">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usuarios as $u): ?>
                                    <tr>
                                        <td class="id" data-label="ID">#<?= htmlspecialchars((string) $u['id']) ?></td>
                                        <td class="cell-main" data-label="Usuario">
                                            <div class="cell-product">
                                                <span class="thumb"><?= tl_icon('user') ?></span>
                                                <span class="strong"><?= htmlspecialchars($u['nombre']) ?><?= (int) $u['id'] === $yo ? ' (tú)' : '' ?></span>
                                            </div>
                                        </td>
                                        <td data-label="Email"><?= htmlspecialchars($u['email']) ?></td>
                                        <td data-label="Rol"><span class="badge badge--<?= htmlspecialchars($u['rol']) ?>"><?= htmlspecialchars($u['rol']) ?></span></td>
                                        <td data-label="Estado"><span class="badge <?= $u['activo'] ? 'badge--ok' : 'badge--off' ?>"><?= $u['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                                        <td data-label="Acciones">
                                            <div class="row-actions">
                                                <a class="icon-btn icon-btn--sm" href="usuarios_editar.php?id=<?= htmlspecialchars((string) $u['id']) ?>" aria-label="Editar <?= htmlspecialchars($u['nombre']) ?>" title="Editar"><?= tl_icon('edit') ?></a>
                                                <?php if ((int) $u['id'] !== $yo): ?>
                                                    <form method="POST" action="usuarios_estado.php">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="id" value="<?= htmlspecialchars((string) $u['id']) ?>">
                                                        <input type="hidden" name="activo" value="<?= $u['activo'] ? '0' : '1' ?>">
                                                        <button class="icon-btn icon-btn--sm <?= $u['activo'] ? 'icon-btn--danger' : 'icon-btn--ok' ?>" type="submit" aria-label="<?= $u['activo'] ? 'Desactivar' : 'Activar' ?> <?= htmlspecialchars($u['nombre']) ?>" title="<?= $u['activo'] ? 'Desactivar' : 'Activar' ?>"><?= tl_icon('power') ?></button>
                                                    </form>
                                                <?php endif; ?>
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
