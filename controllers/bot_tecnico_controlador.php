<?php
/**
 * STOCK SYSTEM - CONTROLADOR DEL BOT IA TÉCNICO
 * controllers/bot_tecnico_controlador.php
 * 
 * Maneja la lógica del bot IA técnico para recomendaciones
 */

require_once dirname(__DIR__) . '/models/componentes_modelo.php';
require_once dirname(__DIR__) . '/models/herramientas_modelo.php';

class BotTecnicoControlador {
    
    private $modeloComponentes;
    private $modeloHerramientas;
    
    // Base de conocimiento de proyectos
    private $basesProyectos = [
        'riego' => [
            'titulo' => 'Sistema de Riego Automático',
            'componentes' => ['Arduino UNO', 'Sensor Ultrasónico', 'Relay', 'Fuente 5V'],
            'descripcion' => 'Sistema inteligente para controlar riego automático'
        ],
        'robotica' => [
            'titulo' => 'Brazo Robótico',
            'componentes' => ['Arduino UNO', 'Servomotor', 'Estructura Metálica'],
            'descripcion' => 'Brazo robótico educativo con control manual'
        ],
        'meteorologia' => [
            'titulo' => 'Estación Meteorológica',
            'componentes' => ['Arduino UNO', 'Sensor Temperatura', 'Sensor Humedad', 'Sensor Presión'],
            'descripcion' => 'Monitoreo de parámetros climáticos en tiempo real'
        ],
        'alarma' => [
            'titulo' => 'Sistema de Alarma',
            'componentes' => ['Arduino UNO', 'Sensor Movimiento', 'Buzzer', 'LED'],
            'descripcion' => 'Sistema de alarma con detección de movimiento'
        ],
        'led' => [
            'titulo' => 'Cubo LED RGB',
            'componentes' => ['Arduino UNO', 'LED RGB', 'Resistencia', 'Buzzer'],
            'descripcion' => 'Cubo LED programable con efectos de luz'
        ]
    ];
    
    public function __construct() {
        $this->modeloComponentes = new ComponentesModelo();
        $this->modeloHerramientas = new HerramientasModelo();
    }
    
    /**
     * Procesar consulta del bot
     */
    public function procesarConsulta($id_usuario, $consulta) {
        // Guardar consulta en historial
        $this->guardarConsulta($id_usuario, $consulta);
        
        // Normalizar consulta
        $consulta_normalizada = strtolower(trim($consulta));
        
        // Detectar tipo de consulta
        if ($this->contiene($consulta_normalizada, ['necesito', 'quiero', 'busco', 'que necesito'])) {
            $respuesta = $this->buscarComponentes($consulta_normalizada);
        } elseif ($this->contiene($consulta_normalizada, ['proyecto', 'que puedo', 'idea'])) {
            $respuesta = $this->sugerirProyectos($consulta_normalizada);
        } elseif ($this->contiene($consulta_normalizada, ['compatible', 'funciona', 'usar con'])) {
            $respuesta = $this->recomendarCompatibles($consulta_normalizada);
        } elseif ($this->contiene($consulta_normalizada, ['tutorial', 'como', 'ayuda'])) {
            $respuesta = $this->obtenerAyuda($consulta_normalizada);
        } else {
            $respuesta = $this->buscarComponentes($consulta_normalizada);
        }
        
        // Guardar respuesta
        $this->guardarRespuesta($id_usuario, $consulta, $respuesta);
        
        return $respuesta;
    }
    
    /**
     * Buscar componentes relevantes
     */
    private function buscarComponentes($termino) {
        // Extraer palabras clave
        $palabras_clave = $this->extraerPalabras($termino);
        
        $componentes = [];
        
        foreach ($palabras_clave as $palabra) {
            $resultados = $this->modeloComponentes->buscar($palabra);
            $componentes = array_merge($componentes, $resultados);
        }
        
        // Eliminar duplicados
        $componentes = array_unique($componentes, SORT_REGULAR);
        
        if (empty($componentes)) {
            return [
                'tipo' => 'info',
                'titulo' => 'No encontré componentes exactos',
                'mensaje' => 'Los materiales que buscos no están disponibles en este momento. ¿Quieres ver otros componentes disponibles?',
                'datos' => []
            ];
        }
        
        return [
            'tipo' => 'componentes',
            'titulo' => 'Componentes disponibles',
            'mensaje' => 'Aquí están los componentes que encontré para ti:',
            'datos' => array_slice($componentes, 0, 5)
        ];
    }
    
    /**
     * Sugerir proyectos
     */
    private function sugerirProyectos($termino) {
        $proyectos_sugeridos = [];
        
        foreach ($this->basesProyectos as $clave => $proyecto) {
            if (strpos($termino, $clave) !== false) {
                $proyectos_sugeridos[] = $proyecto;
            }
        }
        
        if (empty($proyectos_sugeridos)) {
            // Retornar proyectos aleatorios
            $claves = array_keys($this->basesProyectos);
            $clave_aleatoria = $claves[array_rand($claves)];
            $proyectos_sugeridos[] = $this->basesProyectos[$clave_aleatoria];
        }
        
        return [
            'tipo' => 'proyectos',
            'titulo' => 'Proyectos sugeridos',
            'mensaje' => 'Aquí están proyectos que podrías realizar:',
            'datos' => $proyectos_sugeridos
        ];
    }
    
