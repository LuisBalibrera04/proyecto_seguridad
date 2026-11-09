<?php
require_once __DIR__ . '/../../src/auth.php';

require_role('administrador');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel de administrador - Tienda Lab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <main class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Administración</span>
                <h1>Panel de administrador</h1>
                <p class="muted">Hola, <?= htmlspecialchars($_SESSION['nombre']) ?></p>
            </div>
        </div>
        <ul class="tiles">
            <li><a class="tile" href="productos.php"><strong>Productos</strong><span>Alta, edición y estado del catálogo.</span></a></li>
            <li><a class="tile" href="usuarios.php"><strong>Usuarios</strong><span>Cuentas, roles y acceso.</span></a></li>
        </ul>
    </main>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
