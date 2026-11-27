<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';

require_role('comprador');

// Carrito en sesión: [producto_id => cantidad]
if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$db = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $accion = $_POST['accion'] ?? '';
    $producto_id = filter_var($_POST['producto_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $cantidad = filter_var($_POST['cantidad'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $destino = 'carrito.php';
    $flash = null;

    if ($accion === 'agregar' || $accion === 'actualizar') {
        if ($producto_id === false) {
            $flash = ['tipo' => 'error', 'msg' => 'Producto no válido.'];
        } elseif ($cantidad === false) {
            $flash = ['tipo' => 'error', 'msg' => 'La cantidad debe ser un número entero mayor o igual a 1.'];
        } else {
            // El producto y su vendedor deben existir y estar activos; el stock se toma de la base
            $stmt = $db->prepare("SELECT p.nombre, p.stock FROM productos p JOIN usuarios u ON u.id = p.vendedor_id WHERE p.id = ? AND p.activo = 1 AND u.activo = 1");
            $stmt->bind_param("i", $producto_id);
            $stmt->execute();
            $producto = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$producto) {
                $flash = ['tipo' => 'error', 'msg' => 'El producto no está disponible.'];
            } else {
                $actual = $_SESSION['carrito'][$producto_id] ?? 0;
                $nueva = $accion === 'agregar' ? $actual + $cantidad : $cantidad;

                if ($nueva > (int) $producto['stock']) {
                    $flash = ['tipo' => 'error', 'msg' => 'Solo hay ' . $producto['stock'] . ' unidades disponibles de "' . $producto['nombre'] . '" (tienes ' . $actual . ' en el carrito).'];
                } else {
                    $_SESSION['carrito'][$producto_id] = $nueva;
                    $flash = ['tipo' => 'ok', 'msg' => $accion === 'agregar' ? 'Producto agregado al carrito.' : 'Cantidad actualizada.'];
                }
            }
        }
        if ($accion === 'agregar') {
            $destino = 'index.php';
        }
    } elseif ($accion === 'quitar') {
        if ($producto_id !== false) {
            unset($_SESSION['carrito'][$producto_id]);
        }
        $flash = ['tipo' => 'ok', 'msg' => 'Producto quitado del carrito.'];
    } elseif ($accion === 'vaciar') {
        $_SESSION['carrito'] = [];
        $flash = ['tipo' => 'ok', 'msg' => 'Carrito vaciado.'];
    } else {
        $flash = ['tipo' => 'error', 'msg' => 'Acción no válida.'];
    }

    // Patrón PRG: siempre se redirige después de un POST
    $_SESSION['flash'] = $flash;
    header("Location: " . $destino);
    exit;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Precio y stock actuales de la base, nunca del cliente
$items = [];
$total_centavos = 0;
$retirados = [];

$stmt = $db->prepare("SELECT p.id, p.nombre, p.precio, p.stock FROM productos p JOIN usuarios u ON u.id = p.vendedor_id WHERE p.id = ? AND p.activo = 1 AND u.activo = 1");
foreach ($_SESSION['carrito'] as $id => $cant) {
    $id = (int) $id;
    $cant = (int) $cant;
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();

    if (!$p || $cant < 1) {
        // El producto se desactivó o eliminó después de agregarlo
        unset($_SESSION['carrito'][$id]);
        $retirados[] = $id;
        continue;
    }

    $precio_centavos = (int) round((float) $p['precio'] * 100);
    $subtotal_centavos = $precio_centavos * $cant;
    $total_centavos += $subtotal_centavos;

    $items[] = [
        'id'        => $p['id'],
        'nombre'    => $p['nombre'],
        'precio'    => $precio_centavos / 100,
        'stock'     => (int) $p['stock'],
        'cantidad'  => $cant,
        'subtotal'  => $subtotal_centavos / 100,
    ];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark light">
    <title>Mi carrito - TechStore SV</title>
    <script src="/assets/js/theme-init.js"></script>
    <link rel="preload" href="/assets/fonts/inter-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body class="page-shop">
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <main id="contenido" class="container">
        <div class="toast-region">
            <?php if ($flash): ?>
                <?= tl_toast($flash['tipo'] === 'ok' ? 'ok' : 'error', $flash['msg']) ?>
            <?php endif; ?>
            <?php if ($retirados): ?>
                <?= tl_toast('error', 'Se quitaron del carrito productos que ya no están disponibles.') ?>
            <?php endif; ?>
        </div>

        <nav aria-label="Navegación del comprador">
            <ul class="breadcrumb">
                <li><a href="index.php"><?= tl_icon('arrow-left') ?> Seguir comprando</a></li>
                <li><a href="mis_facturas.php"><?= tl_icon('receipt') ?> Mis compras</a></li>
            </ul>
        </nav>

        <div class="page-head">
            <div>
                <span class="eyebrow">Comprador</span>
                <h1>Mi carrito</h1>
                <?php if (!empty($items)): ?>
                    <p><?= htmlspecialchars((string) array_sum(array_column($items, 'cantidad'))) ?> artículos listos para confirmar.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($items)): ?>
            <div class="glass">
                <?= tl_empty('cart', 'Tu carrito está vacío.', 'Explora el catálogo y agrega los componentes que necesitas para tu proyecto.', 'index.php', 'Seguir comprando') ?>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <section aria-labelledby="cart-items-title">
                    <h2 class="visually-hidden" id="cart-items-title">Productos en el carrito</h2>
                    <ul class="cart-list">
                        <?php foreach ($items as $tl_i => $item): ?>
                            <?php $tl_t = tl_producto_tipo($item['nombre']); ?>
                            <li class="cart-item glass" style="--i: <?= htmlspecialchars((string) (int) $tl_i) ?>">
                                <div class="cart-item__thumb"><?= tl_icon($tl_t['icon']) ?></div>
                                <div class="cart-item__info">
                                    <h3 class="cart-item__name"><?= htmlspecialchars($item['nombre']) ?></h3>
                                    <p class="cart-item__unit">$<?= htmlspecialchars(number_format($item['precio'], 2)) ?> c/u · <?= htmlspecialchars($tl_t['label']) ?></p>
                                    <?php if ($item['cantidad'] > $item['stock']): ?>
                                        <span class="cart-item__warn"><?= tl_icon('warning') ?> Stock insuficiente (disponibles: <?= htmlspecialchars((string) $item['stock']) ?>)</span>
                                    <?php endif; ?>
                                </div>
                                <form class="cart-item__qty" method="POST" action="carrito.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="accion" value="actualizar">
                                    <input type="hidden" name="producto_id" value="<?= htmlspecialchars((string) $item['id']) ?>">
                                    <label class="visually-hidden" for="cant-<?= htmlspecialchars((string) $item['id']) ?>">Cantidad de <?= htmlspecialchars($item['nombre']) ?></label>
                                    <div class="stepper" data-stepper>
                                        <input id="cant-<?= htmlspecialchars((string) $item['id']) ?>" type="number" name="cantidad" value="<?= htmlspecialchars((string) $item['cantidad']) ?>" min="1" max="<?= htmlspecialchars((string) $item['stock']) ?>" required>
                                    </div>
                                    <button class="btn btn-secondary btn-sm" type="submit">Actualizar</button>
                                </form>
                                <div class="cart-item__subtotal"><?= tl_price((float) $item['subtotal'], 'price price--sm') ?></div>
                                <form class="cart-item__remove" method="POST" action="carrito.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="accion" value="quitar">
                                    <input type="hidden" name="producto_id" value="<?= htmlspecialchars((string) $item['id']) ?>">
                                    <button class="icon-btn icon-btn--sm icon-btn--danger" type="submit" aria-label="Quitar <?= htmlspecialchars($item['nombre']) ?> del carrito" title="Quitar"><?= tl_icon('trash') ?></button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <form class="cart-clear" method="POST" action="carrito.php" data-confirm="¿Vaciar el carrito?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="vaciar">
                        <button class="btn btn-danger btn-sm" type="submit"><?= tl_icon('trash', 'icon icon--sm') ?> Vaciar carrito</button>
                    </form>
                </section>

                <aside class="summary glass" aria-labelledby="summary-title">
                    <h2 id="summary-title"><?= tl_icon('receipt') ?> Resumen del pedido</h2>
                    <dl class="summary__rows">
                        <div class="summary__row"><dt>Artículos</dt><dd><?= htmlspecialchars((string) array_sum(array_column($items, 'cantidad'))) ?></dd></div>
                        <div class="summary__row"><dt>Subtotal</dt><dd>$<?= htmlspecialchars(number_format($total_centavos / 100, 2)) ?></dd></div>
                        <div class="summary__row summary__row--free"><dt>Envío</dt><dd>Gratis</dd></div>
                    </dl>
                    <div class="summary__total">
                        <span>Total</span>
                        <?= tl_price($total_centavos / 100, 'price price--lg') ?>
                    </div>
                    <form method="POST" action="checkout.php">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary btn-lg btn-block btn-glow" type="submit">Confirmar compra <?= tl_icon('arrow') ?></button>
                    </form>
                    <a class="btn btn-secondary btn-block" href="index.php">Seguir comprando</a>
                    <p class="summary__secure"><?= tl_icon('shield') ?> Compra protegida · Garantía 12 meses</p>
                </aside>
            </div>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
