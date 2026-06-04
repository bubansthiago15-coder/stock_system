<?php
/**
 * STOCK SYSTEM - CONTROLADOR DE PRÉSTAMOS
 * controllers/prestamos_controlador.php
 * 
 * Maneja la lógica completa de préstamos, solicitudes y devoluciones
 */

require_once dirname(__DIR__) . '/models/prestamos_modelo.php';
require_once dirname(__DIR__) . '/models/componentes_modelo.php';
require_once dirname(__DIR__) . '/models/herramientas_modelo.php';

class PrestamosControlador {
    
    private $modelo;
    private $modeloComponentes;
    private $modeloHerramientas;
    
    public function __construct() {
        $this->modelo = new PrestamosModelo();
        $this->modeloComponentes = new ComponentesModelo();
        $this->modeloHerramientas = new HerramientasModelo();
    }
    
    /**
     * Solicitar préstamo
     */
    public function solicitarPrestamo($id_usuario, $tipo_item, $id_item, $cantidad) {
        // Validar item existe
        if ($tipo_item === 'componente') {
            $item = $this->modeloComponentes->obtenerPorId($id_item);
        } else {
            $item = $this->modeloHerramientas->obtenerPorId($id_item);
        }
        
        if (!$item) {
            return ['exito' => false, 'mensaje' => 'Item no encontrado'];
        }
        
        // Validar cantidad disponible
        if ($item['cantidad_disponible'] < $cantidad) {
            return ['exito' => false, 'mensaje' => 'Cantidad no disponible'];
        }
        
        // Verificar política de préstamo
        if ($item['modo_prestamo'] === 'privado') {
            return ['exito' => false, 'mensaje' => 'Este item es privado'];
        }
        
        // Crear solicitud
        $id_solicitud = $this->modelo->crearSolicitud([
            'id_usuario_solicitante' => $id_usuario,
            'tipo_item' => $tipo_item,
            'id_item' => $id_item,
            'cantidad' => $cantidad,
            'estado' => 'pendiente'
        ]);
        
        if (!$id_solicitud) {
            return ['exito' => false, 'mensaje' => 'Error al crear solicitud'];
        }
        
        // Si modo es automático, aprobar automáticamente
        if ($item['modo_prestamo'] === 'automatico') {
            $this->aprobarSolicitud($id_solicitud);
            return ['exito' => true, 'mensaje' => 'Préstamo aprobado automáticamente', 'id_solicitud' => $id_solicitud];
        }
        
        // Si requiere aprobación, notificar
        $this->generarAlerta(
            $item['id_propietario'],
            'prestamo_pendiente',
            "Solicitud de préstamo de {$item['nombre']} por {$cantidad} unidad(es)"
        );
        
        return ['exito' => true, 'mensaje' => 'Solicitud de préstamo creada', 'id_solicitud' => $id_solicitud];
    }
    
    /**
     * Aprobar solicitud de préstamo
     */
    public function aprobarSolicitud($id_solicitud) {
        $solicitud = $this->modelo->obtenerSolicitud($id_solicitud);
        
        if (!$solicitud) {
            return ['exito' => false, 'mensaje' => 'Solicitud no encontrada'];
        }
        
        // Actualizar solicitud
        $this->modelo->actualizarSolicitud($id_solicitud, [
            'estado' => 'aprobada',
            'id_aprobador' => $_SESSION['id_usuario'],
            'fecha_respuesta' => date('Y-m-d H:i:s')
        ]);
        
        // Crear préstamo
        $fecha_devolucion = date('Y-m-d H:i:s', strtotime('+7 days'));
        
        $id_prestamo = $this->modelo->crearPrestamo([
            'id_usuario' => $solicitud['id_usuario_solicitante'],
            'id_solicitud' => $id_solicitud,
            'fecha_prestamo' => date('Y-m-d H:i:s'),
            'fecha_devolucion_estimada' => $fecha_devolucion,
            'estado' => 'pendiente'
        ]);
        
        // Crear detalle préstamo
        $this->modelo->crearDetallePrestamo([
            'id_prestamo' => $id_prestamo,
            'tipo_item' => $solicitud['tipo_item'],
            'id_item' => $solicitud['id_item'],
            'cantidad' => $solicitud['cantidad'],
            'estado_item' => 'bueno'
        ]);
        
        // Reducir cantidad disponible
        if ($solicitud['tipo_item'] === 'componente') {
            $this->modeloComponentes->reducirCantidad($solicitud['id_item'], $solicitud['cantidad']);
        } else {
            $this->modeloHerramientas->reducirCantidad($solicitud['id_item'], $solicitud['cantidad']);
        }
        
        // Registrar historial
        $this->registrarHistorial(
            $solicitud['id_usuario_solicitante'],
            'prestamo_aprobado',
            'Préstamo #{id} aprobado',
            $_SERVER['REMOTE_ADDR']
        );
        
        return ['exito' => true, 'mensaje' => 'Solicitud aprobada', 'id_prestamo' => $id_prestamo];
    }
    
