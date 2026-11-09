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
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $rol = $_POST['rol'] ?? '';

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
    } elseif (!in_array($rol, $roles, true)) {
        $error = "Selecciona un rol válido.";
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
    <title>Nuevo usuario - Administración - Tienda Lab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../../src/partials/header.php'; ?>
    <main class="container container--form">
        <div class="page-head">
            <div>
                <span class="eyebrow">Administración</span>
                <h1>Nuevo usuario</h1>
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
            <form class="form" method="POST" action="usuarios_crear.php">
                <label>Nombre <input type="text" name="nombre" maxlength="100" value="<?= htmlspecialchars($nombre) ?>" required></label>
                <label>Email <input type="email" name="email" maxlength="150" value="<?= htmlspecialchars($email) ?>" required></label>
                <label>Contraseña <span class="hint">Mínimo 8 caracteres.</span> <input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
                <label>Rol
                    <select name="rol" required>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= htmlspecialchars($r) ?>"<?= $r === $rol ? ' selected' : '' ?>><?= htmlspecialchars($r) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="btn btn-primary" type="submit">Crear usuario</button>
            </form>
        </section>
    </main>
    <?php require __DIR__ . '/../../src/partials/footer.php'; ?>
</body>
</html>
