<?php
require_once __DIR__ . '/../../src/auth.php';

require_role('administrador');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de administrador - Tienda Lab</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <h2>Panel de administrador</h2>
    <p>Hola, <?= htmlspecialchars($_SESSION['nombre']) ?></p>
    <ul>
        <li><a href="productos.php">Productos</a></li>
        <li><a href="usuarios.php">Usuarios</a></li>
    </ul>
    <p>
        <a href="/">Catálogo</a>
        | <a href="/logout.php">Cerrar sesión</a>
    </p>
</body>
</html>
