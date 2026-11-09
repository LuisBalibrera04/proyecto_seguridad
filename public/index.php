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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tienda Lab - Electrónicos</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../src/partials/header.php'; ?>
    <main class="container">
        <section class="hero">
            <span class="eyebrow">Catálogo</span>
            <h1>Tienda Lab - Electrónicos</h1>
            <p>Componentes, módulos y equipo para tu laboratorio.</p>
        </section>

        <?php if (is_logged_in() && isset($paneles[$_SESSION['rol']])): ?>
            <nav class="subnav" aria-label="Accesos">
                <a href="<?= htmlspecialchars($paneles[$_SESSION['rol']]) ?>">Mi panel</a>
            </nav>
        <?php endif; ?>

        <?php if (empty($productos)): ?>
            <p class="empty">No hay productos disponibles.</p>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($productos as $p): ?>
                    <article class="card">
                        <div class="card__media">
                            <?php if (!empty($p['imagen'])): ?>
                                <img src="/uploads/<?= htmlspecialchars(rawurlencode($p['imagen'])) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>" width="200">
                            <?php else: ?>
                                <span class="card__placeholder" aria-hidden="true"></span>
                            <?php endif; ?>
                        </div>
                        <div class="card__body">
                            <h2 class="card__title"><?= htmlspecialchars($p['nombre']) ?></h2>
                            <p class="card__desc"><?= htmlspecialchars($p['descripcion'] ?? '') ?></p>
                            <p class="card__meta">
                                <span class="price">$<?= htmlspecialchars(number_format((float) $p['precio'], 2)) ?></span>
                                <span class="stock">Stock: <?= htmlspecialchars((string) $p['stock']) ?></span>
                            </p>
                            <div class="card__actions">
                                <?php if (!is_logged_in()): ?>
                                    <a class="btn btn-primary" href="/login.php">Inicia sesión para comprar</a>
                                <?php elseif (($_SESSION['rol'] ?? '') === 'comprador'): ?>
                                    <a class="btn btn-primary" href="/comprador/">Comprar</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/../src/partials/footer.php'; ?>
</body>
</html>
