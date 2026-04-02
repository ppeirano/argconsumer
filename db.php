<?php
/**
 * ArgConsumer Intelligence - Conexión a Base de Datos
 * Singleton PDO para MySQL con manejo de errores
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'argconsumer');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Obtiene una conexión PDO a la base de datos
 * Usa patrón singleton para reutilizar la conexión
 */
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                'error' => true,
                'mensaje' => 'Error de conexión a la base de datos. Verificá que MySQL esté corriendo y ejecutá setup.sql.'
            ]);
            exit;
        }
    }
    return $pdo;
}
