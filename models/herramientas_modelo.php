<?php
/**
 * STOCK SYSTEM - MODELO DE HERRAMIENTAS
 * models/herramientas_modelo.php
 * 
 * Maneja todas las operaciones de base de datos para herramientas
 */

class HerramientasModelo {
    
    private $pdo;
    private $tabla = 'herramientas';
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
    }
    
    /**
     * Crear herramienta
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
     * Obtener herramienta por ID
     */
    public function obtenerPorId($id) {
        $sql = "SELECT * FROM $this->tabla WHERE id_herramienta = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Obtener todas las herramientas
     */
    public function obtenerTodas($filtros = []) {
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
        
        $sql .= " ORDER BY nombre ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);
        return $stmt->fetchAll();
    }
    
    /**
     * Actualizar herramienta
     */
    public function actualizar($id, $datos) {
        $sets = [];
        $valores = [];
        
        foreach ($datos as $campo => $valor) {
            $sets[] = "$campo = ?";
            $valores[] = $valor;
        }
        
        $valores[] = $id;
        $sql = "UPDATE $this->tabla SET " . implode(', ', $sets) . " WHERE id_herramienta = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($valores);
    }
    
    /**
     * Reducir cantidad
     */
    public function reducirCantidad($id, $cantidad) {
        $sql = "UPDATE $this->tabla SET cantidad_disponible = cantidad_disponible - ? WHERE id_herramienta = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$cantidad, $id]);
    }
    
    /**
     * Aumentar cantidad
     */
    public function aumentarCantidad($id, $cantidad) {
        $sql = "UPDATE $this->tabla SET cantidad_disponible = cantidad_disponible + ? WHERE id_herramienta = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$cantidad, $id]);
    }
    
    /**
     * Buscar herramientas
     */
    public function buscar($termino) {
        $sql = "SELECT * FROM $this->tabla 
                WHERE nombre LIKE ? OR descripcion LIKE ? OR marca LIKE ?
                ORDER BY nombre ASC";
        
        $busqueda = "%$termino%";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$busqueda, $busqueda, $busqueda]);
        
        return $stmt->fetchAll();
    }
}

?>
