php
<?php
require_once __DIR__ . '/../src/db.php';

$db = get_db_connection();
$result = $db->query("SELECT id, nombre, email, rol FROM usuarios");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tienda Lab - SED</title>
</head>
<body>
    <h1>Tienda Lab - SED</h1>
    <p>Estado de la base de datos: <strong>Conectada con éxito</strong></p>
    <h2>Usuarios cargados en el Seed:</h2>
    <ul>
        <?php while ($row = $result->fetch_assoc()): ?>
            <li><?= htmlspecialchars($row['nombre']) ?> (<?= htmlspecialchars($row['rol']) ?>) - <?= htmlspecialchars($row['email']) ?></li>
        <?php endwhile; ?>
    </ul>
</body>
</html>