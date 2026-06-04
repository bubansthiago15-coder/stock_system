<?php
/**
 * Controlador de Préstamos
 * Gestiona solicitudes y préstamos de componentes y herramientas
 */

class ControladorPrestamos {
    private $modelo;
    
    public function __construct($modelo) {
        $this->modelo = $modelo;
    }
    
    /**
     * Crear solicitud de préstamo
     */
    public function crearSolicitudPrestamo($datos) {
        // Validaciones
        if (empty($datos['tipo_item']) || empty($datos['id_item']) || empty($datos['cantidad'])) {
            return [
                'success' => false,
                'mensaje' => 'Datos incompletos'
            ];
        }
        
        if ($datos['cantidad'] < 1) {
            return [
                'success' => false,
                'mensaje' => 'La cantidad debe ser mayor a 0'
            ];
        }
        
        // Verificar que el item existe
        $item = $this->modelo->obtenerItem($datos['tipo_item'], $datos['id_item']);
        if (!$item) {
            return [
                'success' => false,
                'mensaje' => 'El item no existe'
            ];
        }
        
        // Verificar disponibilidad
        if ($item['cantidad_disponible'] < $datos['cantidad']) {
            return [
                'success' => false,
                'mensaje' => 'Stock insuficiente. Disponible: ' . $item['cantidad_disponible']
            ];
        }
        
        // Verificar si el usuario no tiene préstamos muy atrasados
        $prestamos_atrasados = $this->modelo->contarPrestamosAtrasados($_SESSION['id_usuario']);
        if ($prestamos_atrasados > 2) {
            return [
                'success' => false,
                'mensaje' => 'No puedes hacer préstamos mientras tengas más de 2 préstamos atrasados'
            ];
        }
        
        // Crear solicitud
        $datos['id_usuario_solicitante'] = $_SESSION['id_usuario'];
        $resultado = $this->modelo->crearSolicitudPrestamo($datos);
        
        if ($resultado) {
            // Según el modo de préstamo, procesar automáticamente o generar notificación
            $accion_tomada = $this->procesarSolicitud($resultado, $item, $datos);
            
            registrarHistorial(
                $_SESSION['id_usuario'],
                'crear_solicitud_prestamo',
                'Solicitud de préstamo creada para: ' . $item['nombre'],
                'solicitud_prestamo',
                $resultado
            );
            
            return [
                'success' => true,
                'mensaje' => 'Solicitud de préstamo creada',
                'id_solicitud' => $resultado,
                'accion' => $accion_tomada
            ];
        }
        
        return [
            'success' => false,
            'mensaje' => 'Error al crear la solicitud'
        ];
    }
    
    /**
     * Procesar solicitud según modo de préstamo
     */
    private function procesarSolicitud($id_solicitud, $item, $datos) {
        if ($item['modo_prestamo'] == 'automatico') {
            // Aprobar automáticamente y crear préstamo
            $this->aprobarSolicitud($id_solicitud);
            return 'aprobada_automaticamente';
        } elseif ($item['modo_prestamo'] == 'requiere_aprobacion') {
            // Notificar al propietario
            $this->notificarPropietario($id_solicitud, $item);
            return 'pendiente_aprobacion';
        } else { // privado
            // Rechazar automáticamente
            $this->rechazarSolicitud($id_solicitud, 'Item privado - acceso denegado');
            return 'rechazada_automaticamente';
        }
    }
    
