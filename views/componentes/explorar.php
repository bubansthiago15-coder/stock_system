<?php
/**
 * STOCK SYSTEM - VISTA: EXPLORAR COMPONENTES
 * views/componentes/explorar.php
 * 
 * Página para explorar todos los componentes disponibles
 */

require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/middleware.php';
require_once dirname(__DIR__) . '/models/componentes_modelo.php';
require_once dirname(__DIR__) . '/controllers/prestamos_controlador.php';

verificarAutenticacion();

$usuario = obtenerUsuarioActual();
$modeloComponentes = new ComponentesModelo();

// Obtener parámetros
$pagina = $_GET['pagina'] ?? 1;
$pagina = max(1, intval($pagina));
$por_pagina = 12;

// Obtener componentes disponibles
$componentes = $modeloComponentes->obtenerDisponibles();

// Paginación
$total = count($componentes);
$total_paginas = ceil($total / $por_pagina);
$inicio = ($pagina - 1) * $por_pagina;
$componentes_pagina = array_slice($componentes, $inicio, $por_pagina);

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explorar Componentes - STOCK SYSTEM</title>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/estilos.css">
</head>
<body>
    <?php include dirname(__DIR__) . '/includes/navbar.php'; ?>
    <?php include dirname(__DIR__) . '/includes/sidebar.php'; ?>

    <main class="contenedor-principal">
        <div class="tarjeta mb-30">
            <h1>🔌 Explorar Componentes</h1>
            <p style="color: #666;">Navegue por todos los componentes disponibles en el sistema</p>
        </div>

        <!-- Filtros -->
        <div class="tarjeta mb-30">
            <form id="filtros-form" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <div class="formulario-grupo">
                    <label>🔍 Buscar</label>
                    <input type="text" id="busqueda" placeholder="Nombre, marca, modelo..." onkeyup="filtrarComponentes()">
                </div>

                <div class="formulario-grupo">
                    <label>Estado</label>
                    <select id="estado" onchange="filtrarComponentes()">
                        <option value="">Todos</option>
                        <option value="nuevo">Nuevo</option>
                        <option value="usado">Usado</option>
                    </select>
                </div>

                <div class="formulario-grupo">
                    <label>Propietario</label>
                    <select id="propietario" onchange="filtrarComponentes()">
                        <option value="">Todos</option>
                        <option value="institucion">Institución</option>
                        <option value="profesor">Profesor</option>
                    </select>
                </div>
            </form>
        </div>

        <!-- Grid de componentes -->
        <div class="grid" id="componentes-grid">
            <?php foreach ($componentes_pagina as $componente): ?>
                <div class="tarjeta" style="display: flex; flex-direction: column;">
                    <!-- Imagen -->
                    <div style="height: 150px; background: #f5f5f5; border-radius: 8px; margin-bottom: 15px; overflow: hidden;">
                        <?php if ($componente['imagen']): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($componente['imagen']); ?>" 
                                 alt="<?php echo htmlspecialchars($componente['nombre']); ?>"
                                 style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 32px;">
                                🔌
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Información -->
                    <h3 style="margin: 0 0 10px 0; font-size: 16px;">
                        <?php echo htmlspecialchars($componente['nombre']); ?>
                    </h3>

                    <p style="color: #666; font-size: 12px; margin: 0 0 10px 0;">
                        <?php echo htmlspecialchars(substr($componente['descripcion'] ?? '', 0, 80)); ?>...
                    </p>

                    <!-- Badges -->
                    <div style="margin-bottom: 10px;">
                        <span class="badge badge-info"><?php echo htmlspecialchars($componente['marca']); ?></span>
                        <span class="badge badge-exito"><?php echo $componente['cantidad_disponible']; ?> disponibles</span>
                    </div>

                    <!-- Estado -->
                    <div style="margin-bottom: 10px;">
                        <?php
                        $estados = [
                            'nuevo' => 'badge-exito',
                            'usado' => 'badge-advertencia',
                            'dañado' => 'badge-error'
                        ];
                        ?>
                        <span class="badge <?php echo $estados[$componente['estado']] ?? 'badge-info'; ?>">
                            <?php echo ucfirst($componente['estado']); ?>
                        </span>
                    </div>

                    <!-- Botones -->
                    <div style="display: flex; gap: 10px; margin-top: auto;">
                        <button class="boton boton-pequeno boton-principal" 
                                onclick="abrirDetalle(<?php echo $componente['id_componente']; ?>)" 
                                style="flex: 1;">
                            Ver Detalles
                        </button>
                        <button class="boton boton-pequeno boton-secundario"
                                onclick="solicitarPrestamo(<?php echo $componente['id_componente']; ?>)"
                                style="flex: 1;">
                            Solicitar
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Paginación -->
        <?php if ($total_paginas > 1): ?>
            <div class="paginacion" style="margin-top: 30px;">
                <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                    <a href="?pagina=<?php echo $i; ?>" 
                       class="<?php echo ($i === $pagina) ? 'activa' : ''; ?>"
                       style="<?php echo ($i === $pagina) ? 'background: #667eea; color: white;' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </main>

    <script>
        function filtrarComponentes() {
            const busqueda = document.getElementById('busqueda').value.toLowerCase();
            const estado = document.getElementById('estado').value;
            const propietario = document.getElementById('propietario').value;

            const componentes = document.querySelectorAll('[data-componente]');

            componentes.forEach(componente => {
                let mostrar = true;

                if (busqueda && !componente.textContent.toLowerCase().includes(busqueda)) {
                    mostrar = false;
                }

                if (mostrar) {
                    componente.style.display = '';
                } else {
                    componente.style.display = 'none';
                }
            });
        }

        function solicitarPrestamo(id) {
            confirmar('¿Solicitar préstamo de este componente?', function() {
                api.crearPrestamo({
                    id_item: id,
                    tipo_item: 'componente',
                    cantidad: 1
                }).then(data => {
                    if (data.exito) {
                        mostrarNotificacion(data.mensaje, 'exito');
                    } else {
                        mostrarNotificacion(data.mensaje, 'error');
                    }
                });
            });
        }

        function abrirDetalle(id) {
            window.location.href = `detalle_componente.php?id=${id}`;
        }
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
        }
    </style>
</body>
</html>
