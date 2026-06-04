<?php
/**
 * STOCK SYSTEM - AJAX: OBTENER COMPONENTES
 * ajax/obtener_componentes.php
 * 
 * Retorna componentes disponibles en JSON
 */

require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/middleware.php';
require_once dirname(__DIR__) . '/models/componentes_modelo.php';

header('Content-Type: application/json');

verificarAutenticacion();

$modelo = new ComponentesModelo();

$filtros = [];

// Aplicar filtros si existen
if (isset($_GET['tipo_propietario'])) {
    $filtros['tipo_propietario'] = $_GET['tipo_propietario'];
}

if (isset($_GET['estado'])) {
    $filtros['estado'] = $_GET['estado'];
}

if (isset($_GET['disponibles'])) {
    $componentes = $modelo->obtenerDisponibles($_GET['visibilidad'] ?? 'publico');
} else {
    $componentes = $modelo->obtenerTodos($filtros);
}

echo json_encode([
    'exito' => true,
    'componentes' => $componentes,
    'total' => count($componentes)
]);
?>
