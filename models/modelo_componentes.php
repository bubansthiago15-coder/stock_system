<?php
/**
 * Modelo de Componentes
 * Operaciones de base de datos para componentes
 */

class ModeloComponentes {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Crear componente
     */
    public function crearComponente($datos) {
        try {
            $sql = "INSERT INTO componentes 
                    (nombre, descripcion, marca, modelo, cantidad_disponible, cantidad_total, estado, 
                     imagen, tipo_propietario, id_propietario, modo_prestamo, requiere_deposito, 
                     visibilidad, categoria, codigo_inventario, precio_unitario) 
                    VALUES 
                    (:nombre, :descripcion, :marca, :modelo, :cantidad_disponible, :cantidad_total, 
                     :estado, :imagen, :tipo_propietario, :id_propietario, :modo_prestamo, 
                     :requiere_deposito, :visibilidad, :categoria, :codigo_inventario, :precio_unitario)";
            
            $stmt = $this->pdo->prepare($sql);
            
            $stmt->bindValue(':nombre', $datos['nombre']);
            $stmt->bindValue(':descripcion', $datos['descripcion'] ?? null);
            $stmt->bindValue(':marca', $datos['marca'] ?? null);
            $stmt->bindValue(':modelo', $datos['modelo'] ?? null);
            $stmt->bindValue(':cantidad_disponible', $datos['cantidad_disponible']);
            $stmt->bindValue(':cantidad_total', $datos['cantidad_total']);
            $stmt->bindValue(':estado', $datos['estado'] ?? 'nuevo');
            $stmt->bindValue(':imagen', $datos['imagen'] ?? null);
            $stmt->bindValue(':tipo_propietario', $datos['tipo_propietario'] ?? 'institucion');
            $stmt->bindValue(':id_propietario', $datos['id_propietario'] ?? null);
            $stmt->bindValue(':modo_prestamo', $datos['modo_prestamo'] ?? 'requiere_aprobacion');
            $stmt->bindValue(':requiere_deposito', $datos['requiere_deposito'] ?? false);
            $stmt->bindValue(':visibilidad', $datos['visibilidad'] ?? 'publico');
            $stmt->bindValue(':categoria', $datos['categoria'] ?? null);
            $stmt->bindValue(':codigo_inventario', $datos['codigo_inventario'] ?? null);
            $stmt->bindValue(':precio_unitario', $datos['precio_unitario'] ?? null);
            
            if ($stmt->execute()) {
                return $this->pdo->lastInsertId();
            }
            
            return false;
        } catch (PDOException $e) {
            error_log("Error al crear componente: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener componente por ID
     */
    public function obtenerComponente($id) {
        try {
            $sql = "SELECT * FROM componentes WHERE id_componente = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener componente: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Obtener componentes visibles para el usuario
     */
    public function obtenerComponentesVisibles($usuario_id, $rol, $curso, $filtros = []) {
        try {
            $sql = "SELECT c.*, u.nombre as propietario_nombre, u.apellido as propietario_apellido
                    FROM componentes c
                    LEFT JOIN usuarios u ON c.id_propietario = u.id_usuario
                    WHERE c.activo = TRUE AND (";
            
            $condiciones = [];
            
            // Visibilidad pública
            $condiciones[] = "c.visibilidad = 'publico'";
            
            // Visibilidad por curso
            if ($curso) {
                $condiciones[] = "c.visibilidad = 'curso'";
            }
            
            // Visibilidad privada (solo propietario o admin)
            if ($rol == 'administrador' || $usuario_id) {
                $condiciones[] = "(c.visibilidad = 'privado' AND c.id_propietario = :usuario_id)";
            }
            
            $sql .= implode(" OR ", $condiciones) . ")";
            
            // Filtros adicionales
            if (!empty($filtros['categoria'])) {
                $sql .= " AND c.categoria = :categoria";
            }
            
            if (!empty($filtros['estado'])) {
                $sql .= " AND c.estado = :estado";
            }
            
            if (!empty($filtros['propietario'])) {
                $sql .= " AND c.tipo_propietario = :propietario";
            }
            
            if (!empty($filtros['disponible_solo'])) {
                $sql .= " AND c.cantidad_disponible > 0";
            }
            
            $sql .= " ORDER BY c.nombre ASC LIMIT 50";
            
            $stmt = $this->pdo->prepare($sql);
            
            if ($usuario_id) {
                $stmt->bindValue(':usuario_id', $usuario_id);
            }
            
            if (!empty($filtros['categoria'])) {
                $stmt->bindValue(':categoria', $filtros['categoria']);
            }
            
            if (!empty($filtros['estado'])) {
                $stmt->bindValue(':estado', $filtros['estado']);
            }
            
            if (!empty($filtros['propietario'])) {
                $stmt->bindValue(':propietario', $filtros['propietario']);
            }
            
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener componentes: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Buscar componentes
     */
    public function buscarComponentes($termino, $usuario_id, $rol, $curso, $pagina = 1) {
        try {
            $limite = 12;
            $offset = ($pagina - 1) * $limite;
            
            $sql = "SELECT c.*, u.nombre as propietario_nombre, u.apellido as propietario_apellido
                    FROM componentes c
                    LEFT JOIN usuarios u ON c.id_propietario = u.id_usuario
                    WHERE c.activo = TRUE 
                    AND (c.nombre LIKE :termino OR c.descripcion LIKE :termino OR c.marca LIKE :termino OR c.modelo LIKE :termino)
                    AND (c.visibilidad = 'publico' 
                         OR (c.visibilidad = 'curso')
                         OR (c.visibilidad = 'privado' AND c.id_propietario = :usuario_id))
                    ORDER BY c.nombre ASC
                    LIMIT :limite OFFSET :offset";
            
            $stmt = $this->pdo->prepare($sql);
            $termino_busqueda = '%' . $termino . '%';
            $stmt->bindValue(':termino', $termino_busqueda);
            $stmt->bindValue(':usuario_id', $usuario_id);
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al buscar componentes: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener componentes del propietario
     */
    public function obtenerComponentesPropietario($usuario_id) {
        try {
            $sql = "SELECT * FROM componentes 
                    WHERE id_propietario = :usuario_id AND activo = TRUE
                    ORDER BY fecha_guardado DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':usuario_id', $usuario_id);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener componentes del propietario: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Actualizar componente
     */
    public function editarComponente($id, $datos) {
        try {
            $campos = [];
            $valores = [':id' => $id];
            
            foreach ($datos as $campo => $valor) {
                if (in_array($campo, ['nombre', 'descripcion', 'marca', 'modelo', 'cantidad_disponible', 
                                      'estado', 'imagen', 'modo_prestamo', 'requiere_deposito', 
                                      'visibilidad', 'categoria', 'precio_unitario'])) {
                    $campos[] = "$campo = :$campo";
                    $valores[":$campo"] = $valor;
                }
            }
            
            if (empty($campos)) {
                return false;
            }
            
            $sql = "UPDATE componentes SET " . implode(", ", $campos) . " WHERE id_componente = :id";
            
            $stmt = $this->pdo->prepare($sql);
            
            return $stmt->execute($valores);
        } catch (PDOException $e) {
            error_log("Error al editar componente: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Eliminar componente (soft delete)
     */
    public function eliminarComponente($id) {
        try {
            $sql = "UPDATE componentes SET activo = FALSE WHERE id_componente = :id";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error al eliminar componente: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualizar disponibilidad
     */
    public function actualizarDisponibilidad($id, $cantidad) {
        try {
            $sql = "UPDATE componentes SET cantidad_disponible = :cantidad WHERE id_componente = :id";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':cantidad', $cantidad);
            $stmt->bindValue(':id', $id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error al actualizar disponibilidad: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verificar préstamos activos
     */
    public function verificarPrestamosActivos($tipo_item, $id_item) {
        try {
            $sql = "SELECT COUNT(*) as total FROM detalle_prestamo dp
                    INNER JOIN prestamo p ON dp.id_prestamo = p.id_prestamo
                    WHERE dp.tipo_item = :tipo_item AND dp.id_item = :id_item 
                    AND p.estado IN ('pendiente', 'atrasado')";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':tipo_item', $tipo_item);
            $stmt->bindValue(':id_item', $id_item);
            $stmt->execute();
            
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            return $resultado['total'] ?? 0;
        } catch (PDOException $e) {
            error_log("Error al verificar préstamos: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Obtener estadísticas de componentes
     */
    public function obtenerEstadisticas() {
        try {
            $sql = "SELECT 
                    COUNT(*) as total_componentes,
                    SUM(cantidad_disponible) as total_disponible,
                    SUM(CASE WHEN estado = 'dañado' THEN 1 ELSE 0 END) as componentes_dañados,
                    COUNT(DISTINCT categoria) as categorias
                    FROM componentes WHERE activo = TRUE";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener estadísticas: " . $e->getMessage());
            return null;
        }
    }
}
?>
