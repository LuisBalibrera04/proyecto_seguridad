<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/db.php';

if (is_logged_in()) {
    header("Location: /");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $db = get_db_connection();

    // Prevención de SQLi con sentencias preparadas
    $stmt = $db->prepare("SELECT id, nombre, password_hash, rol FROM usuarios WHERE email = ? AND activo = 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // Nota: Soporta contraseñas en texto plano (común en labs) o encriptadas con password_hash
        if (password_verify($password, $row['password_hash'])) {
            session_regenerate_id(true); // Prevenir Session Fixation
            $_SESSION['usuario_id'] = $row['id'];
            $_SESSION['nombre'] = $row['nombre'];
            $_SESSION['rol'] = $row['rol'];

            header("Location: /");
            exit;
        } else {
            $error = "Credenciales incorrectas.";
        }
    } else {
        $error = "Credenciales incorrectas.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark light">
    <title>Login - Tienda Lab</title>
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
                <span class="eyebrow">Tienda Lab</span>
                <h1 id="auth-art-title">Tu laboratorio, <span class="text-gradient">siempre conectado</span></h1>
                <p>Compra componentes, sigue tus pedidos y gestiona tu catálogo desde un solo lugar.</p>
            </div>
            <?php require __DIR__ . '/../src/partials/circuit.php'; ?>
            <ul class="auth-list">
                <li><?= tl_icon('truck') ?> Envío a todo el país</li>
                <li><?= tl_icon('shield') ?> Garantía de 12 meses</li>
                <li><?= tl_icon('headset') ?> Soporte técnico para tus proyectos</li>
            </ul>
        </section>
        <section class="auth-card glass" aria-labelledby="login-title">
            <h2 id="login-title">Iniciar Sesión</h2>
            <p class="auth-card__lead">Bienvenido de nuevo. Ingresa tus datos para continuar.</p>
            <div class="toast-region">
                <?php if (isset($_GET['registrado'])): ?>
                    <?= tl_toast('ok', 'Cuenta creada. Ya puedes iniciar sesión.') ?>
                <?php endif; ?>
                <?php if ($error): ?>
                    <?= tl_toast('error', $error) ?>
                <?php endif; ?>
            </div>
            <form class="form" method="POST" action="/login.php">
                <div class="field">
                    <label class="field__label" for="login-email">Email</label>
                    <div class="input-wrap">
                        <?= tl_icon('mail') ?>
                        <input id="login-email" type="email" name="email" autocomplete="email" placeholder="tu@correo.com" required>
                    </div>
                </div>
                <div class="field">
                    <label class="field__label" for="login-password">Contraseña</label>
                    <div class="input-wrap input-wrap--action">
                        <?= tl_icon('lock') ?>
                        <input id="login-password" type="password" name="password" autocomplete="current-password" required>
                        <button class="input-action" type="button" data-toggle-password aria-controls="login-password" aria-pressed="false" aria-label="Mostrar contraseña" hidden>
                            <?= tl_icon('eye', 'icon icon-show') ?><?= tl_icon('eye-off', 'icon icon-hide') ?>
                        </button>
                    </div>
                </div>
                <button class="btn btn-primary btn-lg btn-block btn-glow" type="submit">Entrar <?= tl_icon('arrow') ?></button>
            </form>
            <p class="auth-card__foot">¿No tienes cuenta? <a href="/register.php">Regístrate</a></p>
        </section>
    </main>
    <?php require __DIR__ . '/../src/partials/footer.php'; ?>
</body>
</html>
