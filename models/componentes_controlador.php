<?php
/**
 * STOCK SYSTEM - CONTROLADOR DE COMPONENTES
 * controllers/componentes_controlador.php
 * 
 * Maneja la lógica de gestión de componentes electrónicos
 */

require_once dirname(__DIR__) . '/models/componentes_modelo.php';

class ComponentesControlador {
    
    private $modelo;
    
    public function __construct() {
        $this->modelo = new ComponentesModelo();
    }
    
    /**
     * Crear componente
     */
    public function crear($datos) {
        // Validaciones
        if (empty($datos['nombre'])) {
            return ['exito' => false, 'mensaje' => 'Nombre requerido'];
        }
        
        // Procesar imagen si existe
        if (isset($_FILES['imagen']) && $_FILES['imagen']['size'] > 0) {
            $datos['imagen'] = $this->guardarImagen($_FILES['imagen']);
        }
        
        $datos['fecha_guardado'] = date('Y-m-d H:i:s');
        
        $resultado = $this->modelo->crear($datos);
        
        if ($resultado) {
            // Inicializar estadísticas
            $this->inicializarEstadisticas('componente', $resultado);
            return ['exito' => true, 'mensaje' => 'Componente creado', 'id' => $resultado];
        }
        
        return ['exito' => false, 'mensaje' => 'Error al crear componente'];
    }
    
    /**
     * Obtener todos los componentes
     */
    public function obtenerTodos($filtros = []) {
        return $this->modelo->obtenerTodos($filtros);
    }
    
    /**
     * Obtener componente por ID
     */
    public function obtenerPorId($id) {
        return $this->modelo->obtenerPorId($id);
    }
    
    /**
     * Actualizar componente
     */
    public function actualizar($id, $datos) {
        if (isset($_FILES['imagen']) && $_FILES['imagen']['size'] > 0) {
            $datos['imagen'] = $this->guardarImagen($_FILES['imagen']);
        }
        
        $datos['fecha_actualizacion'] = date('Y-m-d H:i:s');
        
        return $this->modelo->actualizar($id, $datos);
    }
    
    /**
     * Eliminar componente (cambiar estado)
     */
    public function eliminar($id) {
        return $this->modelo->actualizar($id, ['estado' => 'dañado']);
    }
    
    /**
     * Buscar componentes
     */
    public function buscar($termino) {
        return $this->modelo->buscar($termino);
    }
    
    /**
     * Obtener componentes disponibles
     */
    public function obtenerDisponibles($visibilidad = 'publico') {
        return $this->modelo->obtenerDisponibles($visibilidad);
    }
    
    /**
     * Reducir cantidad de componente
     */
    public function reducirCantidad($id, $cantidad) {
        return $this->modelo->reducirCantidad($id, $cantidad);
    }
    
    /**
     * Aumentar cantidad de componente
     */
    public function aumentarCantidad($id, $cantidad) {
        return $this->modelo->aumentarCantidad($id, $cantidad);
    }
    
    /**
     * Guardar imagen
     */
    private function guardarImagen($archivo) {
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0755, true);
        }
        
        $nombre = uniqid() . '_' . basename($archivo['name']);
        $ruta = UPLOAD_DIR . $nombre;
        
        if (move_uploaded_file($archivo['tmp_name'], $ruta)) {
            return $nombre;
        }
        
        return null;
    }
    
    /**
     * Inicializar estadísticas
     */
    private function inicializarEstadisticas($tipo_item, $id_item) {
        global $pdo;
        $stmt = $pdo->prepare("
            INSERT INTO estadisticas_uso (tipo_item, id_item, cantidad_prestada, cantidad_reservada, veces_utilizado)
            VALUES (?, ?, 0, 0, 0)
        ");
        return $stmt->execute([$tipo_item, $id_item]);
    }
}

?>
