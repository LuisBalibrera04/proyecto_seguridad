<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/db.php';

require_role('vendedor');

// Solo se acepta POST para que un enlace o una imagen no puedan disparar la eliminación
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header("Allow: POST");
    exit("Método no permitido.");
}

require_csrf();

$vendedor_id = current_user_id();
$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false) {
    http_response_code(404);
    exit("Producto no encontrado.");
}

$db = get_db_connection();

// Borrado lógico: detalle_factura referencia a productos, por eso no se usa DELETE
$stmt = $db->prepare("UPDATE productos SET activo = 0 WHERE id = ? AND vendedor_id = ?");
$stmt->bind_param("ii", $id, $vendedor_id);
$stmt->execute();
$stmt->close();

header("Location: index.php?ok=eliminado");
exit;
