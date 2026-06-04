<?php
/**
 * STOCK SYSTEM - BOT TÉCNICO
 * bot_tecnico.php
 * 
 * Interfaz del bot IA técnico
 */

require_once 'config/conexion.php';
require_once 'includes/middleware.php';
require_once 'controllers/bot_tecnico_controlador.php';

verificarAutenticacion();

$usuario = obtenerUsuarioActual();
$botControlador = new BotTecnicoControlador();

// Procesar consulta si es POST
$respuesta_bot = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $consulta = $_POST['consulta'] ?? '';
    
    if (!empty($consulta)) {
        $respuesta_bot = $botControlador->procesarConsulta($usuario['id'], $consulta);
    }
}

// Obtener historial de consultas del usuario
$stmtHistorial = $pdo->prepare("
    SELECT * FROM consulta_bot 
    WHERE id_usuario = ? 
    ORDER BY fecha_hora DESC 
    LIMIT 10
");
$stmtHistorial->execute([$usuario['id']]);
$historial = $stmtHistorial->fetchAll();

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bot Técnico - STOCK SYSTEM</title>
    <link rel="stylesheet" href="assets/css/estilos.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <main class="contenedor-principal">
        <div style="display: grid; grid-template-columns: 1fr 300px; gap: 20px;">
            <!-- Chat Principal -->
            <div class="tarjeta">
                <h1>🤖 Bot Técnico - Asistente Inteligente</h1>
                <p style="color: #666; margin-bottom: 20px;">
                    Pregúntame sobre componentes, proyectos, compatibilidades y mucho más
                </p>

                <!-- Área de chat -->
                <div id="area-chat" style="
                    background: #f9f9f9;
                    border: 1px solid #ddd;
                    border-radius: 8px;
                    height: 400px;
                    overflow-y: auto;
                    padding: 15px;
                    margin-bottom: 20px;
                ">
                    <?php if ($respuesta_bot): ?>
                        <!-- Respuesta del bot -->
                        <div style="
                            background: white;
                            padding: 15px;
                            border-radius: 8px;
                            margin-bottom: 15px;
                            border-left: 4px solid #667eea;
                        ">
                            <div style="display: flex; align-items: flex-start; gap: 10px;">
                                <div style="font-size: 24px;">🤖</div>
                                <div style="flex: 1;">
                                    <strong style="color: #667eea;">Bot Técnico</strong>
                                    <p style="margin: 5px 0 0 0; color: #333;">
                                        <?php echo htmlspecialchars($respuesta_bot['titulo']); ?>
                                    </p>
                                    <p style="margin: 8px 0 0 0; color: #666; font-size: 14px;">
                                        <?php echo htmlspecialchars($respuesta_bot['mensaje']); ?>
                                    </p>

                                    <!-- Mostrar datos según tipo -->
                                    <?php if (!empty($respuesta_bot['datos'])): ?>
                                        <div style="margin-top: 15px;">
                                            <?php if ($respuesta_bot['tipo'] === 'componentes'): ?>
                                                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 10px;">
                                                    <?php foreach (array_slice($respuesta_bot['datos'], 0, 4) as $componente): ?>
                                                        <div style="
                                                            background: #f5f5f5;
                                                            padding: 10px;
                                                            border-radius: 6px;
                                                            font-size: 12px;
                                                        ">
                                                            <strong><?php echo htmlspecialchars($componente['nombre']); ?></strong>
                                                            <p style="margin: 5px 0; color: #999;">
                                                                <?php echo $componente['cantidad_disponible']; ?> disponibles
                                                            </p>
                                                            <button class="boton boton-pequeno boton-principal" 
                                                                    onclick="solicitarComponente(<?php echo $componente['id_componente']; ?>)"
                                                                    style="width: 100%;">
                                                                Solicitar
                                                            </button>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php elseif ($respuesta_bot['tipo'] === 'proyectos'): ?>
                                                <?php foreach ($respuesta_bot['datos'] as $proyecto): ?>
                                                    <div style="
                                                        background: #f5f5f5;
                                                        padding: 12px;
                                                        border-radius: 6px;
                                                        margin-bottom: 10px;
                                                    ">
                                                        <strong><?php echo htmlspecialchars($proyecto['titulo']); ?></strong>
                                                        <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;">
                                                            <?php echo htmlspecialchars($proyecto['descripcion']); ?>
                                                        </p>
                                                        <div style="margin-top: 10px;">
                                                            <strong style="font-size: 11px;">Componentes:</strong>
                                                            <div style="display: flex; flex-wrap: wrap; gap: 5px; margin-top: 5px;">
                                                                <?php foreach ($proyecto['componentes'] as $comp): ?>
                                                                    <span class="badge badge-info"><?php echo htmlspecialchars($comp); ?></span>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 40px 20px; color: #999;">
                            <div style="font-size: 48px; margin-bottom: 15px;">🤖</div>
                            <p>Hola, soy tu asistente técnico. Puedo ayudarte con:</p>
                            <ul style="list-style: none; margin-top: 15px; font-size: 14px;">
                                <li>✅ Buscar componentes</li>
                                <li>✅ Recomendar proyectos</li>
                                <li>✅ Sugerir compatibilidades</li>
                                <li>✅ Proporcionar tutoriales</li>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Formulario de entrada -->
                <form method="POST" style="display: flex; gap: 10px;">
                    <input type="text" 
                           name="consulta" 
                           placeholder="Escribe tu pregunta aquí..."
                           style="flex: 1; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                    <button type="submit" class="boton boton-principal">
                        Enviar 📤
                    </button>
                </form>
            </div>

            <!-- Panel lateral -->
            <div>
                <!-- Sugerencias rápidas -->
                <div class="tarjeta mb-20">
                    <h3 style="margin: 0 0 15px 0; font-size: 14px;">💡 Sugerencias</h3>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <button onclick="document.querySelector('input[name=consulta]').value='Necesito componentes para un sistema de riego automático'; document.querySelector('form').submit();" 
                                style="background: #f5f5f5; border: none; padding: 10px; border-radius: 6px; font-size: 12px; cursor: pointer; transition: all 0.3s;">
                            Riego automático
                        </button>
                        <button onclick="document.querySelector('input[name=consulta]').value='¿Qué es un Arduino?'; document.querySelector('form').submit();" 
                                style="background: #f5f5f5; border: none; padding: 10px; border-radius: 6px; font-size: 12px; cursor: pointer; transition: all 0.3s;">
                            ¿Qué es Arduino?
                        </button>
                        <button onclick="document.querySelector('input[name=consulta]').value='Proyectos con sensor'; document.querySelector('form').submit();" 
                                style="background: #f5f5f5; border: none; padding: 10px; border-radius: 6px; font-size: 12px; cursor: pointer; transition: all 0.3s;">
                            Proyectos con sensor
                        </button>
                    </div>
                </div>

                <!-- Historial -->
                <div class="tarjeta">
                    <h3 style="margin: 0 0 15px 0; font-size: 14px;">📚 Historial</h3>
                    <div style="max-height: 250px; overflow-y: auto;">
                        <?php if (empty($historial)): ?>
                            <p style="color: #999; font-size: 12px; text-align: center;">Sin historial</p>
                        <?php else: ?>
                            <?php foreach ($historial as $consulta): ?>
                                <div style="padding: 8px; border-bottom: 1px solid #eee; font-size: 12px; cursor: pointer;" 
                                     title="<?php echo htmlspecialchars($consulta['consulta']); ?>">
                                    <p style="margin: 0; color: #333; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?php echo htmlspecialchars(substr($consulta['consulta'], 0, 50)); ?>
                                    </p>
                                    <small style="color: #999;">
                                        <?php echo date('H:i', strtotime($consulta['fecha_hora'])); ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="assets/js/script.js"></script>
    <script>
        function solicitarComponente(id) {
            confirmar('¿Deseas solicitar este componente?', function() {
                api.crearPrestamo({
                    id_item: id,
                    tipo_item: 'componente',
                    cantidad: 1
                }).then(data => {
                    mostrarNotificacion(data.mensaje, data.exito ? 'exito' : 'error');
                });
            });
        }

        // Auto-scroll al área de chat
        const areaChat = document.getElementById('area-chat');
        areaChat.scrollTop = areaChat.scrollHeight;
    </script>

    <style>
        .contenedor-principal {
            margin-left: 280px;
            margin-top: 70px;
            padding: 20px;
        }

        @media (max-width: 768px) {
            .contenedor-principal {
                margin-left: 0;
            }

            main {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
</body>
</html>
