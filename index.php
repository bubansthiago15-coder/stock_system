<?php

/**
 * index.php - Punto de Entrada Principal
 * 
 * Archivo raíz que maneja el enrutamiento de la aplicación
 * Redirige las solicitudes a los controladores correspondientes
 */

// Cargar configuración
require_once __DIR__ . '/config/conexion.php';

// Headers de seguridad
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\'; style-src \'self\' \'unsafe-inline\'');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Clase User helper
class User {
    public static function isAuthenticated() {
        return isset($_SESSION['id_usuario']);
    }
    
    public static function getId() {
        return $_SESSION['id_usuario'] ?? null;
    }
}

// Obtener URI solicitada
$request_uri = $_SERVER['REQUEST_URI'];
$script_name = dirname($_SERVER['SCRIPT_NAME']);
$uri = str_replace($script_name, '', $request_uri);
$uri = strtok($uri, '?');

try {
    // Rutas de autenticación
    if (preg_match('/^\/api\/auth\/(login|register|logout|current)$/', $uri, $matches)) {
        require_once APP_PATH . '/controllers/AuthController.php';
        $auth = new AuthController();
        
        switch ($matches[1]) {
            case 'login':
                $auth->login();
                break;
            case 'register':
                $auth->register();
                break;
            case 'logout':
                $auth->logout();
                break;
            case 'current':
                $auth->getCurrentUser();
                break;
        }
    }
    
    // Rutas de componentes
    elseif (preg_match('/^\/api\/componentes/', $uri)) {
        require_once APP_PATH . '/controllers/ComponenteController.php';
        $comp = new ComponenteController();
        
        if (preg_match('/^\/api\/componentes\/(\d+)$/', $uri, $matches)) {
            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                $comp->obtener($matches[1]);
            } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
                $comp->actualizar($matches[1]);
            } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
                $comp->eliminar($matches[1]);
            }
        } elseif (preg_match('/^\/api\/componentes\/(\d+)\/imagen$/', $uri, $matches)) {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $comp->subirImagen($matches[1]);
            }
        } elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && strpos($uri, '/api/componentes') === 0) {
            $comp->listar();
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($uri, '/api/componentes') === 0) {
            $comp->crear();
        }
    }
    
    // Rutas de préstamos
    elseif (preg_match('/^\/api\/prestamos/', $uri)) {
        require_once APP_PATH . '/controllers/PrestamoController.php';
        $prest = new PrestamoController();
        
        if (preg_match('/^\/api\/prestamos\/(\d+)\/devolver$/', $uri, $matches)) {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $prest->devolver($matches[1]);
            }
        } elseif (preg_match('/^\/api\/prestamos\/(\d+)$/', $uri, $matches)) {
            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                $prest->obtener($matches[1]);
            }
        } elseif (preg_match('/^\/api\/prestamos\/(\d+)\/aprobar$/', $uri, $matches)) {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $prest->aprobar($matches[1]);
            }
        } elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && strpos($uri, '/api/prestamos') === 0) {
            $prest->listar();
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($uri, '/api/prestamos') === 0) {
            $prest->crear();
        }
    }
    
    // Rutas de vistas
    elseif ($uri === '/' || $uri === '') {
        header('Location: ' . APP_URL . '/dashboard');
    } elseif ($uri === '/login') {
        require_once PUBLIC_PATH . '/login.php';
    } elseif ($uri === '/dashboard') {
        if (User::isAuthenticated()) {
            require_once VIEWS_PATH . '/dashboard.php';
        } else {
            header('Location: ' . APP_URL . '/login');
        }
    } elseif ($uri === '/componentes') {
        if (User::isAuthenticated()) {
            require_once VIEWS_PATH . '/componentes.php';
        } else {
            header('Location: ' . APP_URL . '/login');
        }
    } elseif ($uri === '/prestamos') {
        if (User::isAuthenticated()) {
            require_once VIEWS_PATH . '/prestamos.php';
        } else {
            header('Location: ' . APP_URL . '/login');
        }
    } else {
        http_response_code(404);
        require_once PUBLIC_PATH . '/404.html';
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error del servidor',
        'error' => APP_DEBUG === true ? $e->getMessage() : null
    ]);
}
?>
