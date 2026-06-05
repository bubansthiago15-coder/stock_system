<?php
/**
 * STOCK SYSTEM - CONFIGURACIÓN DE CONEXIÓN
 * conexion.php
 * 
 * Maneja la conexión segura a la base de datos MySQL usando PDO
 */

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'stock_system');

// Configuración general del sistema
define('APP_NAME', 'STOCK SYSTEM');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/stock-system');
define('APP_PATH', dirname(__DIR__));
define('PUBLIC_PATH', dirname(__DIR__));
define('VIEWS_PATH', dirname(__DIR__) . '/views');
define('CONTROLLERS_PATH', dirname(__DIR__) . '/controllers');
define('MODELS_PATH', dirname(__DIR__) . '/models');
define('TIMEZONE', 'America/Argentina/Buenos_Aires');
define('APP_DEBUG', false);

// Configuración de sesión
define('SESSION_NAME', 'stock_system_session');
define('SESSION_TIMEOUT', 3600); // 1 hora en segundos

// Configuración de seguridad
define('ENCRYPT_ALGORITHM', 'sha256');
define('TOKEN_LENGTH', 32);
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_TOKEN_LENGTH', 32);

// Directorio de subidas
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/');
define('UPLOAD_URL', APP_URL . '/uploads/');

try {
    // Crear conexión PDO
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    
    // Configurar zona horaria
    date_default_timezone_set(TIMEZONE);
    
} catch (PDOException $e) {
    die('Error de conexión a la base de datos: ' . $e->getMessage());
}

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

?>