    /**
     * Aprobar solicitud de préstamo
     */
    public function aprobarSolicitud($id_solicitud, $aprobador_id = null) {
        $solicitud = $this->modelo->obtenerSolicitud($id_solicitud);
        
        if (!$solicitud) {
            return [
                'success' => false,
                'mensaje' => 'Solicitud no encontrada'
            ];
        }
        
        // Verificar permisos
        $item = $this->modelo->obtenerItem($solicitud['tipo_item'], $solicitud['id_item']);
        
        if ($item['id_propietario'] != $_SESSION['id_usuario'] && 
            $_SESSION['rol'] != 'administrador' &&
            $_SESSION['rol'] != 'profesor') {
            return [
                'success' => false,
                'mensaje' => 'No tienes permiso para aprobar esta solicitud'
            ];
        }
        
        // Crear préstamo
        $fecha_devolucion = date('Y-m-d', strtotime('+7 days')); // Préstamo de 7 días por defecto
        
        $datos_prestamo = [
            'id_usuario' => $solicitud['id_usuario_solicitante'],
            'id_solicitud' => $id_solicitud,
            'fecha_devolucion_estimada' => $fecha_devolucion,
            'id_profesor_responsable' => $_SESSION['rol'] == 'profesor' ? $_SESSION['id_usuario'] : null
        ];
        
        $id_prestamo = $this->modelo->crearPrestamo($datos_prestamo);
        
        if ($id_prestamo) {
            // Crear detalle del préstamo
            $this->modelo->crearDetallePrestamo([
                'id_prestamo' => $id_prestamo,
                'tipo_item' => $solicitud['tipo_item'],
                'id_item' => $solicitud['id_item'],
                'cantidad' => $solicitud['cantidad'],
                'estado_item' => $item['estado']
            ]);
            
            // Actualizar disponibilidad
            $nueva_disponibilidad = $item['cantidad_disponible'] - $solicitud['cantidad'];
            $this->modelo->actualizarDisponibilidad($solicitud['tipo_item'], $solicitud['id_item'], $nueva_disponibilidad);
            
            // Actualizar solicitud
            $this->modelo->actualizarEstadoSolicitud($id_solicitud, 'aprobada', $_SESSION['id_usuario']);
            
            // Registrar en historial
            registrarHistorial(
                $_SESSION['id_usuario'],
                'aprobar_solicitud_prestamo',
                'Solicitud de préstamo aprobada',
                'solicitud_prestamo',
                $id_solicitud
            );
            
            // Generar notificación para el usuario
            generarNotificacion(
                $solicitud['id_usuario_solicitante'],
                'Solicitud Aprobada',
                'Tu solicitud de préstamo ha sido aprobada. Recoge el material en el laboratorio.',
                'prestamo',
                'solicitud'
            );
            
            // Generar alerta de préstamo activo
            generarAlerta(
                $solicitud['id_usuario_solicitante'],
                'prestamo_activo',
                'Préstamo activo: ' . $item['nombre'] . '. Vencimiento: ' . $fecha_devolucion,
                'media',
                $id_prestamo,
                'prestamo'
            );
            
            return [
                'success' => true,
                'mensaje' => 'Solicitud aprobada y préstamo creado',
                'id_prestamo' => $id_prestamo
            ];
        }
        
        return [
            'success' => false,
            'mensaje' => 'Error al crear el préstamo'
        ];
    }
    
    /**
     * Rechazar solicitud de préstamo
     */
    public function rechazarSolicitud($id_solicitud, $motivo = '') {
        $solicitud = $this->modelo->obtenerSolicitud($id_solicitud);
        
        if (!$solicitud) {
            return [
                'success' => false,
                'mensaje' => 'Solicitud no encontrada'
            ];
        }
        
        $resultado = $this->modelo->actualizarEstadoSolicitud(
            $id_solicitud, 
            'rechazada', 
            $_SESSION['id_usuario'],
            $motivo
        );
        
        if ($resultado) {
            // Notificar al usuario
            generarNotificacion(
                $solicitud['id_usuario_solicitante'],
                'Solicitud Rechazada',
                'Tu solicitud de préstamo ha sido rechazada. Motivo: ' . $motivo,
                'prestamo',
                'solicitud'
            );
            
            registrarHistorial(
                $_SESSION['id_usuario'],
                'rechazar_solicitud_prestamo',
                'Solicitud de préstamo rechazada',
                'solicitud_prestamo',
                $id_solicitud
            );
            
            return [
                'success' => true,
                'mensaje' => 'Solicitud rechazada'
            ];
        }
        
        return [
            'success' => false,
            'mensaje' => 'Error al rechazar la solicitud'
        ];
    }
    
