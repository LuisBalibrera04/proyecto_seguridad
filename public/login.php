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
    <title>Login - Tienda Lab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../src/partials/header.php'; ?>
    <main class="container container--narrow">
        <section class="panel">
            <span class="eyebrow">Acceso</span>
            <h1>Iniciar Sesión</h1>
            <?php if (isset($_GET['registrado'])): ?>
                <p class="alert alert-ok">Cuenta creada. Ya puedes iniciar sesión.</p>
            <?php endif; ?>
            <?php if ($error): ?>
                <p class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            <form class="form" method="POST" action="/login.php">
                <label>Email <input type="email" name="email" autocomplete="email" required></label>
                <label>Contraseña <input type="password" name="password" autocomplete="current-password" required></label>
                <button class="btn btn-primary btn-block" type="submit">Entrar</button>
            </form>
            <p class="form-footer">¿No tienes cuenta? <a href="/register.php">Regístrate</a></p>
        </section>
    </main>
    <?php require __DIR__ . '/../src/partials/footer.php'; ?>
</body>
</html>
