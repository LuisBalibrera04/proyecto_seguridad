<?php
require_once __DIR__ . '/../../src/auth.php';

require_role('administrador');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark light">
    <title>Panel de administrador - TechStore SV</title>
    <script src="/assets/js/theme-init.js"></script>
    <link rel="preload" href="/assets/fonts/inter-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body class="page-dash">
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <div class="dash">
        <?php $tl_activo = 'resumen'; require __DIR__ . '/../../src/partials/sidebar.php'; ?>
        <main id="contenido" class="dash__main">
            <div class="page-head">
                <div>
                    <span class="eyebrow">Administración</span>
                    <h1>Panel de administrador</h1>
                    <p>Hola, <?= htmlspecialchars($_SESSION['nombre']) ?>. ¿Qué quieres gestionar hoy?</p>
                </div>
            </div>
            <ul class="tiles">
                <li>
                    <a class="tile glass" href="productos.php">
                        <span class="tile__icon"><?= tl_icon('box', 'icon icon--lg') ?></span>
                        <strong>Productos</strong>
                        <span>Alta, edición y estado del catálogo.</span>
                        <span class="tile__go">Gestionar productos <?= tl_icon('arrow', 'icon icon--sm') ?></span>
                    </a>
                </li>
                <li>
                    <a class="tile glass" href="usuarios.php">
                        <span class="tile__icon"><?= tl_icon('users', 'icon icon--lg') ?></span>
                        <strong>Usuarios</strong>
                        <span>Cuentas, roles y acceso.</span>
                        <span class="tile__go">Gestionar usuarios <?= tl_icon('arrow', 'icon icon--sm') ?></span>
                    </a>
                </li>
                <li>
                    <a class="tile glass" href="productos_crear.php">
                        <span class="tile__icon"><?= tl_icon('plus', 'icon icon--lg') ?></span>
                        <strong>Nuevo producto</strong>
                        <span>Publica un producto y asígnalo a un vendedor.</span>
                        <span class="tile__go">Crear producto <?= tl_icon('arrow', 'icon icon--sm') ?></span>
                    </a>
                </li>
                <li>
                    <a class="tile glass" href="usuarios_crear.php">
                        <span class="tile__icon"><?= tl_icon('user-plus', 'icon icon--lg') ?></span>
                        <strong>Nuevo usuario</strong>
                        <span>Da de alta compradores, vendedores o administradores.</span>
                        <span class="tile__go">Crear usuario <?= tl_icon('arrow', 'icon icon--sm') ?></span>
                    </a>
                </li>
            </ul>
        </main>
    </div>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