    /**
     * Rechazar solicitud de préstamo
     */
    public function rechazarSolicitud($id_solicitud, $comentario = '') {
        $solicitud = $this->modelo->obtenerSolicitud($id_solicitud);
        
        if (!$solicitud) {
            return ['exito' => false, 'mensaje' => 'Solicitud no encontrada'];
        }
        
        $this->modelo->actualizarSolicitud($id_solicitud, [
            'estado' => 'rechazada',
            'id_aprobador' => $_SESSION['id_usuario'],
            'fecha_respuesta' => date('Y-m-d H:i:s'),
            'comentario' => $comentario
        ]);
        
        // Generar alerta para el usuario
        $this->generarAlerta(
            $solicitud['id_usuario_solicitante'],
            'prestamo_rechazado',
            'Tu solicitud de préstamo ha sido rechazada'
        );
        
        return ['exito' => true, 'mensaje' => 'Solicitud rechazada'];
    }
    
    /**
     * Registrar devolución
     */
    public function registrarDevolucion($id_prestamo, $detalles) {
        $prestamo = $this->modelo->obtenerPrestamo($id_prestamo);
        
        if (!$prestamo) {
            return ['exito' => false, 'mensaje' => 'Préstamo no encontrado'];
        }
        
        // Actualizar estado del préstamo
        $this->modelo->actualizarPrestamo($id_prestamo, [
            'estado' => 'devuelto',
            'fecha_devolucion_real' => date('Y-m-d H:i:s')
        ]);
        
        // Actualizar detalles de devolución
        foreach ($detalles as $detalle) {
            $this->modelo->actualizarDetallePrestamo($detalle['id_detalle'], [
                'estado_item' => $detalle['estado_item'],
                'observaciones_devolucion' => $detalle['observaciones'] ?? ''
            ]);
            
            // Obtener detalle original
            $detalleOriginal = $this->modelo->obtenerDetallePrestamo($detalle['id_detalle']);
            
            // Aumentar cantidad disponible
            if ($detalleOriginal['tipo_item'] === 'componente') {
                $this->modeloComponentes->aumentarCantidad($detalleOriginal['id_item'], $detalleOriginal['cantidad']);
            } else {
                $this->modeloHerramientas->aumentarCantidad($detalleOriginal['id_item'], $detalleOriginal['cantidad']);
            }
            
            // Si item está dañado, cambiar estado
            if ($detalle['estado_item'] === 'dañado') {
                if ($detalleOriginal['tipo_item'] === 'componente') {
                    $this->modeloComponentes->actualizar($detalleOriginal['id_item'], ['estado' => 'dañado']);
                } else {
                    $this->modeloHerramientas->actualizar($detalleOriginal['id_item'], ['estado' => 'dañado']);
                }
                
                // Reducir reputación
                $this->reducirReputacion($prestamo['id_usuario'], 20, 'Daño de material en préstamo');
                
                // Generar alerta
                $this->generarAlerta(
                    $prestamo['id_usuario'],
                    'item_dañado',
                    'Item dañado en devolución de préstamo'
                );
            }
        }
        
        // Aumentar reputación si no hay atrasos
        $dias_atraso = max(0, (strtotime(date('Y-m-d H:i:s')) - strtotime($prestamo['fecha_devolucion_estimada'])) / 86400);
        
        if ($dias_atraso <= 0) {
            $this->aumentarReputacion($prestamo['id_usuario'], 10, 'Devolución a tiempo');
        }
        
        return ['exito' => true, 'mensaje' => 'Devolución registrada'];
    }
    
