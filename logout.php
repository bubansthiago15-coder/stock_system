<?php
/**
 * STOCK SYSTEM - CERRAR SESIÓN
 * logout.php
 */

require_once 'config/conexion.php';
require_once 'includes/middleware.php';

// Validar autenticación
verificarAutenticacion();

if (isset($_SESSION['id_usuario'])) {
    $id_usuario = $_SESSION['id_usuario'];
    
    // Registrar logout en historial
    $stmt = $pdo->prepare("
        INSERT INTO historial (id_usuario, accion, descripcion, direccion_ip)
        VALUES (?, 'logout', 'Usuario ha cerrado sesión', ?)
    ");
    $stmt->execute([$id_usuario, $_SERVER['REMOTE_ADDR']]);
}

// Destruir sesión
session_destroy();

// Redirigir a login
header('Location: ' . APP_URL . '/login');
exit;
?>
