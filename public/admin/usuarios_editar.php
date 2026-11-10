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
    <meta name="color-scheme" content="dark light">
    <title>Editar usuario - Administración - TechStore SV</title>
    <script src="/assets/js/theme-init.js"></script>
    <link rel="preload" href="/assets/fonts/inter-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body class="page-dash">
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <div class="dash">
        <?php $tl_activo = 'usuarios'; require __DIR__ . '/../../src/partials/sidebar.php'; ?>
        <main id="contenido" class="dash__main">
            <div class="toast-region">
                <?php if ($error): ?>
                    <?= tl_toast('error', $error) ?>
                <?php endif; ?>
            </div>
            <nav aria-label="Navegación del panel">
                <ul class="breadcrumb">
                    <li><a href="usuarios.php"><?= tl_icon('arrow-left') ?> Usuarios</a></li>
                </ul>
            </nav>
            <div class="page-head">
                <div>
                    <span class="eyebrow">Administración</span>
                    <h1>Editar usuario #<?= htmlspecialchars((string) $id) ?></h1>
                    <p><?= htmlspecialchars($usuario['email']) ?></p>
                </div>
            </div>
            <?php if ($es_propio): ?>
                <p class="notice"><?= tl_icon('info') ?> Estás editando tu propia cuenta: no puedes cambiar tu rol ni desactivarte.</p>
            <?php endif; ?>
            <section class="form-card glass" aria-label="Formulario de edición de usuario">
                <form method="POST" action="usuarios_editar.php?id=<?= htmlspecialchars((string) $id) ?>">
                    <div class="form-section">
                        <div class="form-section__head">
                            <h2><?= tl_icon('user') ?> Datos de la cuenta</h2>
                            <p>Nombre visible y correo de acceso.</p>
                        </div>
                        <div class="form-section__body">
                            <div class="field">
                                <label class="field__label" for="u-nombre">Nombre</label>
                                <div class="input-wrap">
                                    <?= tl_icon('user') ?>
                                    <input id="u-nombre" type="text" name="nombre" maxlength="100" value="<?= htmlspecialchars($nombre) ?>" required>
                                </div>
                            </div>
                            <div class="field">
                                <label class="field__label" for="u-email">Email</label>
                                <div class="input-wrap">
                                    <?= tl_icon('mail') ?>
                                    <input id="u-email" type="email" name="email" maxlength="150" value="<?= htmlspecialchars($email) ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-section">
                        <div class="form-section__head">
                            <h2><?= tl_icon('lock') ?> Acceso</h2>
                            <p>Rol, estado y cambio opcional de contraseña.</p>
                        </div>
                        <div class="form-section__body">
                            <div class="field">
                                <label class="field__label" for="u-rol">Rol</label>
                                <div class="input-wrap">
                                    <?= tl_icon('shield') ?>
                                    <select id="u-rol" name="rol" required>
                                        <?php foreach ($roles as $r): ?>
                                            <option value="<?= htmlspecialchars($r) ?>"<?= $r === $rol ? ' selected' : '' ?>><?= htmlspecialchars($r) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <label class="switch"><input type="checkbox" name="activo" value="1"<?= $activo ? ' checked' : '' ?>> Activo</label>
                            <div class="field">
                                <label class="field__label" for="u-password">Nueva contraseña</label>
                                <div class="input-wrap input-wrap--action">
                                    <?= tl_icon('lock') ?>
                                    <input id="u-password" type="password" name="password" minlength="8" autocomplete="new-password" aria-describedby="u-password-hint">
                                    <button class="input-action" type="button" data-toggle-password aria-controls="u-password" aria-pressed="false" aria-label="Mostrar contraseña" hidden>
                                        <?= tl_icon('eye', 'icon icon-show') ?><?= tl_icon('eye-off', 'icon icon-hide') ?>
                                    </button>
                                </div>
                                <p class="field__hint" id="u-password-hint">Déjala vacía para no cambiarla.</p>
                            </div>
                        </div>
                    </div>
                    <div class="form-actions">
                        <a class="btn btn-secondary" href="usuarios.php">Cancelar</a>
                        <button class="btn btn-primary btn-glow" type="submit"><?= tl_icon('check') ?> Guardar cambios</button>
                    </div>
                </form>
            </section>
        </main>
    </div>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
