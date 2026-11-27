<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';

require_role('administrador');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header("Allow: POST");
    exit("Método no permitido.");
}

require_csrf();

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$activo = filter_var($_POST['activo'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1]]);

if ($id === false || $activo === false) {
    http_response_code(400);
    exit("Solicitud no válida.");
}

// El admin no puede desactivarse a sí mismo
if ($id === current_user_id() && $activo === 0) {
    header("Location: usuarios.php?error=propio");
    exit;
}

$db = get_db_connection();

// No se borran filas: facturas y productos referencian a usuarios
$stmt = $db->prepare("UPDATE usuarios SET activo = ? WHERE id = ?");
$stmt->bind_param("ii", $activo, $id);
$stmt->execute();
$stmt->close();

header("Location: usuarios.php?ok=" . ($activo ? 'activado' : 'desactivado'));
exit;
