php
<?php
// Conexión centralizada a MariaDB mediante mysqli

function get_db_connection(): mysqli {
    static $conn = null;

    if ($conn !== null) {
        return $conn;
    }

    $configPath = __DIR__ . '/../config/local.php';
    if (!file_exists($configPath)) {
        die("Error: No se encontró el archivo config/local.php. Copia config/config.example.php a config/local.php y ajusta las credenciales.");
    }

    $config = require $configPath;

    // Reportar errores de mysqli como excepciones
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $conn = new mysqli(
            $config['db']['host'],
            $config['db']['user'],
            $config['db']['pass'],
            $config['db']['name'],
            $config['db']['port']
        );
        $conn->set_charset($config['db']['charset']);
        return $conn;
    } catch (mysqli_sql_exception $e) {
        error_log("Fallo en la conexión a la base de datos: " . $e->getMessage());
        die("Error de conexión a la base de datos del laboratorio.");
    }
}