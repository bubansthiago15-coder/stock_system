<?php
/**
 * STOCK SYSTEM - MODELO DE COMPONENTES
 * models/componentes_modelo.php
 * 
 * Maneja todas las operaciones de base de datos para componentes
 */

class ComponentesModelo {
    
    private $pdo;
    private $tabla = 'componentes';
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
    }
    
    /**
     * Crear componente
     */
    public function crear($datos) {
        $campos = implode(', ', array_keys($datos));
        $placeholders = implode(', ', array_fill(0, count($datos), '?'));
        $valores = array_values($datos);
        
        $sql = "INSERT INTO $this->tabla ($campos) VALUES ($placeholders)";
        $stmt = $this->pdo->prepare($sql);
        
        if ($stmt->execute($valores)) {
            return $this->pdo->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Obtener componente por ID
     */
    public function obtenerPorId($id) {
        $sql = "SELECT * FROM $this->tabla WHERE id_componente = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Obtener todos los componentes
     */
    public function obtenerTodos($filtros = []) {
        $sql = "SELECT * FROM $this->tabla WHERE 1=1";
        $parametros = [];
        
        if (!empty($filtros['estado'])) {
            $sql .= " AND estado = ?";
            $parametros[] = $filtros['estado'];
        }
        
        if (!empty($filtros['tipo_propietario'])) {
            $sql .= " AND tipo_propietario = ?";
            $parametros[] = $filtros['tipo_propietario'];
        }
        
        if (!empty($filtros['visibilidad'])) {
            $sql .= " AND visibilidad = ?";
            $parametros[] = $filtros['visibilidad'];
        }
        
        $sql .= " ORDER BY nombre ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);
        return $stmt->fetchAll();
    }
    
    /**
     * Actualizar componente
     */
    public function actualizar($id, $datos) {
        $sets = [];
        $valores = [];
        
        foreach ($datos as $campo => $valor) {
            $sets[] = "$campo = ?";
            $valores[] = $valor;
        }
        
        $valores[] = $id;
        $sql = "UPDATE $this->tabla SET " . implode(', ', $sets) . " WHERE id_componente = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($valores);
    }
    
    /**
     * Buscar componentes
     */
    public function buscar($termino) {
        $sql = "SELECT * FROM $this->tabla 
                WHERE nombre LIKE ? OR descripcion LIKE ? OR marca LIKE ? OR modelo LIKE ?
                ORDER BY nombre ASC";
        
        $busqueda = "%$termino%";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$busqueda, $busqueda, $busqueda, $busqueda]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Obtener componentes disponibles
     */
    public function obtenerDisponibles($visibilidad = 'publico') {
        $sql = "SELECT * FROM $this->tabla 
                WHERE cantidad_disponible > 0 AND visibilidad = ?
                ORDER BY nombre ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$visibilidad]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Reducir cantidad
     */
    public function reducirCantidad($id, $cantidad) {
        $sql = "UPDATE $this->tabla SET cantidad_disponible = cantidad_disponible - ? WHERE id_componente = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$cantidad, $id]);
    }
    
    /**
     * Aumentar cantidad
     */
    public function aumentarCantidad($id, $cantidad) {
        $sql = "UPDATE $this->tabla SET cantidad_disponible = cantidad_disponible + ? WHERE id_componente = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$cantidad, $id]);
    }
    
    /**
     * Obtener componentes por propietario
     */
    public function obtenerPorPropietario($id_usuario) {
        $sql = "SELECT * FROM $this->tabla 
                WHERE tipo_propietario = 'alumno' AND id_propietario = ?
                ORDER BY nombre ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id_usuario]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Componentes más utilizados
     */
    public function getMasUtilizados($limite = 10) {
        $sql = "SELECT c.*, eu.veces_utilizado 
                FROM $this->tabla c
                LEFT JOIN estadisticas_uso eu ON c.id_componente = eu.id_item AND eu.tipo_item = 'componente'
                ORDER BY eu.veces_utilizado DESC
                LIMIT ?";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$limite]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Stock bajo
     */
    public function getStockBajo($umbral = 5) {
        $sql = "SELECT * FROM $this->tabla 
                WHERE cantidad_disponible <= ? AND estado != 'dañado'
                ORDER BY cantidad_disponible ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$umbral]);
        
        return $stmt->fetchAll();
    }
}

?>
