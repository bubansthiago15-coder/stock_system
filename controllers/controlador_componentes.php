<?php
/**
 * Controlador de Componentes
 * Gestiona la lógica de componentes electrónicos
 */

class ControladorComponentes {
    private $modelo;
    
    public function __construct($modelo) {
        $this->modelo = $modelo;
    }
    
    /**
     * Crear nuevo componente
     */
    public function crearComponente($datos) {
        // Validaciones
        if (empty($datos['nombre']) || empty($datos['cantidad_disponible'])) {
            return [
                'success' => false,
                'mensaje' => 'El nombre y cantidad son obligatorios'
            ];
        }
        
        if ($datos['cantidad_disponible'] < 0) {
            return [
                'success' => false,
                'mensaje' => 'La cantidad no puede ser negativa'
            ];
        }
        
        // Procesar imagen
        $imagen_url = null;
        if (!empty($_FILES['imagen']['name'])) {
            $imagen_url = $this->subirImagen($_FILES['imagen']);
            if (!$imagen_url) {
                return [
                    'success' => false,
                    'mensaje' => 'Error al subir la imagen'
                ];
            }
        }
        
        $datos['imagen'] = $imagen_url;
        $datos['cantidad_total'] = $datos['cantidad_disponible'];
        
        // Crear componente
        $resultado = $this->modelo->crearComponente($datos);
        
        if ($resultado) {
            // Registrar en historial
            registrarHistorial(
                $_SESSION['id_usuario'],
                'crear_componente',
                'Componente creado: ' . $datos['nombre'],
                'componentes',
                $resultado
            );
            
            return [
                'success' => true,
                'mensaje' => 'Componente creado exitosamente',
                'id' => $resultado
            ];
        }
        
        return [
            'success' => false,
            'mensaje' => 'Error al crear el componente'
        ];
    }
    
    /**
     * Obtener todos los componentes visible para el usuario
     */
    public function obtenerComponentes($filtros = []) {
        $usuario_id = $_SESSION['id_usuario'] ?? null;
        $rol_usuario = $_SESSION['rol'] ?? 'alumno';
        $curso_usuario = $_SESSION['curso_division'] ?? null;
        
        return $this->modelo->obtenerComponentesVisibles(
            $usuario_id,
            $rol_usuario,
            $curso_usuario,
            $filtros
        );
    }
    
    /**
     * Obtener detalle de componente
     */
    public function obtenerComponente($id) {
        return $this->modelo->obtenerComponente($id);
    }
    
    /**
     * Editar componente
     */
    public function editarComponente($id, $datos) {
        // Verificar permisos
        $componente = $this->modelo->obtenerComponente($id);
        
        if (!$componente) {
            return [
                'success' => false,
                'mensaje' => 'Componente no encontrado'
            ];
        }
        
        // Verificar que sea el propietario o admin
        if ($componente['id_propietario'] != $_SESSION['id_usuario'] && $_SESSION['rol'] != 'administrador') {
            return [
                'success' => false,
                'mensaje' => 'No tienes permiso para editar este componente'
            ];
        }
        
        // Procesar imagen si se carga una nueva
        if (!empty($_FILES['imagen']['name'])) {
            $imagen_url = $this->subirImagen($_FILES['imagen']);
            if ($imagen_url) {
                $datos['imagen'] = $imagen_url;
            }
        }
        
        $resultado = $this->modelo->editarComponente($id, $datos);
        
        if ($resultado) {
            registrarHistorial(
                $_SESSION['id_usuario'],
                'editar_componente',
                'Componente actualizado: ' . $componente['nombre'],
                'componentes',
                $id
            );
            
            return [
                'success' => true,
                'mensaje' => 'Componente actualizado exitosamente'
            ];
        }
        
        return [
            'success' => false,
            'mensaje' => 'Error al actualizar el componente'
        ];
    }
    
