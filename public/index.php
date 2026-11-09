<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/db.php';

// Catálogo público: no requiere inicio de sesión

$paneles = [
    'comprador'     => '/comprador/',
    'vendedor'      => '/vendedor/',
    'administrador' => '/admin/',
];

$db = get_db_connection();
$result = $db->query(
    "SELECT nombre, descripcion, precio, stock, imagen
     FROM productos
     WHERE activo = 1 AND stock > 0
     ORDER BY nombre"
);
$productos = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tienda Lab - Electrónicos</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <header>
        <h1>Tienda Lab - Electrónicos</h1>
        <nav>
            <?php if (is_logged_in()): ?>
                <span>Hola, <?= htmlspecialchars($_SESSION['nombre']) ?></span>
                <?php if (isset($paneles[$_SESSION['rol']])): ?>
                    | <a href="<?= htmlspecialchars($paneles[$_SESSION['rol']]) ?>">Mi panel</a>
                <?php endif; ?>
                | <a href="/logout.php">Cerrar sesión</a>
            <?php else: ?>
                <a href="/login.php">Iniciar sesión</a>
                | <a href="/register.php">Registrarse</a>
            <?php endif; ?>
        </nav>
    </header>
    <hr>
    <main>
        <?php if (empty($productos)): ?>
            <p>No hay productos disponibles.</p>
        <?php else: ?>
            <?php foreach ($productos as $p): ?>
                <article>
                    <?php if (!empty($p['imagen'])): ?>
                        <img src="/uploads/<?= htmlspecialchars(rawurlencode($p['imagen'])) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>" width="200">
                    <?php endif; ?>
                    <h2><?= htmlspecialchars($p['nombre']) ?></h2>
                    <p><?= htmlspecialchars($p['descripcion'] ?? '') ?></p>
                    <p>Precio: $<?= htmlspecialchars(number_format((float) $p['precio'], 2)) ?></p>
                    <p>Stock: <?= htmlspecialchars((string) $p['stock']) ?></p>
                </article>
                <hr>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>
