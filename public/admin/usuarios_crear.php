<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';

require_role('administrador');

$roles = ['comprador', 'vendedor', 'administrador'];

$error = '';
$nombre = '';
$email = '';
$rol = 'comprador';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $rol = $_POST['rol'] ?? '';
    $admin_password = $_POST['admin_password'] ?? '';

    if (rate_limit_superado('admin_reauth', 5, 300)) {
        http_response_code(429);
        $error = "Demasiados intentos fallidos de confirmación. Espera unos minutos.";
    } elseif ($nombre === '') {
        $error = "El nombre es obligatorio.";
    } elseif (mb_strlen($nombre) > 100) {
        $error = "El nombre no puede superar los 100 caracteres.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El correo electrónico no es válido.";
    } elseif (mb_strlen($email) > 150) {
        $error = "El correo no puede superar los 150 caracteres.";
    } elseif (!in_array($rol, $roles, true)) {
        $error = "Selecciona un rol válido.";
    } else {
        $error_pwd = validar_password($password);
        if ($error_pwd !== null) {
            $error = $error_pwd;
        } elseif (!verificar_password_usuario((int) current_user_id(), $admin_password)) {
            rate_limit_registrar('admin_reauth', 300);
            $error = "Tu contraseña actual de administrador no es correcta.";
        } else {
            rate_limit_limpiar('admin_reauth');
        }
    }

    if ($error === '') {
        $db = get_db_connection();

        $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $existe = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existe) {
            $error = "Ese correo ya está registrado.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            try {
                $stmt = $db->prepare("INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $nombre, $email, $password_hash, $rol);
                $stmt->execute();
                $stmt->close();

                header("Location: usuarios.php?ok=creado");
                exit;
            } catch (mysqli_sql_exception $e) {
                // 1062 = clave duplicada (alta simultánea con el mismo email)
                if ($e->getCode() === 1062) {
                    $error = "Ese correo ya está registrado.";
                } else {
                    error_log("Fallo al crear usuario (admin): " . $e->getMessage());
                    $error = "No se pudo crear el usuario. Inténtalo de nuevo.";
                }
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
    <title>Nuevo usuario - Administración - TechStore SV</title>
    <script src="/assets/js/theme-init.js"></script>
    <link rel="preload" href="/assets/fonts/inter-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body class="page-dash">
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <div class="dash">
        <?php $tl_activo = 'usuarios_crear'; require __DIR__ . '/../../src/partials/sidebar.php'; ?>
        <main id="contenido" class="dash__main">
            <div class="toast-region">
                <?php if ($error): ?>
                    <?= tl_toast('error', $error) ?>
                <?php endif; ?>
            </div>
            <div class="page-head">
                <div>
                    <span class="eyebrow">Administración</span>
                    <h1>Nuevo usuario</h1>
                    <p>Crea una cuenta y define su rol.</p>
                </div>
            </div>
            <section class="form-card glass" aria-label="Formulario de nuevo usuario">
                <form method="POST" action="usuarios_crear.php">
                    <?= csrf_field() ?>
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
                            <p>Contraseña inicial y rol del usuario.</p>
                        </div>
                        <div class="form-section__body">
                            <div class="field">
                                <label class="field__label" for="u-password">Contraseña</label>
                                <div class="input-wrap input-wrap--action">
                                    <?= tl_icon('lock') ?>
                                    <input id="u-password" type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="u-password-hint" required>
                                    <button class="input-action" type="button" data-toggle-password aria-controls="u-password" aria-pressed="false" aria-label="Mostrar contraseña" hidden>
                                        <?= tl_icon('eye', 'icon icon-show') ?><?= tl_icon('eye-off', 'icon icon-hide') ?>
                                    </button>
                                </div>
                                <p class="field__hint" id="u-password-hint">De 8 a 72 caracteres, con mayúsculas, minúsculas y números.</p>
                            </div>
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
                            <div class="field">
                                <label class="field__label" for="u-admin-password">Tu contraseña actual (confirmación)</label>
                                <div class="input-wrap input-wrap--action">
                                    <?= tl_icon('shield') ?>
                                    <input id="u-admin-password" type="password" name="admin_password" maxlength="72" autocomplete="current-password" aria-describedby="u-admin-password-hint" required>
                                    <button class="input-action" type="button" data-toggle-password aria-controls="u-admin-password" aria-pressed="false" aria-label="Mostrar contraseña" hidden>
                                        <?= tl_icon('eye', 'icon icon-show') ?><?= tl_icon('eye-off', 'icon icon-hide') ?>
                                    </button>
                                </div>
                                <p class="field__hint" id="u-admin-password-hint">Confirma tu identidad de administrador para dar de alta la cuenta.</p>
                            </div>
                        </div>
                    </div>
                    <div class="form-actions">
                        <a class="btn btn-secondary" href="usuarios.php">Cancelar</a>
                        <button class="btn btn-primary btn-glow" type="submit"><?= tl_icon('user-plus') ?> Crear usuario</button>
                    </div>
                </form>
            </section>
        </main>
    </div>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
