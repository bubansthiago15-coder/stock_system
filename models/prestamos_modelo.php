<?php
/**
 * STOCK SYSTEM - MODELO DE PRÉSTAMOS
 * models/prestamos_modelo.php
 * 
 * Maneja operaciones de base de datos para préstamos y solicitudes
 */

class PrestamosModelo {
    
    private $pdo;
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
    }
    
    /**
     * Crear solicitud de préstamo
     */
    public function crearSolicitud($datos) {
        $sql = "INSERT INTO solicitud_prestamo (id_usuario_solicitante, tipo_item, id_item, cantidad, estado, fecha_solicitud)
                VALUES (?, ?, ?, ?, ?, NOW())";
        
        $stmt = $this->pdo->prepare($sql);
        
        if ($stmt->execute([$datos['id_usuario_solicitante'], $datos['tipo_item'], $datos['id_item'], $datos['cantidad'], $datos['estado']])) {
            return $this->pdo->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Obtener solicitud
     */
    public function obtenerSolicitud($id) {
        $sql = "SELECT * FROM solicitud_prestamo WHERE id_solicitud = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Actualizar solicitud
     */
    public function actualizarSolicitud($id, $datos) {
        $sets = [];
        $valores = [];
        
        foreach ($datos as $campo => $valor) {
            $sets[] = "$campo = ?";
            $valores[] = $valor;
        }
        
        $valores[] = $id;
        $sql = "UPDATE solicitud_prestamo SET " . implode(', ', $sets) . " WHERE id_solicitud = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($valores);
    }
    
    /**
     * Obtener solicitudes pendientes
     */
    public function obtenerSolicitudesPendientes() {
        $sql = "SELECT sp.*, u.nombre, u.apellido FROM solicitud_prestamo sp
                JOIN usuarios u ON sp.id_usuario_solicitante = u.id_usuario
                WHERE sp.estado = 'pendiente'
                ORDER BY sp.fecha_solicitud DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Crear préstamo
     */
    public function crearPrestamo($datos) {
        $sql = "INSERT INTO prestamo (id_usuario, id_solicitud, fecha_prestamo, fecha_devolucion_estimada, estado, fecha_guardado)
                VALUES (?, ?, ?, ?, ?, NOW())";
        
        $stmt = $this->pdo->prepare($sql);
        
        if ($stmt->execute([$datos['id_usuario'], $datos['id_solicitud'], $datos['fecha_prestamo'], $datos['fecha_devolucion_estimada'], $datos['estado']])) {
            return $this->pdo->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Obtener préstamo
     */
    public function obtenerPrestamo($id) {
        $sql = "SELECT * FROM prestamo WHERE id_prestamo = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Actualizar préstamo
     */
    public function actualizarPrestamo($id, $datos) {
        $sets = [];
        $valores = [];
        
        foreach ($datos as $campo => $valor) {
            $sets[] = "$campo = ?";
            $valores[] = $valor;
        }
        
        $valores[] = $id;
        $sql = "UPDATE prestamo SET " . implode(', ', $sets) . " WHERE id_prestamo = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($valores);
    }
    
    /**
     * Obtener préstamos pendientes
     */
    public function obtenerPendientes($id_usuario = null) {
        $sql = "SELECT p.*, u.nombre, u.apellido FROM prestamo p
                JOIN usuarios u ON p.id_usuario = u.id_usuario
                WHERE p.estado IN ('pendiente', 'atrasado')";
        
        if ($id_usuario) {
            $sql .= " AND p.id_usuario = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id_usuario]);
        } else {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
        }
        
        return $stmt->fetchAll();
    }
    
    /**
     * Crear detalle préstamo
     */
    public function crearDetallePrestamo($datos) {
        $sql = "INSERT INTO detalle_prestamo (id_prestamo, tipo_item, id_item, cantidad, estado_item)
                VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $this->pdo->prepare($sql);
        
        if ($stmt->execute([$datos['id_prestamo'], $datos['tipo_item'], $datos['id_item'], $datos['cantidad'], $datos['estado_item']])) {
            return $this->pdo->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Obtener detalle préstamo
     */
    public function obtenerDetallePrestamo($id) {
        $sql = "SELECT * FROM detalle_prestamo WHERE id_detalle = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Actualizar detalle préstamo
     */
    public function actualizarDetallePrestamo($id, $datos) {
        $sets = [];
        $valores = [];
        
        foreach ($datos as $campo => $valor) {
            $sets[] = "$campo = ?";
            $valores[] = $valor;
        }
        
        $valores[] = $id;
        $sql = "UPDATE detalle_prestamo SET " . implode(', ', $sets) . " WHERE id_detalle = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($valores);
    }
    
    /**
     * Obtener detalles de un préstamo
     */
    public function obtenerDetallesPrestamo($id_prestamo) {
        $sql = "SELECT * FROM detalle_prestamo WHERE id_prestamo = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id_prestamo]);
        return $stmt->fetchAll();
    }
}

?>
