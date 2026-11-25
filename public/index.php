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
    "SELECT p.nombre, p.descripcion, p.precio, p.stock, p.imagen
     FROM productos p
     JOIN usuarios u ON u.id = p.vendedor_id
     WHERE p.activo = 1 AND u.activo = 1 AND p.stock > 0
     ORDER BY p.nombre"
);
$productos = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark light">
    <title>TechStore SV - Electrónicos</title>
    <script src="/assets/js/theme-init.js"></script>
    <link rel="preload" href="/assets/fonts/inter-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body class="page-shop">
    <?php require __DIR__ . '/../src/partials/header.php'; ?>
    <?php
    // Solo presentación: conteo por categoría a partir de $productos (ya cargado)
    $tl_conteo = [];
    foreach ($productos as $tl_p) {
        $tl_cat = tl_producto_tipo($tl_p['nombre'])['cat'];
        $tl_conteo[$tl_cat] = ($tl_conteo[$tl_cat] ?? 0) + 1;
    }
    ?>
    <main id="contenido" class="container">
        <section class="hero glass" aria-labelledby="hero-title">
            <div class="hero__copy">
                <span class="eyebrow">Electrónica y componentes</span>
                <h1 class="hero__title" id="hero-title">Tecnología que <span class="text-gradient">impulsa tus proyectos</span></h1>
                <p class="hero__lead">Componentes, módulos, herramientas y accesorios seleccionados para tu tienda, tu escritorio y tu próximo prototipo.</p>
                <div class="hero__actions">
                    <a class="btn btn-primary btn-lg btn-glow" href="#catalogo">Explorar catálogo <?= tl_icon('arrow') ?></a>
                    <?php if (!is_logged_in()): ?>
                        <a class="btn btn-secondary btn-lg" href="/register.php"><?= tl_icon('user-plus') ?> Crear cuenta</a>
                    <?php elseif (($_SESSION['rol'] ?? '') === 'comprador'): ?>
                        <a class="btn btn-secondary btn-lg" href="/comprador/carrito.php"><?= tl_icon('cart') ?> Mi carrito</a>
                    <?php elseif (isset($paneles[$_SESSION['rol']])): ?>
                        <a class="btn btn-secondary btn-lg" href="<?= htmlspecialchars($paneles[$_SESSION['rol']]) ?>"><?= tl_icon('dashboard') ?> Mi panel</a>
                    <?php endif; ?>
                </div>
                <ul class="hero__stats">
                    <li><strong><?= htmlspecialchars((string) count($productos)) ?></strong><span>productos disponibles</span></li>
                    <li><strong><?= htmlspecialchars((string) count($tl_conteo)) ?></strong><span>categorías</span></li>
                    <li><strong>12</strong><span>meses de garantía</span></li>
                </ul>
            </div>
            <div class="hero__art">
                <?php require __DIR__ . '/../src/partials/circuit.php'; ?>
            </div>
        </section>

        <?php require __DIR__ . '/../src/partials/benefits.php'; ?>

        <section id="catalogo" class="catalog" data-catalog-root aria-labelledby="catalogo-title">
            <div class="catalog-head">
                <div>
                    <span class="eyebrow">Catálogo</span>
                    <h2 id="catalogo-title">Productos disponibles</h2>
                </div>
                <p class="catalog-count" data-catalog-count aria-live="polite"><?= htmlspecialchars((string) count($productos)) ?> productos</p>
            </div>

            <?php if (empty($productos)): ?>
                <div class="glass">
                    <?= tl_empty('box', 'No hay productos disponibles.', 'Vuelve pronto: estamos reponiendo el inventario.') ?>
                </div>
            <?php else: ?>
                <div class="catalog-tools glass" data-catalog-tools hidden>
                    <div class="search">
                        <?= tl_icon('search') ?>
                        <label class="visually-hidden" for="buscar">Buscar productos</label>
                        <input id="buscar" type="search" placeholder="Buscar por nombre o descripción…" autocomplete="off" data-catalog-search>
                    </div>
                    <div class="chips" role="group" aria-label="Filtrar por categoría">
                        <button class="chip" type="button" data-cat-filter="all" aria-pressed="true">Todos <span class="chip__count"><?= htmlspecialchars((string) count($productos)) ?></span></button>
                        <?php foreach (tl_categorias() as $tl_slug => $tl_label): ?>
                            <?php if (!empty($tl_conteo[$tl_slug])): ?>
                                <button class="chip" type="button" data-cat-filter="<?= htmlspecialchars($tl_slug) ?>" aria-pressed="false"><?= htmlspecialchars($tl_label) ?> <span class="chip__count"><?= htmlspecialchars((string) $tl_conteo[$tl_slug]) ?></span></button>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="product-grid">
                    <?php foreach ($productos as $tl_i => $p): ?>
                        <?php $tl_t = tl_producto_tipo($p['nombre']); $tl_stock = (int) $p['stock']; ?>
                        <article class="card" data-card data-cat="<?= htmlspecialchars($tl_t['cat']) ?>" style="--i: <?= htmlspecialchars((string) (int) $tl_i) ?>">
                            <div class="card__media">
                                <div class="card__badges">
                                    <?php if ($tl_stock === 0): ?>
                                        <span class="badge badge--danger">Agotado</span>
                                    <?php elseif ($tl_stock < 10): ?>
                                        <span class="badge badge--warn">Pocas unidades</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($p['imagen'])): ?>
                                    <img src="/uploads/<?= htmlspecialchars(rawurlencode($p['imagen'])) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>" width="200" loading="lazy">
                                <?php else: ?>
                                    <span class="card__art"><?= tl_icon($tl_t['icon']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="card__body">
                                <span class="card__cat"><?= tl_icon($tl_t['icon']) ?><?= htmlspecialchars($tl_t['label']) ?></span>
                                <h3 class="card__title"><?= htmlspecialchars($p['nombre']) ?></h3>
                                <p class="card__desc"><?= htmlspecialchars($p['descripcion'] ?? '') ?></p>
                                <div class="card__foot">
                                    <?= tl_price((float) $p['precio']) ?>
                                    <span class="card__stock<?= $tl_stock === 0 ? ' card__stock--out' : ($tl_stock < 10 ? ' card__stock--low' : '') ?>">Stock: <?= htmlspecialchars((string) $p['stock']) ?></span>
                                </div>
                                <div class="card__actions">
                                    <?php if (!is_logged_in()): ?>
                                        <a class="btn btn-primary" href="/login.php"><?= tl_icon('login') ?> Inicia sesión para comprar</a>
                                    <?php elseif (($_SESSION['rol'] ?? '') === 'comprador'): ?>
                                        <a class="btn btn-primary" href="/comprador/"><?= tl_icon('cart') ?> Comprar</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="glass" data-catalog-empty hidden>
                    <?= tl_empty('search', 'Sin resultados', 'Ningún producto coincide con tu búsqueda. Prueba con otra palabra o categoría.') ?>
                    <p class="empty-state__reset"><button class="btn btn-secondary" type="button" data-catalog-reset>Limpiar filtros</button></p>
                </div>
            <?php endif; ?>
        </section>
    </main>
    <?php require __DIR__ . '/../src/partials/footer.php'; ?>
</body>
</html>
