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
        // Validar formato de entrada
        if (empty($email) || empty($contraseña) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['exito' => false, 'mensaje' => 'Email y contraseña requeridos'];
        }
        
        if (strlen($contraseña) < 6 || strlen($contraseña) > 128) {
            return ['exito' => false, 'mensaje' => 'Contraseña inválida'];
        }
        
        $usuario = $this->modelo->obtenerPorEmail($email);
        
        if (!$usuario) {
            return ['exito' => false, 'mensaje' => 'Credenciales inválidas'];
        }
        
        if ($usuario['estado'] !== 'activo') {
            return ['exito' => false, 'mensaje' => 'Usuario inactivo o suspendido'];
        }
        
        if (!password_verify($contraseña, $usuario['contraseña'])) {
            return ['exito' => false, 'mensaje' => 'Credenciales inválidas'];
        }
        
        // Establecer sesión
        $_SESSION['id_usuario'] = $usuario['id_usuario'];
        $_SESSION['nombre'] = $usuario['nombre'];
        $_SESSION['apellido'] = $usuario['apellido'];
        $_SESSION['email'] = $usuario['email'];
        $_SESSION['rol'] = $usuario['rol'];
        $_SESSION['curso_division'] = $usuario['curso_division'];
        $_SESSION['ultimo_acceso'] = date('Y-m-d H:i:s');
        
        // Registrar en historial
        $this->registrarHistorial(
            $usuario['id_usuario'],
            'login',
            'Usuario ha iniciado sesión',
            $_SERVER['REMOTE_ADDR'] ?? 'DESCONOCIDO'
        );
        
        return ['exito' => true, 'mensaje' => 'Login exitoso', 'usuario' => $usuario];
    }
    
    /**
     * Registrar nuevo usuario
     */
    public function registrarUsuario($datos) {
        // Validaciones de entrada
        $nombre = trim($datos['nombre'] ?? '');
        $apellido = trim($datos['apellido'] ?? '');
        $email = filter_var($datos['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $contraseña = $datos['contraseña'] ?? '';
        
        if (empty($nombre) || empty($apellido) || !$email || empty($contraseña)) {
            return ['exito' => false, 'mensaje' => 'Todos los campos son requeridos'];
        }
        
        if (strlen($nombre) < 2 || strlen($nombre) > 50) {
            return ['exito' => false, 'mensaje' => 'Nombre debe tener entre 2 y 50 caracteres'];
        }
        
        if (strlen($contraseña) < 6 || strlen($contraseña) > 128) {
            return ['exito' => false, 'mensaje' => 'Contraseña debe tener mínimo 6 caracteres'];
        }
        
        // Verificar si email existe
        if ($this->modelo->obtenerPorEmail($email)) {
            return ['exito' => false, 'mensaje' => 'Email ya registrado'];
        }
        
        // Preparar datos
        $datos_procesados = [
            'nombre' => $nombre,
            'apellido' => $apellido,
            'email' => $email,
            'contraseña' => password_hash($contraseña, PASSWORD_BCRYPT),
            'rol' => in_array($datos['rol'] ?? '', ['alumno', 'profesor']) ? $datos['rol'] : 'alumno',
            'curso_division' => $datos['rol'] === 'alumno' ? ($datos['curso_division'] ?? null) : null,
            'estado' => 'activo',
            'fecha_registro' => date('Y-m-d H:i:s')
        ];
        
        // Crear usuario
        $resultado = $this->modelo->crear($datos_procesados);
        
        if ($resultado) {
            // Crear reputación inicial
            $this->crearReputacionInicial($resultado);
            
            // Registrar en historial
            $this->registrarHistorial(
                $resultado,
                'registro',
                'Nuevo usuario registrado',
                $_SERVER['REMOTE_ADDR'] ?? 'DESCONOCIDO'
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