    /**
     * Devolver préstamo
     */
    public function devolverPrestamo($id_prestamo, $estado_item = 'nuevo', $condicion = '') {
        $prestamo = $this->modelo->obtenerPrestamo($id_prestamo);
        
        if (!$prestamo) {
            return [
                'success' => false,
                'mensaje' => 'Préstamo no encontrado'
            ];
        }
        
        if ($prestamo['id_usuario'] != $_SESSION['id_usuario'] && $_SESSION['rol'] != 'administrador') {
            return [
                'success' => false,
                'mensaje' => 'No tienes permiso para devolver este préstamo'
            ];
        }
        
        // Obtener detalles del préstamo
        $detalles = $this->modelo->obtenerDetallePrestamo($id_prestamo);
        
        // Procesar devolución de cada item
        foreach ($detalles as $detalle) {
            $item = $this->modelo->obtenerItem($detalle['tipo_item'], $detalle['id_item']);
            
            // Actualizar disponibilidad
            $nueva_disponibilidad = $item['cantidad_disponible'] + $detalle['cantidad'];
            $this->modelo->actualizarDisponibilidad(
                $detalle['tipo_item'], 
                $detalle['id_item'], 
                $nueva_disponibilidad
            );
            
            // Si el estado cambió a dañado, registrar reporte
            if ($estado_item == 'dañado') {
                $this->modelo->reportarDaño([
                    'id_prestamo' => $id_prestamo,
                    'tipo_item' => $detalle['tipo_item'],
                    'id_item' => $detalle['id_item'],
                    'id_usuario_reportador' => $_SESSION['id_usuario'],
                    'id_usuario_responsable' => $prestamo['id_usuario'],
                    'descripcion' => $condicion,
                    'nivel_daño' => 'medio'
                ]);
                
                // Reducir reputación del usuario
                $this->reducirReputacion($prestamo['id_usuario'], 30, 'Material dañado', 'daño', $id_prestamo);
                
                // Generar alerta
                generarAlerta(
                    $prestamo['id_usuario'],
                    'material_dañado',
                    'Material dañado reportado: ' . $item['nombre'],
                    'alta',
                    $id_prestamo,
                    'prestamo'
                );
            }
        }
        
        // Actualizar préstamo
        $resultado = $this->modelo->actualizarPrestamo($id_prestamo, [
            'estado' => 'devuelto',
            'fecha_devolucion_real' => date('Y-m-d H:i:s')
        ]);
        
        if ($resultado) {
            // Calcular reputación
            $ahora = new DateTime();
            $devolucion_estimada = new DateTime($prestamo['fecha_devolucion_estimada']);
            
            if ($ahora <= $devolucion_estimada && $estado_item != 'dañado') {
                // Devolución a tiempo
                $this->aumentarReputacion($prestamo['id_usuario'], 10, 'Devolución a tiempo', 'prestamo', $id_prestamo);
            } else {
                // Devolución atrasada
                $dias_atraso = $ahora->diff($devolucion_estimada)->days;
                $puntos_restar = $dias_atraso * 5;
                $this->reducirReputacion($prestamo['id_usuario'], $puntos_restar, 'Devolución atrasada', 'atrasado', $id_prestamo);
            }
            
            registrarHistorial(
                $_SESSION['id_usuario'],
                'devolver_prestamo',
                'Préstamo devuelto',
                'prestamo',
                $id_prestamo
            );
            
            return [
                'success' => true,
                'mensaje' => 'Préstamo devuelto exitosamente'
            ];
        }
        
        return [
            'success' => false,
            'mensaje' => 'Error al procesar la devolución'
        ];
    }
    
    /**
     * Obtener solicitudes pendientes del usuario
     */
    public function obtenerSolicitudesPendientes() {
        return $this->modelo->obtenerSolicitudesPendientes($_SESSION['id_usuario']);
    }
    
    /**
     * Obtener mis préstamos
     */
    public function obtenerMisPrestamos() {
        return $this->modelo->obtenerPrestamosUsuario($_SESSION['id_usuario']);
    }
    
    /**
     * Aumentar reputación
     */
    private function aumentarReputacion($id_usuario, $puntos, $motivo, $tipo_ref, $ref_id) {
        $this->modelo->actualizarPuntos($id_usuario, $puntos, 'positivo', $motivo, $tipo_ref, $ref_id);
        $this->actualizarNivelReputacion($id_usuario);
    }
    
    /**
     * Reducir reputación
     */
    private function reducirReputacion($id_usuario, $puntos, $motivo, $tipo_ref, $ref_id) {
        $this->modelo->actualizarPuntos($id_usuario, -$puntos, 'negativo', $motivo, $tipo_ref, $ref_id);
        $this->actualizarNivelReputacion($id_usuario);
    }
    
    /**
     * Actualizar nivel de reputación
     */
    private function actualizarNivelReputacion($id_usuario) {
        $reputacion = $this->modelo->obtenerReputacion($id_usuario);
        
        $nivel = 'bronce';
        if ($reputacion['puntos_totales'] >= 300) {
            $nivel = 'platino';
        } elseif ($reputacion['puntos_totales'] >= 200) {
            $nivel = 'oro';
        } elseif ($reputacion['puntos_totales'] >= 100) {
            $nivel = 'plata';
        }
        
        $this->modelo->actualizarNivel($id_usuario, $nivel);
    }
    
    /**
     * Notificar al propietario
     */
    private function notificarPropietario($id_solicitud, $item) {
        generarNotificacion(
            $item['id_propietario'],
            'Nueva Solicitud de Préstamo',
            'Tienes una nueva solicitud de préstamo para: ' . $item['nombre'],
            'solicitud',
            'solicitud'
        );
    }
}
?>
