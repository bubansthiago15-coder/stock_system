<?php
/**
 * CONTROLADOR DE HERRAMIENTAS
 * Gestión completa de herramientas del sistema
 * Incluye: crear, editar, eliminar, listar, filtrar
 */

session_start();
require_once(__DIR__ . '/../config/conexion.php');

class ControladorHerramientas {
    private $conexion;
    
    public function __construct() {
        $this->conexion = new Conexion();
    }
    
    /**
     * CREAR HERRAMIENTA
     * Registra una nueva herramienta en la base de datos
     */
    public function crear($datos) {
        try {
            // Validaciones
            if (empty($datos['nombre']) || empty($datos['descripcion'])) {
                return ['exito' => false, 'mensaje' => 'Nombre y descripción son obligatorios'];
            }
            
            if ($datos['cantidad_disponible'] < 0) {
                return ['exito' => false, 'mensaje' => 'La cantidad no puede ser negativa'];
            }
            
            // Manejo de imagen
            $imagen = 'herramienta_default.png';
            if (isset($_FILES['imagen']) && $_FILES['imagen']['size'] > 0) {
                $imagen = $this->procesarImagen($_FILES['imagen'], 'herramientas');
                if (!$imagen) {
                    return ['exito' => false, 'mensaje' => 'Error al cargar la imagen'];
                }
            }
            
            // Determinar propietario
            $tipo_propietario = $_SESSION['rol'] === 'alumno' ? 'alumno' : 'profesor';
            if ($tipo_propietario === 'alumno' && $_SESSION['rol'] !== 'alumno') {
                $tipo_propietario = 'profesor';
            }
            
            $id_propietario = $_SESSION['id_usuario'];
            
            // SQL INSERT
            $sql = "INSERT INTO herramientas (
                nombre, descripcion, marca, modelo, cantidad_disponible, 
                estado, imagen, tipo_propietario, id_propietario, 
                modo_prestamo, requiere_deposito, visibilidad, fecha_guardado
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = $this->conexion->prepare($sql);
            $resultado = $stmt->execute([
                $datos['nombre'],
                $datos['descripcion'],
                $datos['marca'] ?? '',
                $datos['modelo'] ?? '',
                $datos['cantidad_disponible'],
                $datos['estado'] ?? 'nuevo',
                $imagen,
                $tipo_propietario,
                $id_propietario,
                $datos['modo_prestamo'] ?? 'requiere_aprobacion',
                $datos['requiere_deposito'] ?? 0,
                $datos['visibilidad'] ?? 'publico'
            ]);
            
            if ($resultado) {
                $id_herramienta = $this->conexion->lastInsertId();
                
                // Registrar en historial
                $this->registrarHistorial(
                    $_SESSION['id_usuario'],
                    'crear_herramienta',
                    "Herramienta '{$datos['nombre']}' creada"
                );
                
                return [
                    'exito' => true,
                    'mensaje' => 'Herramienta creada exitosamente',
                    'id_herramienta' => $id_herramienta
                ];
            }
            
            return ['exito' => false, 'mensaje' => 'Error al crear la herramienta'];
            
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error: ' . $e->getMessage()];
        }
    }
    
    /**
     * EDITAR HERRAMIENTA
     * Actualiza datos de una herramienta existente
     */
    public function editar($id_herramienta, $datos) {
        try {
            // Verificar propiedad
            if (!$this->verificarPropiedad($id_herramienta)) {
                return ['exito' => false, 'mensaje' => 'No tienes permiso para editar esta herramienta'];
            }
            
            // Validaciones
            if (empty($datos['nombre'])) {
                return ['exito' => false, 'mensaje' => 'El nombre es obligatorio'];
            }
            
            $herramienta = $this->obtenerPorId($id_herramienta);
            $imagen = $herramienta['imagen'];
            
            // Actualizar imagen si se carga una nueva
            if (isset($_FILES['imagen']) && $_FILES['imagen']['size'] > 0) {
                if ($herramienta['imagen'] !== 'herramienta_default.png') {
                    unlink(__DIR__ . '/../uploads/herramientas/' . $herramienta['imagen']);
                }
                $imagen = $this->procesarImagen($_FILES['imagen'], 'herramientas');
                if (!$imagen) {
                    return ['exito' => false, 'mensaje' => 'Error al cargar la imagen'];
                }
            }
            
            // SQL UPDATE
            $sql = "UPDATE herramientas SET 
                nombre = ?, descripcion = ?, marca = ?, modelo = ?,
                cantidad_disponible = ?, estado = ?, imagen = ?,
                modo_prestamo = ?, requiere_deposito = ?, visibilidad = ?
                WHERE id_herramienta = ?";
            
            $stmt = $this->conexion->prepare($sql);
            $resultado = $stmt->execute([
                $datos['nombre'],
                $datos['descripcion'],
                $datos['marca'] ?? '',
                $datos['modelo'] ?? '',
                $datos['cantidad_disponible'],
                $datos['estado'] ?? 'usado',
                $imagen,
                $datos['modo_prestamo'] ?? 'requiere_aprobacion',
                $datos['requiere_deposito'] ?? 0,
                $datos['visibilidad'] ?? 'publico',
                $id_herramienta
            ]);
            
            if ($resultado) {
                $this->registrarHistorial(
                    $_SESSION['id_usuario'],
                    'editar_herramienta',
                    "Herramienta '{$datos['nombre']}' actualizada"
                );
                
                return ['exito' => true, 'mensaje' => 'Herramienta actualizada exitosamente'];
            }
            
            return ['exito' => false, 'mensaje' => 'Error al actualizar la herramienta'];
            
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error: ' . $e->getMessage()];
        }
    }
    
