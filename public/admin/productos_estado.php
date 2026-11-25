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

$db = get_db_connection();

// Borrado suave: detalle_factura referencia a productos, por eso no se usa DELETE
$stmt = $db->prepare("UPDATE productos SET activo = ? WHERE id = ?");
$stmt->bind_param("ii", $activo, $id);
$stmt->execute();
$stmt->close();

header("Location: productos.php?ok=" . ($activo ? 'activado' : 'desactivado'));
exit;
