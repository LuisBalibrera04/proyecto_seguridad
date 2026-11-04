<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/db.php';

require_login(); // Protege la página

$db = get_db_connection();
$result = $db->query("SELECT nombre, email, rol FROM usuarios");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tienda Lab - SED</title>
</head>
<body>
    <h1>Bienvenido, <?= htmlspecialchars($_SESSION['nombre']) ?></h1>
    <p>Tu rol en el sistema es: <strong><?= htmlspecialchars($_SESSION['rol']) ?></strong></p>
    <a href="/logout.php">Cerrar Sesión</a>
    <hr>
    <h2>Usuarios registrados:</h2>
    <ul>
        <?php while ($row = $result->fetch_assoc()): ?>
            <li><?= htmlspecialchars($row['nombre']) ?> - <?= htmlspecialchars($row['email']) ?></li>
        <?php endwhile; ?>
    </ul>
</body>
</html>