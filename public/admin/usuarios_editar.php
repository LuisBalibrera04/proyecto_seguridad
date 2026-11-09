<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';

require_role('administrador');

$roles = ['comprador', 'vendedor', 'administrador'];

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

$db = get_db_connection();
$usuario = null;
if ($id !== false) {
    $stmt = $db->prepare("SELECT id, nombre, email, rol, activo FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $usuario = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$usuario) {
    http_response_code(404);
    exit("Usuario no encontrado.");
}

// El admin que edita su propia cuenta no puede quitarse el rol ni desactivarse
$es_propio = $id === current_user_id();

$error = '';
$nombre = $usuario['nombre'];
$email = $usuario['email'];
$rol = $usuario['rol'];
$activo = (int) $usuario['activo'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $rol = $_POST['rol'] ?? '';
    $activo = isset($_POST['activo']) ? 1 : 0;
    $password = $_POST['password'] ?? '';

    // Validaciones del lado del servidor
    if ($nombre === '') {
        $error = "El nombre es obligatorio.";
    } elseif (mb_strlen($nombre) > 100) {
        $error = "El nombre no puede superar los 100 caracteres.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El correo electrónico no es válido.";
    } elseif (mb_strlen($email) > 150) {
        $error = "El correo no puede superar los 150 caracteres.";
    } elseif (!in_array($rol, $roles, true)) {
        $error = "Selecciona un rol válido.";
    } elseif ($password !== '' && strlen($password) < 8) {
        $error = "La nueva contraseña debe tener al menos 8 caracteres.";
    } elseif ($es_propio && $rol !== 'administrador') {
        $error = "No puedes quitarte el rol de administrador.";
    } elseif ($es_propio && $activo !== 1) {
        $error = "No puedes desactivar tu propia cuenta.";
    }

    if ($error === '') {
        // El email debe ser único entre los demás usuarios
        $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ? AND id <> ?");
        $stmt->bind_param("si", $email, $id);
        $stmt->execute();
        $existe = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existe) {
            $error = "Ese correo ya está registrado.";
        }
    }

    if ($error === '') {
        try {
            if ($password !== '') {
                // La contraseña solo se cambia si se llenó el campo
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE usuarios SET nombre = ?, email = ?, rol = ?, activo = ?, password_hash = ? WHERE id = ?");
                $stmt->bind_param("sssisi", $nombre, $email, $rol, $activo, $password_hash, $id);
            } else {
                $stmt = $db->prepare("UPDATE usuarios SET nombre = ?, email = ?, rol = ?, activo = ? WHERE id = ?");
                $stmt->bind_param("sssii", $nombre, $email, $rol, $activo, $id);
            }
            $stmt->execute();
            $stmt->close();

            // Mantener coherente la sesión del admin si editó su propio nombre
            if ($es_propio) {
                $_SESSION['nombre'] = $nombre;
            }

            header("Location: usuarios.php?ok=editado");
            exit;
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $error = "Ese correo ya está registrado.";
            } else {
                error_log("Fallo al editar usuario (admin): " . $e->getMessage());
                $error = "No se pudo actualizar el usuario. Inténtalo de nuevo.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar usuario - Administración - Tienda Lab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <main class="container container--form">
        <div class="page-head">
            <div>
                <span class="eyebrow">Administración</span>
                <h1>Editar usuario #<?= htmlspecialchars((string) $id) ?></h1>
            </div>
        </div>
        <nav class="subnav" aria-label="Administración">
            <a href="usuarios.php">Usuarios</a>
            <a href="index.php">Panel</a>
        </nav>
        <section class="panel">
            <?php if ($error): ?>
                <p class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            <?php if ($es_propio): ?>
                <p class="alert alert-info">Estás editando tu propia cuenta: no puedes cambiar tu rol ni desactivarte.</p>
            <?php endif; ?>
            <form class="form" method="POST" action="usuarios_editar.php?id=<?= htmlspecialchars((string) $id) ?>">
                <label>Nombre <input type="text" name="nombre" maxlength="100" value="<?= htmlspecialchars($nombre) ?>" required></label>
                <label>Email <input type="email" name="email" maxlength="150" value="<?= htmlspecialchars($email) ?>" required></label>
                <label>Rol
                    <select name="rol" required>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= htmlspecialchars($r) ?>"<?= $r === $rol ? ' selected' : '' ?>><?= htmlspecialchars($r) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="check"><input type="checkbox" name="activo" value="1"<?= $activo ? ' checked' : '' ?>> Activo</label>
                <label>Nueva contraseña <span class="hint">Déjala vacía para no cambiarla.</span> <input type="password" name="password" minlength="8" autocomplete="new-password"></label>
                <button class="btn btn-primary" type="submit">Guardar cambios</button>
            </form>
        </section>
    </main>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