    /**
     * Obtener préstamos pendientes
     */
    public function obtenerPendientes($id_usuario = null) {
        return $this->modelo->obtenerPendientes($id_usuario);
    }
    
    /**
     * Obtener solicitudes pendientes
     */
    public function obtenerSolicitudesPendientes() {
        return $this->modelo->obtenerSolicitudesPendientes();
    }
    
    /**
     * Aumentar reputación
     */
    private function aumentarReputacion($id_usuario, $puntos, $motivo) {
        global $pdo;
        
        // Actualizar puntos totales
        $stmt = $pdo->prepare("UPDATE reputacion SET puntos_totales = puntos_totales + ? WHERE id_usuario = ?");
        $stmt->execute([$puntos, $id_usuario]);
        
        // Registrar en historial
        $stmt = $pdo->prepare("INSERT INTO puntaje_historial (id_usuario, tipo, puntos, motivo) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id_usuario, 'positivo', $puntos, $motivo]);
        
        // Actualizar nivel
        $this->actualizarNivelReputacion($id_usuario);
    }
    
    /**
     * Reducir reputación
     */
    private function reducirReputacion($id_usuario, $puntos, $motivo) {
        global $pdo;
        
        // Actualizar puntos totales
        $stmt = $pdo->prepare("UPDATE reputacion SET puntos_totales = GREATEST(0, puntos_totales - ?) WHERE id_usuario = ?");
        $stmt->execute([$puntos, $id_usuario]);
        
        // Registrar en historial
        $stmt = $pdo->prepare("INSERT INTO puntaje_historial (id_usuario, tipo, puntos, motivo) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id_usuario, 'negativo', -$puntos, $motivo]);
        
        // Actualizar nivel
        $this->actualizarNivelReputacion($id_usuario);
    }
    
    /**
     * Actualizar nivel de reputación
     */
    private function actualizarNivelReputacion($id_usuario) {
        global $pdo;
        
        $stmt = $pdo->prepare("SELECT puntos_totales FROM reputacion WHERE id_usuario = ?");
        $stmt->execute([$id_usuario]);
        $resultado = $stmt->fetch();
        
        $puntos = $resultado['puntos_totales'];
        $nivel = 'bronce';
        
        if ($puntos >= 500) {
            $nivel = 'platino';
        } elseif ($puntos >= 300) {
            $nivel = 'oro';
        } elseif ($puntos >= 150) {
            $nivel = 'plata';
        }
        
        $stmt = $pdo->prepare("UPDATE reputacion SET nivel = ? WHERE id_usuario = ?");
        $stmt->execute([$nivel, $id_usuario]);
    }
    
    /**
     * Generar alerta
     */
    private function generarAlerta($id_usuario, $tipo_alerta, $mensaje) {
        global $pdo;
        $stmt = $pdo->prepare("
            INSERT INTO alerta (id_usuario, tipo_alerta, mensaje, fecha_generacion, leida)
            VALUES (?, ?, ?, NOW(), 0)
        ");
        return $stmt->execute([$id_usuario, $tipo_alerta, $mensaje]);
    }
    
    /**
     * Registrar historial
     */
    private function registrarHistorial($id_usuario, $accion, $descripcion, $ip) {
        global $pdo;
        $stmt = $pdo->prepare("
            INSERT INTO historial (id_usuario, accion, descripcion, direccion_ip)
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$id_usuario, $accion, $descripcion, $ip]);
    }
}

?>