    /**
     * Eliminar componente
     */
    public function eliminarComponente($id) {
        $componente = $this->modelo->obtenerComponente($id);
        
        if (!$componente) {
            return [
                'success' => false,
                'mensaje' => 'Componente no encontrado'
            ];
        }
        
        // Verificar permisos
        if ($componente['id_propietario'] != $_SESSION['id_usuario'] && $_SESSION['rol'] != 'administrador') {
            return [
                'success' => false,
                'mensaje' => 'No tienes permiso para eliminar este componente'
            ];
        }
        
        // Verificar que no hay préstamos activos
        $prestamos_activos = $this->modelo->verificarPrestamosActivos('componente', $id);
        if ($prestamos_activos > 0) {
            return [
                'success' => false,
                'mensaje' => 'No puedes eliminar un componente con préstamos activos'
            ];
        }
        
        $resultado = $this->modelo->eliminarComponente($id);
        
        if ($resultado) {
            registrarHistorial(
                $_SESSION['id_usuario'],
                'eliminar_componente',
                'Componente eliminado: ' . $componente['nombre'],
                'componentes',
                $id
            );
            
            return [
                'success' => true,
                'mensaje' => 'Componente eliminado exitosamente'
            ];
        }
        
        return [
            'success' => false,
            'mensaje' => 'Error al eliminar el componente'
        ];
    }
    
    /**
     * Buscar componentes
     */
    public function buscarComponentes($termino, $pagina = 1) {
        $usuario_id = $_SESSION['id_usuario'] ?? null;
        $rol_usuario = $_SESSION['rol'] ?? 'alumno';
        $curso_usuario = $_SESSION['curso_division'] ?? null;
        
        return $this->modelo->buscarComponentes(
            $termino,
            $usuario_id,
            $rol_usuario,
            $curso_usuario,
            $pagina
        );
    }
    
    /**
     * Obtener componentes del usuario
     */
    public function obtenerMisComponentes() {
        return $this->modelo->obtenerComponentesPropietario($_SESSION['id_usuario']);
    }
    
    /**
     * Cambiar disponibilidad de componente
     */
    public function cambiarDisponibilidad($id, $cantidad) {
        $componente = $this->modelo->obtenerComponente($id);
        
        if (!$componente) {
            return [
                'success' => false,
                'mensaje' => 'Componente no encontrado'
            ];
        }
        
        if ($cantidad < 0 || $cantidad > $componente['cantidad_total']) {
            return [
                'success' => false,
                'mensaje' => 'Cantidad inválida'
            ];
        }
        
        $resultado = $this->modelo->actualizarDisponibilidad($id, $cantidad);
        
        if ($resultado) {
            // Generar alerta si stock es bajo
            if ($cantidad <= 2) {
                generarAlerta(
                    null,
                    'stock_bajo',
                    'Stock bajo: ' . $componente['nombre'] . ' (Disponible: ' . $cantidad . ')',
                    'alta',
                    $id,
                    'componente'
                );
            }
            
            return [
                'success' => true,
                'mensaje' => 'Disponibilidad actualizada'
            ];
        }
        
        return [
            'success' => false,
            'mensaje' => 'Error al actualizar disponibilidad'
        ];
    }
    
    /**
     * Subir imagen
     */
    private function subirImagen($archivo) {
        $directorio = __DIR__ . '/../uploads/componentes/';
        
        if (!is_dir($directorio)) {
            mkdir($directorio, 0755, true);
        }
        
        $tipos_permitidos = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        
        if (!in_array($archivo['type'], $tipos_permitidos)) {
            return false;
        }
        
        if ($archivo['size'] > 5000000) { // 5MB
            return false;
        }
        
        $nombre_archivo = uniqid('comp_') . '_' . time() . '.' . pathinfo($archivo['name'], PATHINFO_EXTENSION);
        $ruta_completa = $directorio . $nombre_archivo;
        
        if (move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
            return 'uploads/componentes/' . $nombre_archivo;
        }
        
        return false;
    }
}
?>
