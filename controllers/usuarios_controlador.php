<?php
/**
 * STOCK SYSTEM - CONTROLADOR DE USUARIOS
 * controllers/usuarios_controlador.php
 * 
 * Maneja la lógica de autenticación y gestión de usuarios
 */

require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/models/usuarios_modelo.php';

class UsuariosControlador {
    
    private $modelo;
    
    public function __construct() {
        $this->modelo = new UsuariosModelo();
    }
    
    /**
     * Validar login
     */
    public function validarLogin($email, $contraseña) {
        if (empty($email) || empty($contraseña)) {
            return ['exito' => false, 'mensaje' => 'Email y contraseña requeridos'];
        }
        
        $usuario = $this->modelo->obtenerPorEmail($email);
        
        if (!$usuario) {
            return ['exito' => false, 'mensaje' => 'Usuario no encontrado'];
        }
        
        if ($usuario['estado'] !== 'activo') {
            return ['exito' => false, 'mensaje' => 'Usuario inactivo o suspendido'];
        }
        
        if (!password_verify($contraseña, $usuario['contraseña'])) {
            return ['exito' => false, 'mensaje' => 'Contraseña incorrecta'];
        }
        
        // Establecer sesión
        $_SESSION['id_usuario'] = $usuario['id_usuario'];
        $_SESSION['nombre'] = $usuario['nombre'];
        $_SESSION['apellido'] = $usuario['apellido'];
        $_SESSION['email'] = $usuario['email'];
        $_SESSION['rol'] = $usuario['rol'];
        $_SESSION['curso_division'] = $usuario['curso_division'];
        
        // Registrar en historial
        $this->registrarHistorial(
            $usuario['id_usuario'],
            'login',
            'Usuario ha iniciado sesión',
            $_SERVER['REMOTE_ADDR']
        );
        
        return ['exito' => true, 'mensaje' => 'Login exitoso', 'usuario' => $usuario];
    }
    
    /**
     * Registrar nuevo usuario
     */
    public function registrarUsuario($datos) {
        // Validaciones
        if (empty($datos['nombre']) || empty($datos['email']) || empty($datos['contraseña'])) {
            return ['exito' => false, 'mensaje' => 'Datos incompletos'];
        }
        
        // Verificar si email existe
        if ($this->modelo->obtenerPorEmail($datos['email'])) {
            return ['exito' => false, 'mensaje' => 'Email ya registrado'];
        }
        
        // Encriptar contraseña
        $datos['contraseña'] = password_hash($datos['contraseña'], PASSWORD_BCRYPT);
        
        // Crear usuario
        $resultado = $this->modelo->crear($datos);
        
        if ($resultado) {
            // Crear reputación inicial
            $this->crearReputacionInicial($resultado);
            
            // Registrar en historial
            $this->registrarHistorial(
                $resultado,
                'registro',
                'Nuevo usuario registrado',
                $_SERVER['REMOTE_ADDR']
            );
            
            return ['exito' => true, 'mensaje' => 'Usuario registrado correctamente', 'id' => $resultado];
        }
        
        return ['exito' => false, 'mensaje' => 'Error al registrar usuario'];
    }
    
    /**
     * Obtener todos los usuarios
     */
    public function obtenerTodos($filtros = []) {
        return $this->modelo->obtenerTodos($filtros);
    }
    
    /**
     * Obtener usuario por ID
     */
    public function obtenerPorId($id) {
        return $this->modelo->obtenerPorId($id);
    }
    
    /**
     * Actualizar usuario
     */
    public function actualizar($id, $datos) {
        return $this->modelo->actualizar($id, $datos);
    }
    
    /**
     * Cambiar contraseña
     */
    public function cambiarContraseña($id, $contraseña_actual, $contraseña_nueva) {
        $usuario = $this->modelo->obtenerPorId($id);
        
        if (!$usuario) {
            return ['exito' => false, 'mensaje' => 'Usuario no encontrado'];
        }
        
        if (!password_verify($contraseña_actual, $usuario['contraseña'])) {
            return ['exito' => false, 'mensaje' => 'Contraseña actual incorrecta'];
        }
        
        $contraseña_hash = password_hash($contraseña_nueva, PASSWORD_BCRYPT);
        $resultado = $this->modelo->actualizar($id, ['contraseña' => $contraseña_hash]);
        
        if ($resultado) {
            $this->registrarHistorial($id, 'cambio_contraseña', 'Contraseña actualizada', $_SERVER['REMOTE_ADDR']);
            return ['exito' => true, 'mensaje' => 'Contraseña actualizada'];
        }
        
        return ['exito' => false, 'mensaje' => 'Error al actualizar contraseña'];
    }
    
    /**
     * Crear reputación inicial
     */
    private function crearReputacionInicial($id_usuario) {
        global $pdo;
        $stmt = $pdo->prepare("INSERT INTO reputacion (id_usuario, puntos_totales, nivel) VALUES (?, 0, 'bronce')");
        return $stmt->execute([$id_usuario]);
    }
    
    /**
     * Registrar acción en historial
     */
    private function registrarHistorial($id_usuario, $accion, $descripcion, $ip = null) {
        global $pdo;
        $stmt = $pdo->prepare("
            INSERT INTO historial (id_usuario, accion, descripcion, direccion_ip) 
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$id_usuario, $accion, $descripcion, $ip]);
    }
}

?>
