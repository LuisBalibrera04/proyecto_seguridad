<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/upload.php';

require_role('administrador');

$db = get_db_connection();

// Vendedores que pueden ser dueños de un producto
$stmt = $db->prepare("SELECT id, nombre, email FROM usuarios WHERE rol = 'vendedor' AND activo = 1 ORDER BY nombre");
$stmt->execute();
$vendedores = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$error = '';
$vendedor_id = '';
$nombre = '';
$descripcion = '';
$precio = '';
$stock = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Si el cuerpo supera post_max_size, PHP descarta $_POST y $_FILES por completo
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $error = "La solicitud excede el tamaño máximo permitido.";
    } else {
        $vendedor_id = trim($_POST['vendedor_id'] ?? '');
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $precio = trim($_POST['precio'] ?? '');
        $stock = trim($_POST['stock'] ?? '');

        $vendedor_id_int = filter_var($vendedor_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $vendedor_valido = false;
        if ($vendedor_id_int !== false) {
            // El vendedor elegido debe existir, tener rol vendedor y estar activo
            $stmt = $db->prepare("SELECT id FROM usuarios WHERE id = ? AND rol = 'vendedor' AND activo = 1");
            $stmt->bind_param("i", $vendedor_id_int);
            $stmt->execute();
            $vendedor_valido = (bool) $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }

        // Validaciones del lado del servidor
        if (!$vendedor_valido) {
            $error = "Selecciona un vendedor válido.";
        } elseif ($nombre === '') {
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
        // La imagen se procesa al final para no dejar archivos huérfanos si falla otra validación
        $imagen = null;
        try {
            $imagen = guardar_imagen_producto($_FILES['imagen'] ?? []);
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }

    if ($error === '') {
        $stock_int = (int) $stock;
        $descripcion_db = $descripcion !== '' ? $descripcion : null;

        try {
            $stmt = $db->prepare("INSERT INTO productos (vendedor_id, nombre, descripcion, precio, stock, imagen) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssis", $vendedor_id_int, $nombre, $descripcion_db, $precio, $stock_int, $imagen);
            $stmt->execute();
            $stmt->close();

            header("Location: productos.php?ok=creado");
            exit;
        } catch (mysqli_sql_exception $e) {
            if ($imagen !== null) {
                @unlink(__DIR__ . '/../uploads/' . $imagen);
            }
            error_log("Fallo al crear producto (admin): " . $e->getMessage());
            $error = "No se pudo guardar el producto. Inténtalo de nuevo.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nuevo producto - Administración - Tienda Lab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <main class="container container--form">
        <div class="page-head">
            <div>
                <span class="eyebrow">Administración</span>
                <h1>Nuevo producto</h1>
            </div>
        </div>
        <nav class="subnav" aria-label="Administración">
            <a href="productos.php">Productos</a>
            <a href="index.php">Panel</a>
        </nav>
        <section class="panel">
            <?php if ($error): ?>
                <p class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            <?php if (empty($vendedores)): ?>
                <p class="alert alert-info">No hay vendedores activos. Crea o activa un usuario con rol vendedor primero.</p>
            <?php endif; ?>
            <form class="form" method="POST" action="productos_crear.php" enctype="multipart/form-data">
                <label>Vendedor
                    <select name="vendedor_id" required>
                        <option value="">-- Selecciona --</option>
                        <?php foreach ($vendedores as $v): ?>
                            <option value="<?= htmlspecialchars((string) $v['id']) ?>"<?= (string) $v['id'] === $vendedor_id ? ' selected' : '' ?>><?= htmlspecialchars($v['nombre'] . ' (' . $v['email'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Nombre <input type="text" name="nombre" maxlength="150" value="<?= htmlspecialchars($nombre) ?>" required></label>
                <label>Descripción <textarea name="descripcion" rows="4" cols="50"><?= htmlspecialchars($descripcion) ?></textarea></label>
                <label>Precio <input type="number" name="precio" step="0.01" min="0.01" value="<?= htmlspecialchars($precio) ?>" required></label>
                <label>Stock <input type="number" name="stock" step="1" min="0" value="<?= htmlspecialchars($stock) ?>" required></label>
                <label>Imagen <span class="hint">JPG, PNG o WEBP, máx. 2 MB.</span> <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp"></label>
                <button class="btn btn-primary" type="submit">Guardar</button>
            </form>
        </section>
    </main>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
