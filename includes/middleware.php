<?php
/**
 * STOCK SYSTEM - MIDDLEWARE DE AUTENTICACIÓN
 * includes/middleware.php
 * 
 * Verifica que el usuario esté autenticado y tiene permisos
 */

function verificarAutenticacion() {
    if (!isset($_SESSION['id_usuario'])) {
        header('Location: login.php');
        exit;
    }
}

function verificarRol($rolesPermitidos) {
    verificarAutenticacion();
    
    if (!in_array($_SESSION['rol'], $rolesPermitidos)) {
        die('No tienes permiso para acceder a este recurso');
    }
}

function obtenerUsuarioActual() {
    return [
        'id' => $_SESSION['id_usuario'],
        'nombre' => $_SESSION['nombre'],
        'apellido' => $_SESSION['apellido'],
        'email' => $_SESSION['email'],
        'rol' => $_SESSION['rol'],
        'curso_division' => $_SESSION['curso_division'] ?? null
    ];
}

function esAdmin() {
    return $_SESSION['rol'] === 'administrador';
}

function esProfesor() {
    return $_SESSION['rol'] === 'profesor';
}

function esAlumno() {
    return $_SESSION['rol'] === 'alumno';
}

function obtenerNombreCompleto() {
    return $_SESSION['nombre'] . ' ' . $_SESSION['apellido'];
}

?>
