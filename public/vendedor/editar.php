<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/upload.php';

require_role('vendedor');

$vendedor_id = current_user_id();
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

$producto = null;
if ($id !== false) {
    $db = get_db_connection();

    // Solo se carga si el producto es del vendedor en sesión y sigue activo
    $stmt = $db->prepare("SELECT id, nombre, descripcion, precio, stock, imagen FROM productos WHERE id = ? AND vendedor_id = ? AND activo = 1");
    $stmt->bind_param("ii", $id, $vendedor_id);
    $stmt->execute();
    $producto = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Misma respuesta si no existe o si es de otro vendedor (no se revela cuál de los dos)
if (!$producto) {
    http_response_code(404);
    exit("Producto no encontrado.");
}

$error = '';
$nombre = $producto['nombre'];
$descripcion = $producto['descripcion'] ?? '';
$precio = $producto['precio'];
$stock = (string) $producto['stock'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Si el cuerpo supera post_max_size, PHP descarta $_POST y $_FILES por completo
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $error = "La solicitud excede el tamaño máximo permitido.";
    } else {
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $precio = trim($_POST['precio'] ?? '');
        $stock = trim($_POST['stock'] ?? '');

        // Validaciones del lado del servidor
        if ($nombre === '') {
            $error = "El nombre es obligatorio.";
        } elseif (mb_strlen($nombre) > 150) {
            $error = "El nombre no puede superar los 150 caracteres.";
        } elseif (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $precio) || (float) $precio <= 0) {
            $error = "El precio debe ser un número mayor que 0 con hasta 2 decimales.";
        } elseif (filter_var($stock, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]) === false) {
            $error = "El stock debe ser un número entero mayor o igual a 0.";
        }
    }

    if ($error === '') {
        // La imagen es opcional: si no se sube una nueva, se conserva la actual
        $imagen_nueva = null;
        try {
            $imagen_nueva = guardar_imagen_producto($_FILES['imagen'] ?? []);
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }

    if ($error === '') {
        $imagen = $imagen_nueva ?? $producto['imagen'];
        $stock_int = (int) $stock;
        $descripcion_db = $descripcion !== '' ? $descripcion : null;

        try {
            // El UPDATE también filtra por vendedor_id
            $stmt = $db->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, stock = ?, imagen = ? WHERE id = ? AND vendedor_id = ? AND activo = 1");
            $stmt->bind_param("sssisii", $nombre, $descripcion_db, $precio, $stock_int, $imagen, $id, $vendedor_id);
            $stmt->execute();
            $stmt->close();

            // Borrar del disco la imagen anterior solo después de guardar la nueva en la base
            if ($imagen_nueva !== null && !empty($producto['imagen'])) {
                $ruta_vieja = __DIR__ . '/../uploads/' . basename($producto['imagen']);
                if (is_file($ruta_vieja)) {
                    unlink($ruta_vieja);
                }
            }

            header("Location: index.php?ok=editado");
            exit;
        } catch (mysqli_sql_exception $e) {
            if ($imagen_nueva !== null) {
                @unlink(__DIR__ . '/../uploads/' . $imagen_nueva);
            }
            error_log("Fallo al editar producto: " . $e->getMessage());
            $error = "No se pudo actualizar el producto. Inténtalo de nuevo.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar producto - Tienda Lab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <main class="container container--form">
        <div class="page-head">
            <div>
                <span class="eyebrow">Panel de vendedor</span>
                <h1>Editar producto</h1>
            </div>
        </div>
        <nav class="subnav" aria-label="Vendedor">
            <a href="index.php">Mis productos</a>
        </nav>
        <section class="panel">
            <?php if ($error): ?>
                <p class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            <form class="form" method="POST" action="editar.php?id=<?= htmlspecialchars((string) $id) ?>" enctype="multipart/form-data">
                <label>Nombre <input type="text" name="nombre" maxlength="150" value="<?= htmlspecialchars($nombre) ?>" required></label>
                <label>Descripción <textarea name="descripcion" rows="4" cols="50"><?= htmlspecialchars($descripcion) ?></textarea></label>
                <label>Precio <input type="number" name="precio" step="0.01" min="0.01" value="<?= htmlspecialchars($precio) ?>" required></label>
                <label>Stock <input type="number" name="stock" step="1" min="0" value="<?= htmlspecialchars($stock) ?>" required></label>
                <?php if (!empty($producto['imagen'])): ?>
                    <p class="current-image">Imagen actual:
                        <img src="/uploads/<?= htmlspecialchars(rawurlencode($producto['imagen'])) ?>" alt="<?= htmlspecialchars($producto['nombre']) ?>" width="120">
                    </p>
                <?php endif; ?>
                <label>Nueva imagen <span class="hint">Opcional; JPG, PNG o WEBP, máx. 2 MB.</span> <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp"></label>
                <button class="btn btn-primary" type="submit">Guardar cambios</button>
            </form>
        </section>
    </main>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
