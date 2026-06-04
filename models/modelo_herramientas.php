<?php
/**
 * MODELO DE HERRAMIENTAS
 * Operaciones directas con la base de datos
 */

class ModeloHerramientas {
    private $conexion;
    
    public function __construct() {
        require_once(__DIR__ . '/../config/conexion.php');
        $this->conexion = new Conexion();
    }
    
    /**
     * INSERTAR HERRAMIENTA
     */
    public function insertar($datos) {
        $sql = "INSERT INTO herramientas (
            nombre, descripcion, marca, modelo, cantidad_disponible,
            estado, imagen, tipo_propietario, id_propietario,
            modo_prestamo, requiere_deposito, visibilidad, fecha_guardado
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $this->conexion->prepare($sql);
        return $stmt->execute(array_values($datos));
    }
    
    /**
     * ACTUALIZAR HERRAMIENTA
     */
    public function actualizar($id_herramienta, $datos) {
        $campos = [];
        $valores = [];
        
        foreach ($datos as $campo => $valor) {
            $campos[] = "$campo = ?";
            $valores[] = $valor;
        }
        
        $valores[] = $id_herramienta;
        $sql = "UPDATE herramientas SET " . implode(", ", $campos) . " WHERE id_herramienta = ?";
        
        $stmt = $this->conexion->prepare($sql);
        return $stmt->execute($valores);
    }
    
    /**
     * OBTENER POR ID
     */
    public function obtenerPorId($id) {
        $sql = "SELECT * FROM herramientas WHERE id_herramienta = ? AND estado != 'eliminado'";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * OBTENER TODAS (CON PAGINACIÓN)
     */
    public function obtenerTodas($offset = 0, $limit = 10) {
        $sql = "SELECT * FROM herramientas 
                WHERE estado != 'eliminado'
                ORDER BY fecha_guardado DESC
                LIMIT ? OFFSET ?";
        
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * CONTAR HERRAMIENTAS
     */
    public function contar() {
        $sql = "SELECT COUNT(*) as total FROM herramientas WHERE estado != 'eliminado'";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }
    
    /**
     * BUSCAR HERRAMIENTAS
     */
    public function buscar($termino) {
        $sql = "SELECT * FROM herramientas 
                WHERE estado != 'eliminado'
                AND (nombre LIKE ? OR descripcion LIKE ? OR marca LIKE ?)
                ORDER BY fecha_guardado DESC";
        
        $buscar = '%' . $termino . '%';
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([$buscar, $buscar, $buscar]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * OBTENER HERRAMIENTAS DEL USUARIO
     */
    public function obtenerDelUsuario($id_usuario) {
        $sql = "SELECT * FROM herramientas 
                WHERE id_propietario = ? 
                AND estado != 'eliminado'
                ORDER BY fecha_guardado DESC";
        
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([$id_usuario]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * ELIMINAR (SOFT DELETE)
     */
    public function eliminar($id) {
        $sql = "UPDATE herramientas SET estado = 'eliminado' WHERE id_herramienta = ?";
        $stmt = $this->conexion->prepare($sql);
        return $stmt->execute([$id]);
    }
    
    /**
     * ACTUALIZAR STOCK
     */
    public function actualizarStock($id_herramienta, $cantidad) {
        $sql = "UPDATE herramientas SET cantidad_disponible = cantidad_disponible + ? 
                WHERE id_herramienta = ?";
        
        $stmt = $this->conexion->prepare($sql);
        return $stmt->execute([$cantidad, $id_herramienta]);
    }
}

?>
