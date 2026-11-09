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
    } elseif (strlen($password) < 8) {
        $error = "La contraseña debe tener al menos 8 caracteres.";
    } elseif ($password !== $password_confirm) {
        $error = "Las contraseñas no coinciden.";
    }

    if ($error === '') {
        $db = get_db_connection();

        // Prevención de SQLi con sentencias preparadas
        $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $existe = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existe) {
            $error = "Ese correo ya está registrado.";
        } else {
            // El rol se fija en el código: nunca se lee de $_POST (evita escalada de privilegios)
            $rol = 'comprador';
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            try {
                $stmt = $db->prepare("INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $nombre, $email, $password_hash, $rol);
                $stmt->execute();
                $stmt->close();

                header("Location: /login.php?registrado=1");
                exit;
            } catch (mysqli_sql_exception $e) {
                // 1062 = clave duplicada (registro simultáneo con el mismo email)
                if ($e->getCode() === 1062) {
                    $error = "Ese correo ya está registrado.";
                } else {
                    error_log("Fallo al registrar usuario: " . $e->getMessage());
                    $error = "No se pudo completar el registro. Inténtalo de nuevo.";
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
    <title>Registro - Tienda Lab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../src/partials/header.php'; ?>
    <main class="container container--narrow">
        <section class="panel">
            <span class="eyebrow">Nueva cuenta</span>
            <h1>Crear Cuenta</h1>
            <?php if ($error): ?>
                <p class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            <form class="form" method="POST" action="/register.php">
                <label>Nombre <input type="text" name="nombre" maxlength="100" value="<?= htmlspecialchars($nombre) ?>" autocomplete="name" required></label>
                <label>Email <input type="email" name="email" maxlength="150" value="<?= htmlspecialchars($email) ?>" autocomplete="email" required></label>
                <label>Contraseña <span class="hint">Mínimo 8 caracteres.</span> <input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
                <label>Confirmar contraseña <input type="password" name="password_confirm" minlength="8" autocomplete="new-password" required></label>
                <button class="btn btn-primary btn-block" type="submit">Registrarse</button>
            </form>
            <p class="form-footer">¿Ya tienes cuenta? <a href="/login.php">Inicia sesión</a></p>
        </section>
    </main>
    <?php require __DIR__ . '/../src/partials/footer.php'; ?>
</body>
</html>