    /**
     * ELIMINAR HERRAMIENTA (Soft Delete)
     */
    public function eliminar($id_herramienta) {
        try {
            if (!$this->verificarPropiedad($id_herramienta)) {
                return ['exito' => false, 'mensaje' => 'No tienes permiso para eliminar esta herramienta'];
            }
            
            // Soft delete
            $sql = "UPDATE herramientas SET estado = 'eliminado' WHERE id_herramienta = ?";
            $stmt = $this->conexion->prepare($sql);
            
            if ($stmt->execute([$id_herramienta])) {
                $this->registrarHistorial(
                    $_SESSION['id_usuario'],
                    'eliminar_herramienta',
                    'Herramienta eliminada'
                );
                
                return ['exito' => true, 'mensaje' => 'Herramienta eliminada exitosamente'];
            }
            
            return ['exito' => false, 'mensaje' => 'Error al eliminar'];
            
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error: ' . $e->getMessage()];
        }
    }
    
    /**
     * OBTENER HERRAMIENTA POR ID
     */
    public function obtenerPorId($id_herramienta) {
        try {
            $sql = "SELECT h.*, u.nombre as propietario_nombre, u.apellido as propietario_apellido
                    FROM herramientas h
                    LEFT JOIN usuarios u ON h.id_propietario = u.id_usuario AND h.tipo_propietario = 'alumno'
                    LEFT JOIN usuarios u2 ON h.id_propietario = u2.id_usuario AND h.tipo_propietario = 'profesor'
                    WHERE h.id_herramienta = ? AND h.estado != 'eliminado'";
            
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$id_herramienta]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * LISTAR HERRAMIENTAS CON FILTROS
     */
    public function listar($filtros = []) {
        try {
            $sql = "SELECT h.*, 
                    CASE 
                        WHEN h.tipo_propietario = 'institucion' THEN 'Institución'
                        WHEN h.tipo_propietario = 'alumno' THEN u.nombre
                        WHEN h.tipo_propietario = 'profesor' THEN u.nombre
                    END as propietario
                    FROM herramientas h
                    LEFT JOIN usuarios u ON h.id_propietario = u.id_usuario
                    WHERE h.estado != 'eliminado'";
            
            $params = [];
            
            // Filtro de búsqueda
            if (!empty($filtros['buscar'])) {
                $sql .= " AND (h.nombre LIKE ? OR h.descripcion LIKE ? OR h.marca LIKE ?)";
                $buscar = '%' . $filtros['buscar'] . '%';
                $params = array_merge($params, [$buscar, $buscar, $buscar]);
            }
            
            // Filtro de estado
            if (!empty($filtros['estado'])) {
                $sql .= " AND h.estado = ?";
                $params[] = $filtros['estado'];
            }
            
            // Filtro de disponibilidad
            if (isset($filtros['disponibles']) && $filtros['disponibles']) {
                $sql .= " AND h.cantidad_disponible > 0";
            }
            
            // Filtro por propietario
            if (!empty($filtros['propietario'])) {
                $sql .= " AND h.tipo_propietario = ?";
                $params[] = $filtros['propietario'];
            }
            
            // Filtro por visibilidad (según permisos del usuario)
            if ($_SESSION['rol'] === 'alumno') {
                $sql .= " AND (h.visibilidad = 'publico' 
                    OR (h.visibilidad = 'curso' AND h.id_propietario IN 
                        (SELECT id_usuario FROM usuarios WHERE curso_division = ?))
                    OR h.id_propietario = ?)";
                $params[] = $_SESSION['curso_division'];
                $params[] = $_SESSION['id_usuario'];
            }
            
            // Paginación
            $pagina = $filtros['pagina'] ?? 1;
            $por_pagina = $filtros['por_pagina'] ?? 12;
            $offset = ($pagina - 1) * $por_pagina;
            
            // Contar total
            $sql_count = "SELECT COUNT(*) as total FROM (" . 
                str_replace("SELECT h.*,", "SELECT h.id_herramienta,", $sql) . ") as filtered";
            
            $stmt_count = $this->conexion->prepare($sql_count);
            $stmt_count->execute($params);
            $total = $stmt_count->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Agregar orden y límite
            $sql .= " ORDER BY h.fecha_guardado DESC LIMIT ? OFFSET ?";
            $params[] = $por_pagina;
            $params[] = $offset;
            
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute($params);
            
            return [
                'herramientas' => $stmt->fetchAll(PDO::FETCH_ASSOC),
                'total' => $total,
                'paginas' => ceil($total / $por_pagina),
                'pagina_actual' => $pagina
            ];
            
        } catch (Exception $e) {
            return ['herramientas' => [], 'total' => 0, 'paginas' => 0];
        }
    }
    
