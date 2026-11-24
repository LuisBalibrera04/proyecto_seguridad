<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/db.php';

if (is_logged_in()) {
    header("Location: /");
    exit;
}

$error = '';
$nombre = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if (rate_limit_superado('register', 5, 600)) {
        http_response_code(429);
        $error = "Demasiadas solicitudes de registro. Espera unos minutos e inténtalo de nuevo.";
    } else {
        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        // Validaciones del lado del servidor
        if ($nombre === '') {
            $error = "El nombre es obligatorio.";
        } elseif (mb_strlen($nombre) > 100) {
            $error = "El nombre no puede superar los 100 caracteres.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "El correo electrónico no es válido.";
        } elseif (mb_strlen($email) > 150) {
            $error = "El correo no puede superar los 150 caracteres.";
        } else {
            $error_pwd = validar_password($password);
            if ($error_pwd !== null) {
                $error = $error_pwd;
            } elseif ($password !== $password_confirm) {
                $error = "Las contraseñas no coinciden.";
            }
        }

        if ($error === '') {
            rate_limit_registrar('register', 600);
            $db = get_db_connection();

            // El hash se calcula siempre para mantener un tiempo constante y evitar enumeración de correos
            $rol = 'comprador';
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Prevención de SQLi con sentencias preparadas
            $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $existe = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$existe) {
                try {
                    $stmt = $db->prepare("INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("ssss", $nombre, $email, $password_hash, $rol);
                    $stmt->execute();
                    $stmt->close();
                } catch (mysqli_sql_exception $e) {
                    // 1062 = clave duplicada en registro simultáneo: no se revela si el correo existe
                    if ($e->getCode() !== 1062) {
                        error_log("Fallo al registrar usuario: " . $e->getMessage());
                        $error = "No se pudo completar el registro. Inténtalo de nuevo.";
                    }
                }
            }

            if ($error === '') {
                header("Location: /login.php?registrado=1");
                exit;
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
    <title>Registro - TechStore SV</title>
    <script src="/assets/js/theme-init.js"></script>
    <link rel="preload" href="/assets/fonts/inter-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body class="page-auth">
    <?php require __DIR__ . '/../src/partials/header.php'; ?>
    <main id="contenido" class="auth">
        <section class="auth-art glass" aria-labelledby="auth-art-title">
            <div>
                <span class="eyebrow">TechStore SV</span>
                <h1 id="auth-art-title">Tu tienda, <span class="text-gradient">siempre conectada</span></h1>
                <p>Compra componentes, sigue tus pedidos y gestiona tu catálogo desde un solo lugar.</p>
            </div>
            <?php require __DIR__ . '/../src/partials/circuit.php'; ?>
            <ul class="auth-list">
                <li><?= tl_icon('truck') ?> Envío a todo el país</li>
                <li><?= tl_icon('shield') ?> Garantía de 12 meses</li>
                <li><?= tl_icon('headset') ?> Soporte técnico para tus proyectos</li>
            </ul>
        </section>
        <section class="auth-card glass" aria-labelledby="register-title">
            <h2 id="register-title">Crear Cuenta</h2>
            <p class="auth-card__lead">Regístrate como comprador en menos de un minuto.</p>
            <div class="toast-region">
                <?php if ($error): ?>
                    <?= tl_toast('error', $error) ?>
                <?php endif; ?>
            </div>
            <form class="form" method="POST" action="/register.php">
                <?= csrf_field() ?>
                <div class="field">
                    <label class="field__label" for="reg-nombre">Nombre</label>
                    <div class="input-wrap">
                        <?= tl_icon('user') ?>
                        <input id="reg-nombre" type="text" name="nombre" maxlength="100" value="<?= htmlspecialchars($nombre) ?>" autocomplete="name" required>
                    </div>
                </div>
                <div class="field">
                    <label class="field__label" for="reg-email">Email</label>
                    <div class="input-wrap">
                        <?= tl_icon('mail') ?>
                        <input id="reg-email" type="email" name="email" maxlength="150" value="<?= htmlspecialchars($email) ?>" autocomplete="email" placeholder="tu@correo.com" required>
                    </div>
                </div>
                <div class="field">
                    <label class="field__label" for="reg-password">Contraseña</label>
                    <div class="input-wrap input-wrap--action">
                        <?= tl_icon('lock') ?>
                        <input id="reg-password" type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="reg-password-hint" required>
                        <button class="input-action" type="button" data-toggle-password aria-controls="reg-password" aria-pressed="false" aria-label="Mostrar contraseña" hidden>
                            <?= tl_icon('eye', 'icon icon-show') ?><?= tl_icon('eye-off', 'icon icon-hide') ?>
                        </button>
                    </div>
                    <p class="field__hint" id="reg-password-hint">De 8 a 72 caracteres, con mayúsculas, minúsculas y números.</p>
                </div>
                <div class="field">
                    <label class="field__label" for="reg-password2">Confirmar contraseña</label>
                    <div class="input-wrap input-wrap--action">
                        <?= tl_icon('lock') ?>
                        <input id="reg-password2" type="password" name="password_confirm" minlength="8" maxlength="72" autocomplete="new-password" required>
                        <button class="input-action" type="button" data-toggle-password aria-controls="reg-password2" aria-pressed="false" aria-label="Mostrar contraseña" hidden>
                            <?= tl_icon('eye', 'icon icon-show') ?><?= tl_icon('eye-off', 'icon icon-hide') ?>
                        </button>
                    </div>
                </div>
                <button class="btn btn-primary btn-lg btn-block btn-glow" type="submit">Registrarse <?= tl_icon('arrow') ?></button>
            </form>
            <p class="auth-card__foot">¿Ya tienes cuenta? <a href="/login.php">Inicia sesión</a></p>
        </section>
    </main>
    <?php require __DIR__ . '/../src/partials/footer.php'; ?>
</body>
</html>
