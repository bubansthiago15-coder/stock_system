<?php
/**
 * STOCK SYSTEM - MODELO DE USUARIOS
 * models/usuarios_modelo.php
 * 
 * Maneja todas las operaciones de base de datos relacionadas con usuarios
 */

class UsuariosModelo {
    
    private $pdo;
    private $tabla = 'usuarios';
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
    }
    
    /**
     * Crear nuevo usuario
     */
    public function crear($datos) {
        // Whitelist de campos permitidos
        $campos_permitidos = ['nombre', 'apellido', 'email', 'contraseña', 'rol', 'curso_division', 'estado', 'fecha_registro'];
        $campos_filtrados = [];
        $valores = [];
        
        foreach ($datos as $campo => $valor) {
            if (in_array($campo, $campos_permitidos)) {
                $campos_filtrados[] = $campo;
                $valores[] = $valor;
            }
        }
        
        if (empty($campos_filtrados)) {
            return false;
        }
        
        $campos = implode(', ', $campos_filtrados);
        $placeholders = implode(', ', array_fill(0, count($campos_filtrados), '?'));
        
        $sql = "INSERT INTO $this->tabla ($campos) VALUES ($placeholders)";
        $stmt = $this->pdo->prepare($sql);
        
        if ($stmt->execute($valores)) {
            return $this->pdo->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Obtener usuario por ID
     */
    public function obtenerPorId($id) {
        $sql = "SELECT * FROM $this->tabla WHERE id_usuario = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Obtener usuario por email
     */
    public function obtenerPorEmail($email) {
        $sql = "SELECT * FROM $this->tabla WHERE email = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$email]);
        return $stmt->fetch();
    }
    
    /**
     * Obtener todos los usuarios con filtros
     */
    public function obtenerTodos($filtros = []) {
        $sql = "SELECT * FROM $this->tabla WHERE 1=1";
        $parametros = [];
        
        if (!empty($filtros['rol'])) {
            $sql .= " AND rol = ?";
            $parametros[] = $filtros['rol'];
        }
        
        if (!empty($filtros['estado'])) {
            $sql .= " AND estado = ?";
            $parametros[] = $filtros['estado'];
        }
        
        if (!empty($filtros['curso_division'])) {
            $sql .= " AND curso_division = ?";
            $parametros[] = $filtros['curso_division'];
        }
        
        $sql .= " ORDER BY fecha_registro DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);
        return $stmt->fetchAll();
    }
    
    /**
     * Actualizar usuario
     */
    public function actualizar($id, $datos) {
        $sets = [];
        $valores = [];
        
        foreach ($datos as $campo => $valor) {
            $sets[] = "$campo = ?";
            $valores[] = $valor;
        }
        
        $valores[] = $id;
        $sql = "UPDATE $this->tabla SET " . implode(', ', $sets) . " WHERE id_usuario = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($valores);
    }
    
    /**
     * Eliminar usuario (cambiar estado)
     */
    public function eliminar($id) {
        $sql = "UPDATE $this->tabla SET estado = 'inactivo' WHERE id_usuario = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$id]);
    }
    
    /**
     * Obtener usuarios por curso
     */
    public function obtenerPorCurso($curso_division) {
        $sql = "SELECT * FROM $this->tabla WHERE curso_division = ? AND rol = 'alumno' ORDER BY nombre";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$curso_division]);
        return $stmt->fetchAll();
    }
    
    /**
     * Contar usuarios por rol
     */
    public function contarPorRol($rol) {
        $sql = "SELECT COUNT(*) as total FROM $this->tabla WHERE rol = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$rol]);
        $resultado = $stmt->fetch();
        return $resultado['total'] ?? 0;
    }
    
    /**
     * Obtener últimos usuarios registrados
     */
    public function obtenerUltimos($limite = 5) {
        $sql = "SELECT * FROM $this->tabla ORDER BY fecha_registro DESC LIMIT ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$limite]);
        return $stmt->fetchAll();
    }
}

?>
