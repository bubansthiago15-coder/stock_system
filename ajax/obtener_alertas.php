<?php
/**
 * STOCK SYSTEM - AJAX: OBTENER ALERTAS
 * ajax/obtener_alertas.php
 * 
 * Retorna alertas no leídas en JSON
 */

require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/middleware.php';

header('Content-Type: application/json');

verificarAutenticacion();

$id_usuario = $_SESSION['id_usuario'];

// Obtener alertas no leídas
$stmt = $pdo->prepare("
    SELECT COUNT(*) as count FROM alerta 
    WHERE id_usuario = ? AND leida = 0
");
$stmt->execute([$id_usuario]);
$resultado = $stmt->fetch();

// Obtener últimas alertas
$stmt = $pdo->prepare("
    SELECT id_alerta, tipo_alerta, mensaje, fecha_generacion 
    FROM alerta 
    WHERE id_usuario = ? 
    ORDER BY fecha_generacion DESC 
    LIMIT 10
");
$stmt->execute([$id_usuario]);
$alertas = $stmt->fetchAll();

echo json_encode([
    'count' => $resultado['count'],
    'alertas' => $alertas
]);
?>