    /**
     * Recomendar componentes compatibles
     */
    private function recomendarCompatibles($termino) {
        // Definir compatibilidades básicas
        $compatibilidades = [
            'arduino' => [
                'Sensor Ultrasónico',
                'Relay',
                'Fuente 5V',
                'Servomotor',
                'LED RGB'
            ],
            'servo' => [
                'Arduino UNO',
                'Fuente 5V',
                'Resistencia'
            ],
            'sensor' => [
                'Arduino UNO',
                'LED',
                'Relay'
            ]
        ];
        
        $componentes_compatibles = [];
        
        foreach ($compatibilidades as $componente => $compatibles) {
            if (strpos($termino, $componente) !== false) {
                foreach ($compatibles as $nombre) {
                    $resultados = $this->modeloComponentes->buscar($nombre);
                    if ($resultados) {
                        $componentes_compatibles = array_merge($componentes_compatibles, $resultados);
                    }
                }
                break;
            }
        }
        
        if (empty($componentes_compatibles)) {
            return [
                'tipo' => 'info',
                'titulo' => 'No encontré información',
                'mensaje' => 'No tengo información de compatibilidad para ese componente.',
                'datos' => []
            ];
        }
        
        return [
            'tipo' => 'componentes',
            'titulo' => 'Componentes compatibles',
            'mensaje' => 'Estos componentes funcionan bien juntos:',
            'datos' => array_unique($componentes_compatibles, SORT_REGULAR)
        ];
    }
    
    /**
     * Obtener ayuda y tutoriales
     */
    private function obtenerAyuda($termino) {
        $tutoriales = [
            'arduino' => 'Arduino es una plataforma de programación de hardware abierto. Es perfecta para proyectos educativos.',
            'sensor' => 'Los sensores permiten detectar cambios en el ambiente. Se conectan a Arduino para procesarlos.',
            'led' => 'Los LEDs son diodos emisores de luz. Se pueden controlar digitalmente desde Arduino.',
            'servo' => 'Los servomotores permiten control preciso de movimiento. Ideales para proyectos de robótica.',
            'relay' => 'Un relay es un interruptor electrónico que permite controlar circuitos de alta potencia desde Arduino.'
        ];
        
        $respuesta_ayuda = '';
        
        foreach ($tutoriales as $tema => $explicacion) {
            if (strpos($termino, $tema) !== false) {
                $respuesta_ayuda = $explicacion;
                break;
            }
        }
        
        if (empty($respuesta_ayuda)) {
            $respuesta_ayuda = 'Soy tu asistente técnico. Puedo ayudarte a:
            • Buscar componentes
            • Recomendar proyectos
            • Explicar compatibilidades
            • Dar tutoriales básicos';
        }
        
        return [
            'tipo' => 'info',
            'titulo' => 'Información técnica',
            'mensaje' => $respuesta_ayuda,
            'datos' => []
        ];
    }
    
    /**
     * Verificar si la cadena contiene alguna de las palabras
     */
    private function contiene($cadena, $palabras) {
        foreach ($palabras as $palabra) {
            if (strpos($cadena, $palabra) !== false) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * Extraer palabras clave de la consulta
     */
    private function extraerPalabras($cadena) {
        // Palabras a ignorar
        $stopwords = ['el', 'la', 'de', 'que', 'y', 'es', 'para', 'un', 'una'];
        
        $palabras = explode(' ', $cadena);
        $palabras_filtradas = [];
        
        foreach ($palabras as $palabra) {
            if (!in_array($palabra, $stopwords) && strlen($palabra) > 2) {
                $palabras_filtradas[] = $palabra;
            }
        }
        
        return $palabras_filtradas;
    }
    
    /**
     * Guardar consulta
     */
    private function guardarConsulta($id_usuario, $consulta) {
        global $pdo;
        $stmt = $pdo->prepare("
            INSERT INTO consulta_bot (id_usuario, consulta, fecha_hora)
            VALUES (?, ?, NOW())
        ");
        return $stmt->execute([$id_usuario, $consulta]);
    }
    
    /**
     * Guardar respuesta
     */
    private function guardarRespuesta($id_usuario, $consulta, $respuesta) {
        global $pdo;
        $respuesta_json = json_encode($respuesta);
        
        $stmt = $pdo->prepare("
            UPDATE consulta_bot
            SET respuesta = ?, tipo_consulta = ?
            WHERE id_usuario = ? AND consulta = ?
            ORDER BY id_consulta DESC
            LIMIT 1
        ");
        return $stmt->execute([$respuesta_json, $respuesta['tipo'], $id_usuario, $consulta]);
    }
}

?>
