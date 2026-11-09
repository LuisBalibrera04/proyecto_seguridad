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
    <title>Mi carrito - Tienda Lab</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <h2>Mi carrito</h2>
    <p>
        <a href="index.php">Seguir comprando</a>
        | <a href="mis_facturas.php">Mis compras</a>
        | <a href="/">Catálogo</a>
        | <a href="/logout.php">Cerrar sesión</a>
    </p>
    <?php if ($flash): ?>
        <p style="color: <?= $flash['tipo'] === 'ok' ? 'green' : 'red' ?>;"><strong><?= htmlspecialchars($flash['msg']) ?></strong></p>
    <?php endif; ?>
    <?php if ($retirados): ?>
        <p style="color: red;"><strong>Se quitaron del carrito productos que ya no están disponibles.</strong></p>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <p>Tu carrito está vacío.</p>
    <?php else: ?>
        <table border="1" cellpadding="5">
            <tr>
                <th>Producto</th>
                <th>Precio</th>
                <th>Cantidad</th>
                <th>Subtotal</th>
                <th></th>
            </tr>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($item['nombre']) ?>
                        <?php if ($item['cantidad'] > $item['stock']): ?>
                            <br><strong style="color: red;">Stock insuficiente (disponibles: <?= htmlspecialchars((string) $item['stock']) ?>)</strong>
                        <?php endif; ?>
                    </td>
                    <td>$<?= htmlspecialchars(number_format($item['precio'], 2)) ?></td>
                    <td>
                        <form method="POST" action="carrito.php">
                            <input type="hidden" name="accion" value="actualizar">
                            <input type="hidden" name="producto_id" value="<?= htmlspecialchars((string) $item['id']) ?>">
                            <input type="number" name="cantidad" value="<?= htmlspecialchars((string) $item['cantidad']) ?>" min="1" max="<?= htmlspecialchars((string) $item['stock']) ?>" required>
                            <button type="submit">Actualizar</button>
                        </form>
                    </td>
                    <td>$<?= htmlspecialchars(number_format($item['subtotal'], 2)) ?></td>
                    <td>
                        <form method="POST" action="carrito.php">
                            <input type="hidden" name="accion" value="quitar">
                            <input type="hidden" name="producto_id" value="<?= htmlspecialchars((string) $item['id']) ?>">
                            <button type="submit">Quitar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="3"><strong>Total</strong></td>
                <td colspan="2"><strong>$<?= htmlspecialchars(number_format($total_centavos / 100, 2)) ?></strong></td>
            </tr>
        </table>
        <br>
        <form method="POST" action="carrito.php" onsubmit="return confirm('¿Vaciar el carrito?');">
            <input type="hidden" name="accion" value="vaciar">
            <button type="submit">Vaciar carrito</button>
        </form>
        <br>
        <form method="POST" action="checkout.php">
            <button type="submit">Confirmar compra</button>
        </form>
    <?php endif; ?>
</body>
</html>
