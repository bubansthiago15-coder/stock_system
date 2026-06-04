<?php
/**
 * STOCK SYSTEM - MODELO DE PROYECTOS
 * models/proyectos_modelo.php
 * 
 * Maneja operaciones de base de datos para proyectos
 */

class ProyectosModelo {
    
    private $pdo;
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
    }
    
    /**
     * Crear proyecto
     */
    public function crear($datos) {
        $sql = "INSERT INTO proyectos (nombre, descripcion, objetivo, fecha_inicio, fecha_estimada_fin, estado, id_profesor)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->pdo->prepare($sql);
        
        if ($stmt->execute([
            $datos['nombre'],
            $datos['descripcion'] ?? null,
            $datos['objetivo'] ?? null,
            $datos['fecha_inicio'] ?? date('Y-m-d H:i:s'),
            $datos['fecha_estimada_fin'] ?? null,
            $datos['estado'] ?? 'en_desarrollo',
            $datos['id_profesor'] ?? null
        ])) {
            return $this->pdo->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Obtener proyecto por ID
     */
    public function obtenerPorId($id) {
        $sql = "SELECT * FROM proyectos WHERE id_proyecto = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Obtener todos los proyectos
     */
    public function obtenerTodos($filtros = []) {
        $sql = "SELECT p.*, u.nombre as nombre_profesor FROM proyectos p
                LEFT JOIN usuarios u ON p.id_profesor = u.id_usuario
                WHERE 1=1";
        
        $parametros = [];
        
        if (!empty($filtros['estado'])) {
            $sql .= " AND p.estado = ?";
            $parametros[] = $filtros['estado'];
        }
        
        $sql .= " ORDER BY p.fecha_inicio DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);
        return $stmt->fetchAll();
    }
    
    /**
     * Actualizar proyecto
     */
    public function actualizar($id, $datos) {
        $sets = [];
        $valores = [];
        
        foreach ($datos as $campo => $valor) {
            $sets[] = "$campo = ?";
            $valores[] = $valor;
        }
        
        $valores[] = $id;
        $sql = "UPDATE proyectos SET " . implode(', ', $sets) . " WHERE id_proyecto = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($valores);
    }
    
    /**
     * Agregar integrante
     */
    public function agregarIntegrante($id_proyecto, $id_usuario, $rol = 'integrante') {
        $sql = "INSERT INTO proyecto_grupo (id_proyecto, id_usuario, rol_en_proyecto)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE rol_en_proyecto = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$id_proyecto, $id_usuario, $rol, $rol]);
    }
    
    /**
     * Remover integrante
     */
    public function removerIntegrante($id_proy_grupo) {
        $sql = "DELETE FROM proyecto_grupo WHERE id_proy_grupo = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$id_proy_grupo]);
    }
    
    /**
     * Obtener integrantes del proyecto
     */
    public function obtenerIntegrantes($id_proyecto) {
        $sql = "SELECT pg.*, u.nombre, u.apellido, u.email, u.rol FROM proyecto_grupo pg
                JOIN usuarios u ON pg.id_usuario = u.id_usuario
                WHERE pg.id_proyecto = ?
                ORDER BY pg.rol_en_proyecto DESC, u.nombre ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id_proyecto]);
        return $stmt->fetchAll();
    }
    
    /**
     * Agregar material
     */
    public function agregarMaterial($id_proyecto, $tipo_item, $id_item, $cantidad) {
        $sql = "INSERT INTO proyecto_item (id_proyecto, tipo_item, id_item, cantidad_utilizada)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE cantidad_utilizada = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$id_proyecto, $tipo_item, $id_item, $cantidad, $cantidad]);
    }
    
    /**
     * Remover material
     */
    public function removerMaterial($id_proy_item) {
        $sql = "DELETE FROM proyecto_item WHERE id_proy_item = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$id_proy_item]);
    }
    
    /**
     * Obtener materiales del proyecto
     */
    public function obtenerMateriales($id_proyecto) {
        $sql = "SELECT pi.*, c.nombre as nombre_componente, h.nombre as nombre_herramienta
                FROM proyecto_item pi
                LEFT JOIN componentes c ON pi.tipo_item = 'componente' AND pi.id_item = c.id_componente
                LEFT JOIN herramientas h ON pi.tipo_item = 'herramienta' AND pi.id_item = h.id_herramienta
                WHERE pi.id_proyecto = ?";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id_proyecto]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obtener proyectos por usuario
     */
    public function obtenerPorUsuario($id_usuario) {
        $sql = "SELECT DISTINCT p.* FROM proyectos p
                JOIN proyecto_grupo pg ON p.id_proyecto = pg.id_proyecto
                WHERE pg.id_usuario = ?
                ORDER BY p.fecha_inicio DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id_usuario]);
        return $stmt->fetchAll();
    }
    
    /**
     * Proyectos más activos
     */
    public function getMasActivos($limite = 5) {
        $sql = "SELECT p.*, COUNT(DISTINCT pg.id_usuario) as num_integrantes
                FROM proyectos p
                LEFT JOIN proyecto_grupo pg ON p.id_proyecto = pg.id_proyecto
                WHERE p.estado = 'en_desarrollo'
                GROUP BY p.id_proyecto
                ORDER BY num_integrantes DESC
                LIMIT ?";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$limite]);
        return $stmt->fetchAll();
    }
}

?>
