<?php
/**
 * STOCK SYSTEM - MIDDLEWARE DE AUTENTICACIÓN
 * includes/middleware.php
 * 
 * Verifica que el usuario esté autenticado y tiene permisos
 */

function verificarAutenticacion() {
    if (!isset($_SESSION['id_usuario'])) {
        header('Location: ' . APP_URL . '/login');
        exit;
    }
}

function verificarRol($rolesPermitidos) {
    verificarAutenticacion();
    
    $rol_actual = $_SESSION['rol'] ?? null;
    if (!$rol_actual || !in_array($rol_actual, $rolesPermitidos)) {
        http_response_code(403);
        die('No tienes permiso para acceder a este recurso');
    }
}

function obtenerUsuarioActual() {
    if (!isset($_SESSION['id_usuario'])) {
        return null;
    }
    
    return [
        'id' => $_SESSION['id_usuario'],
        'nombre' => $_SESSION['nombre'] ?? '',
        'apellido' => $_SESSION['apellido'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'rol' => $_SESSION['rol'] ?? '',
        'curso_division' => $_SESSION['curso_division'] ?? null
    ];
}

function esAdmin() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'administrador';
}

function esProfesor() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'profesor';
}

function esAlumno() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'alumno';
}

function obtenerNombreCompleto() {
    if (!isset($_SESSION['nombre']) || !isset($_SESSION['apellido'])) {
        return 'Usuario';
    }
    return trim($_SESSION['nombre'] . ' ' . $_SESSION['apellido']);
}

?>
