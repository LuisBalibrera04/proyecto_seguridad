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
            // El producto debe existir y estar activo; el stock se toma de la base
            $stmt = $db->prepare("SELECT nombre, stock FROM productos WHERE id = ? AND activo = 1");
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

$stmt = $db->prepare("SELECT id, nombre, precio, stock FROM productos WHERE id = ? AND activo = 1");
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
    <title>Mi carrito - Tienda Lab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <main class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Comprador</span>
                <h1>Mi carrito</h1>
            </div>
        </div>
        <nav class="subnav" aria-label="Comprador">
            <a href="index.php">Seguir comprando</a>
            <a href="mis_facturas.php">Mis compras</a>
        </nav>
        <?php if ($flash): ?>
            <p class="alert <?= $flash['tipo'] === 'ok' ? 'alert-ok' : 'alert-error' ?>" role="status"><?= htmlspecialchars($flash['msg']) ?></p>
        <?php endif; ?>
        <?php if ($retirados): ?>
            <p class="alert alert-error">Se quitaron del carrito productos que ya no están disponibles.</p>
        <?php endif; ?>

        <?php if (empty($items)): ?>
            <p class="empty">Tu carrito está vacío.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th class="num">Precio</th>
                            <th>Cantidad</th>
                            <th class="num">Subtotal</th>
                            <th><span class="visually-hidden">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td data-label="Producto">
                                    <?= htmlspecialchars($item['nombre']) ?>
                                    <?php if ($item['cantidad'] > $item['stock']): ?>
                                        <br><span class="text-danger">Stock insuficiente (disponibles: <?= htmlspecialchars((string) $item['stock']) ?>)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="num" data-label="Precio">$<?= htmlspecialchars(number_format($item['precio'], 2)) ?></td>
                                <td data-label="Cantidad">
                                    <form class="qty-form" method="POST" action="carrito.php">
                                        <input type="hidden" name="accion" value="actualizar">
                                        <input type="hidden" name="producto_id" value="<?= htmlspecialchars((string) $item['id']) ?>">
                                        <input type="number" name="cantidad" value="<?= htmlspecialchars((string) $item['cantidad']) ?>" min="1" max="<?= htmlspecialchars((string) $item['stock']) ?>" aria-label="Cantidad de <?= htmlspecialchars($item['nombre']) ?>" required>
                                        <button class="btn btn-secondary btn-sm" type="submit">Actualizar</button>
                                    </form>
                                </td>
                                <td class="num" data-label="Subtotal">$<?= htmlspecialchars(number_format($item['subtotal'], 2)) ?></td>
                                <td>
                                    <form method="POST" action="carrito.php">
                                        <input type="hidden" name="accion" value="quitar">
                                        <input type="hidden" name="producto_id" value="<?= htmlspecialchars((string) $item['id']) ?>">
                                        <button class="btn btn-danger btn-sm" type="submit">Quitar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td colspan="3"><strong>Total</strong></td>
                            <td class="num" colspan="2"><strong>$<?= htmlspecialchars(number_format($total_centavos / 100, 2)) ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="cart-actions">
                <form method="POST" action="carrito.php" onsubmit="return confirm('¿Vaciar el carrito?');">
                    <input type="hidden" name="accion" value="vaciar">
                    <button class="btn btn-danger" type="submit">Vaciar carrito</button>
                </form>
                <form method="POST" action="checkout.php">
                    <button class="btn btn-primary" type="submit">Confirmar compra</button>
                </form>
            </div>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
