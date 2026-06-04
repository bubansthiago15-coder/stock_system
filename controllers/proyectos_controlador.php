<?php
/**
 * STOCK SYSTEM - CONTROLADOR DE PROYECTOS
 * controllers/proyectos_controlador.php
 * 
 * Maneja la gestión de proyectos estudiantiles
 */

require_once dirname(__DIR__) . '/models/proyectos_modelo.php';

class ProyectosControlador {
    
    private $modelo;
    
    public function __construct() {
        $this->modelo = new ProyectosModelo();
    }
    
    /**
     * Crear proyecto
     */
    public function crear($datos) {
        if (empty($datos['nombre'])) {
            return ['exito' => false, 'mensaje' => 'Nombre requerido'];
        }
        
        $datos['fecha_inicio'] = date('Y-m-d H:i:s');
        
        $resultado = $this->modelo->crear($datos);
        
        if ($resultado) {
            // Agregar usuario como líder
            $this->agregarIntegrante($resultado, $_SESSION['id_usuario'], 'lider');
            
            return ['exito' => true, 'mensaje' => 'Proyecto creado', 'id' => $resultado];
        }
        
        return ['exito' => false, 'mensaje' => 'Error al crear proyecto'];
    }
    
    /**
     * Obtener todos los proyectos
     */
    public function obtenerTodos($filtros = []) {
        return $this->modelo->obtenerTodos($filtros);
    }
    
    /**
     * Obtener proyecto por ID
     */
    public function obtenerPorId($id) {
        $proyecto = $this->modelo->obtenerPorId($id);
        
        if ($proyecto) {
            $proyecto['integrantes'] = $this->modelo->obtenerIntegrantes($id);
            $proyecto['materiales'] = $this->modelo->obtenerMateriales($id);
        }
        
        return $proyecto;
    }
    
    /**
     * Actualizar proyecto
     */
    public function actualizar($id, $datos) {
        return $this->modelo->actualizar($id, $datos);
    }
    
    /**
     * Agregar integrante a proyecto
     */
    public function agregarIntegrante($id_proyecto, $id_usuario, $rol = 'integrante') {
        return $this->modelo->agregarIntegrante($id_proyecto, $id_usuario, $rol);
    }
    
    /**
     * Remover integrante
     */
    public function removerIntegrante($id_proy_grupo) {
        return $this->modelo->removerIntegrante($id_proy_grupo);
    }
    
    /**
     * Agregar material a proyecto
     */
    public function agregarMaterial($id_proyecto, $tipo_item, $id_item, $cantidad) {
        return $this->modelo->agregarMaterial($id_proyecto, $tipo_item, $id_item, $cantidad);
    }
    
    /**
     * Remover material de proyecto
     */
    public function removerMaterial($id_proy_item) {
        return $this->modelo->removerMaterial($id_proy_item);
    }
    
    /**
     * Finalizar proyecto
     */
    public function finalizar($id) {
        return $this->modelo->actualizar($id, [
            'estado' => 'finalizado',
            'fecha_fin_real' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Obtener proyectos por usuario
     */
    public function obtenerPorUsuario($id_usuario) {
        return $this->modelo->obtenerPorUsuario($id_usuario);
    }
    
    /**
     * Obtener proyectos activos
     */
    public function obtenerActivos() {
        return $this->modelo->obtenerTodos(['estado' => 'en_desarrollo']);
    }
}

?>
