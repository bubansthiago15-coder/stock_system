<?php
/**
 * ENDPOINT AJAX: ELIMINAR HERRAMIENTA
 * Elimina una herramienta del usuario de forma dinámica
 */

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['exito' => false, 'mensaje' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido']);
    exit;
}

require_once(__DIR__ . '/../config/conexion.php');
require_once(__DIR__ . '/../controllers/controlador_herramientas.php');

$datos = json_decode(file_get_contents('php://input'), true);

if (!isset($datos['id_herramienta'])) {
    http_response_code(400);
    echo json_encode(['exito' => false, 'mensaje' => 'ID de herramienta no proporcionado']);
    exit;
}

$controlador = new ControladorHerramientas();
$resultado = $controlador->eliminar($datos['id_herramienta']);

echo json_encode($resultado);

?>
