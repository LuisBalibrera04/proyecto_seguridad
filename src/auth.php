<?php
// src/auth.php
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict'
]);

function is_logged_in() {
    return isset($_SESSION['usuario_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header("Location: /login.php");
        exit;
    }

    // Revalidar en cada petición: el admin pudo desactivar al usuario o cambiarle el rol
    require_once __DIR__ . '/db.php';
    $db = get_db_connection();
    $usuario_id = (int) $_SESSION['usuario_id'];

    $stmt = $db->prepare("SELECT rol, activo FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $usuario = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$usuario || (int) $usuario['activo'] === 0) {
        logout();
    }

    $_SESSION['rol'] = $usuario['rol'];
}

function logout() {
    session_unset();
    session_destroy();
    header("Location: /login.php");
    exit;
}

function require_role(string ...$roles): void {
    require_login();
    if (!in_array($_SESSION['rol'] ?? null, $roles, true)) {
        http_response_code(403);
        exit("Acceso denegado: no tienes permiso para ver esta página.");
    }
}

function current_user_id(): ?int {
    return isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : null;
}