    /**
     * OBTENER HERRAMIENTAS DEL USUARIO
     */
    public function obtenerDelUsuario($id_usuario) {
        try {
            $sql = "SELECT * FROM herramientas 
                    WHERE id_propietario = ? 
                    AND tipo_propietario IN ('alumno', 'profesor')
                    AND estado != 'eliminado'
                    ORDER BY fecha_guardado DESC";
            
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$id_usuario]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * VERIFICAR PROPIEDAD DE LA HERRAMIENTA
     */
    private function verificarPropiedad($id_herramienta) {
        $herramienta = $this->obtenerPorId($id_herramienta);
        
        if (!$herramienta) {
            return false;
        }
        
        // Admin tiene acceso total
        if ($_SESSION['rol'] === 'administrador') {
            return true;
        }
        
        // Verificar si es propietario
        return $herramienta['id_propietario'] == $_SESSION['id_usuario'];
    }
    
    /**
     * PROCESAR Y GUARDAR IMAGEN
     */
    private function procesarImagen($archivo, $tipo) {
        try {
            $carpeta_destino = __DIR__ . '/../uploads/' . $tipo . '/';
            
            // Crear carpeta si no existe
            if (!is_dir($carpeta_destino)) {
                mkdir($carpeta_destino, 0755, true);
            }
            
            // Validar tipo de archivo
            $tipos_permitidos = ['image/jpeg', 'image/png', 'image/gif'];
            if (!in_array($archivo['type'], $tipos_permitidos)) {
                return false;
            }
            
            // Validar tamaño (máximo 2MB)
            if ($archivo['size'] > 2097152) {
                return false;
            }
            
            // Generar nombre único
            $nombre_archivo = uniqid() . '_' . basename($archivo['name']);
            $ruta_completa = $carpeta_destino . $nombre_archivo;
            
            // Mover archivo
            if (move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
                return $nombre_archivo;
            }
            
            return false;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * REGISTRAR EN HISTORIAL
     */
    private function registrarHistorial($id_usuario, $accion, $descripcion) {
        try {
            $sql = "INSERT INTO historial (id_usuario, accion, descripcion, fecha_hora)
                    VALUES (?, ?, ?, NOW())";
            
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$id_usuario, $accion, $descripcion]);
            
        } catch (Exception $e) {
            // Silenciar errores en historial
        }
    }
    
    /**
     * OBTENER ESTADÍSTICAS DE HERRAMIENTAS
     */
    public function obtenerEstadisticas() {
        try {
            $sql = "SELECT 
                    COUNT(*) as total_herramientas,
                    SUM(CASE WHEN cantidad_disponible > 0 THEN 1 ELSE 0 END) as disponibles,
                    SUM(cantidad_disponible) as stock_total,
                    COUNT(DISTINCT id_propietario) as propietarios
                    FROM herramientas 
                    WHERE estado != 'eliminado'";
            
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            return [];
        }
    }
}

?>
