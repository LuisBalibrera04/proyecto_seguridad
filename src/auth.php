<?php
// src/auth.php

$tl_es_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;

session_start([
    'cookie_httponly'  => true,
    'cookie_secure'    => $tl_es_https,
    'cookie_samesite'  => 'Strict',
    'use_strict_mode'  => true,
    'use_only_cookies' => true,
]);

// Hash Bcrypt (coste 12) constante para igualar tiempos de verificación cuando un correo no existe
const AUTH_DUMMY_HASH = '$2y$12$s/CQGhMoFo.f5N/QIVgf.u4398Od/9gh/rXR27GemaDXD9003Z4rK';

/**
 * Revalida una sola vez por petición que el usuario en sesión siga existiendo,
 * continúe activo y conserve la misma contraseña (invalida sesiones tras cambio de clave).
 */
function revalidate_session(): void {
    static $revalidado = false;
    if ($revalidado || !isset($_SESSION['usuario_id'])) {
        return;
    }
    $revalidado = true;

    require_once __DIR__ . '/db.php';
    $db = get_db_connection();
    $usuario_id = (int) $_SESSION['usuario_id'];

    $stmt = $db->prepare("SELECT nombre, rol, password_hash, activo FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $usuario = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $huella_actual = $usuario ? hash('sha256', (string) $usuario['password_hash']) : '';
    $huella_sesion = $_SESSION['password_ver'] ?? '';

    if (
        !$usuario
        || (int) $usuario['activo'] === 0
        || !is_string($huella_sesion)
        || $huella_sesion === ''
        || !hash_equals($huella_actual, $huella_sesion)
    ) {
        $_SESSION = [];
        session_regenerate_id(true);
        return;
    }

    $_SESSION['nombre'] = $usuario['nombre'];
    $_SESSION['rol'] = $usuario['rol'];
}

function is_logged_in(): bool {
    revalidate_session();
    return isset($_SESSION['usuario_id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header("Location: /login.php");
        exit;
    }
}

function logout(): never {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Strict',
            ]
        );
    }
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
    return is_logged_in() ? (int) $_SESSION['usuario_id'] : null;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function csrf_is_valid(): bool {
    $enviado = $_POST['csrf_token'] ?? '';
    $actual = $_SESSION['csrf_token'] ?? '';
    return is_string($enviado) && is_string($actual) && $actual !== '' && hash_equals($actual, $enviado);
}

function require_csrf(): void {
    if (!csrf_is_valid()) {
        http_response_code(403);
        exit("Solicitud rechazada: token de seguridad no válido o expirado. Recarga la página e inténtalo de nuevo.");
    }
}

/**
 * Valida la política de contraseñas (UTF-8 válido, entre 8 caracteres y 72 bytes,
 * con mayúsculas, minúsculas y dígitos). Devuelve mensaje de error o null si es válida.
 */
function validar_password(string $password): ?string {
    if (!mb_check_encoding($password, 'UTF-8')) {
        return "La contraseña contiene caracteres no válidos.";
    }
    if (mb_strlen($password, 'UTF-8') < 8) {
        return "La contraseña debe tener al menos 8 caracteres.";
    }
    if (strlen($password) > 72) {
        return "La contraseña no puede superar los 72 bytes.";
    }
    if (!preg_match('/\p{Ll}/u', $password) || !preg_match('/\p{Lu}/u', $password) || !preg_match('/\d/', $password)) {
        return "La contraseña debe incluir al menos una mayúscula, una minúscula y un número.";
    }
    return null;
}

/**
 * Verifica la contraseña actual de un usuario activo (reautenticación para acciones sensibles).
 */
function verificar_password_usuario(int $usuario_id, string $password): bool {
    if ($password === '' || strlen($password) > 72) {
        return false;
    }
    require_once __DIR__ . '/db.php';
    $db = get_db_connection();
    $stmt = $db->prepare("SELECT password_hash FROM usuarios WHERE id = ? AND activo = 1");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$fila) {
        return false;
    }
    return password_verify($password, (string) $fila['password_hash']);
}

/**
 * Control de intentos por IP mediante archivos de bloqueo temporal (defensa frente a fuerza bruta).
 */
function rate_limit_ruta(string $accion): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $hash = substr(hash('sha256', $accion . '|' . $ip), 0, 32);
    return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'tl_rl_' . $hash . '.json';
}

function rate_limit_superado(string $accion, int $max_intentos, int $ventana_segundos): bool {
    $ahora = time();
    $desde = $ahora - $ventana_segundos;
    $ruta = rate_limit_ruta($accion);

    $fp = @fopen($ruta, 'c+');
    if ($fp === false) {
        $marcas = array_values(array_filter($_SESSION['_rl'][$accion] ?? [], fn($t) => is_int($t) && $t > $desde));
        $_SESSION['_rl'][$accion] = $marcas;
        return count($marcas) >= $max_intentos;
    }

    flock($fp, LOCK_EX);
    $contenido = stream_get_contents($fp);
    $datos = is_string($contenido) && $contenido !== '' ? json_decode($contenido, true) : [];
    $marcas = is_array($datos) ? array_values(array_filter($datos, fn($t) => is_int($t) && $t > $desde)) : [];
    flock($fp, LOCK_UN);
    fclose($fp);

    return count($marcas) >= $max_intentos;
}

function rate_limit_registrar(string $accion, int $ventana_segundos): void {
    $ahora = time();
    $desde = $ahora - $ventana_segundos;
    $ruta = rate_limit_ruta($accion);

    $fp = @fopen($ruta, 'c+');
    if ($fp === false) {
        $marcas = array_values(array_filter($_SESSION['_rl'][$accion] ?? [], fn($t) => is_int($t) && $t > $desde));
        $marcas[] = $ahora;
        $_SESSION['_rl'][$accion] = $marcas;
        return;
    }

    flock($fp, LOCK_EX);
    $contenido = stream_get_contents($fp);
    $datos = is_string($contenido) && $contenido !== '' ? json_decode($contenido, true) : [];
    $marcas = is_array($datos) ? array_values(array_filter($datos, fn($t) => is_int($t) && $t > $desde)) : [];
    $marcas[] = $ahora;

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($marcas));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

function rate_limit_limpiar(string $accion): void {
    unset($_SESSION['_rl'][$accion]);
    $ruta = rate_limit_ruta($accion);
    if (is_file($ruta)) {
        @unlink($ruta);
    }
}
