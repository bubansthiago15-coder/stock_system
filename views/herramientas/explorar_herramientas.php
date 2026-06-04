<?php
/**
 * VISTA: EXPLORAR HERRAMIENTAS
 * Catálogo completo con búsqueda y filtros
 */

session_start();
require_once(__DIR__ . '/../../config/conexion.php');
require_once(__DIR__ . '/../../controllers/controlador_herramientas.php');

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../../index.php');
    exit;
}

$controlador = new ControladorHerramientas();

// Obtener filtros
$filtros = [
    'buscar' => $_GET['buscar'] ?? '',
    'estado' => $_GET['estado'] ?? '',
    'propietario' => $_GET['propietario'] ?? '',
    'disponibles' => isset($_GET['disponibles']),
    'pagina' => $_GET['pagina'] ?? 1,
    'por_pagina' => 12
];

$resultado = $controlador->listar($filtros);
$herramientas = $resultado['herramientas'];
$pagina_actual = $resultado['pagina_actual'];
$total_paginas = $resultado['paginas'];
$total = $resultado['total'];

$mensaje_exito = isset($_GET['msg']) && $_GET['msg'] === 'creada' ? 'Herramienta creada exitosamente' : '';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explorar Herramientas - STOCK SYSTEM</title>
    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .contenedor-herramientas {
            padding: 30px;
            margin-left: 280px;
        }

        .header-seccion {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(255, 107, 107, 0.3);
        }

        .header-seccion h1 {
            color: #fff;
            font-size: 32px;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-seccion i {
            color: #ff6b6b;
        }

        .btn-agregar {
            background: linear-gradient(135deg, #ff6b6b 0%, #ff5252 100%);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-agregar:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(255, 107, 107, 0.3);
        }

        .alerta-exito {
            background: rgba(76, 175, 80, 0.2);
            border: 1px solid #4CAF50;
            color: #4CAF50;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideInDown 0.3s ease;
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* BARRA DE FILTROS */
        .filtros-container {
            background: linear-gradient(135deg, #1e1e2e 0%, #2d2d44 100%);
            border: 1px solid rgba(255, 107, 107, 0.2);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .filtros-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .filtro-grupo {
            display: flex;
            flex-direction: column;
        }

        .filtro-grupo label {
            color: #ccc;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .filtro-grupo input,
        .filtro-grupo select {
            padding: 10px 12px;
            border: 1px solid rgba(255, 107, 107, 0.3);
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .filtro-grupo input:focus,
        .filtro-grupo select:focus {
            outline: none;
            border-color: #ff6b6b;
            background: rgba(255, 107, 107, 0.1);
        }

        .botones-filtros {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-filtro {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            flex: 1;
        }

        .btn-buscar {
            background: linear-gradient(135deg, #ff6b6b 0%, #ff5252 100%);
            color: white;
        }

        .btn-buscar:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
        }

        .btn-limpiar {
            background: rgba(255, 255, 255, 0.1);
            color: #ccc;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .btn-limpiar:hover {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
        }

        /* GRID DE HERRAMIENTAS */
        .herramientas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .tarjeta-herramienta {
            background: linear-gradient(135deg, #1e1e2e 0%, #2d2d44 100%);
            border: 1px solid rgba(255, 107, 107, 0.2);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            height: 100%;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .tarjeta-herramienta:hover {
            transform: translateY(-5px);
            border-color: #ff6b6b;
            box-shadow: 0 15px 30px rgba(255, 107, 107, 0.2);
        }

        .tarjeta-imagen {
            width: 100%;
            height: 200px;
            background: rgba(255, 255, 255, 0.05);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        .tarjeta-imagen img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .tarjeta-herramienta:hover .tarjeta-imagen img {
            transform: scale(1.1);
        }

        .tarjeta-imagen-placeholder {
            font-size: 60px;
            color: rgba(255, 107, 107, 0.3);
        }

        .badge-estado {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-nuevo {
            background: rgba(76, 175, 80, 0.8);
            color: white;
        }

        .badge-usado {
            background: rgba(255, 152, 0, 0.8);
            color: white;
        }

        .badge-dañado {
            background: rgba(244, 67, 54, 0.8);
            color: white;
        }

        .tarjeta-contenido {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .tarjeta-titulo {
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            margin: 0 0 8px 0;
            line-height: 1.3;
        }

        .tarjeta-descripcion {
            color: #aaa;
            font-size: 13px;
            line-height: 1.4;
            margin-bottom: 10px;
            flex-grow: 1;
        }

        .tarjeta-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(255, 107, 107, 0.2);
        }

        .info-item {
            text-align: center;
        }

        .info-label {
            color: #999;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-valor {
            color: #ff6b6b;
            font-size: 18px;
            font-weight: 700;
            margin-top: 5px;
        }

        .tarjeta-propietario {
            font-size: 12px;
            color: #ccc;
            margin-bottom: 15px;
            padding: 8px 10px;
            background: rgba(255, 107, 107, 0.1);
            border-radius: 6px;
            border-left: 3px solid #ff6b6b;
        }

        .tarjeta-propietario i {
            color: #ff6b6b;
            margin-right: 5px;
        }

        .tarjeta-botones {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .btn-tarjeta {
            padding: 10px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .btn-solicitar {
            background: linear-gradient(135deg, #ff6b6b 0%, #ff5252 100%);
            color: white;
        }

        .btn-solicitar:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(255, 107, 107, 0.3);
        }

        .btn-ver-detalles {
            background: rgba(255, 255, 255, 0.1);
            color: #ccc;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .btn-ver-detalles:hover {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
        }

        /* PAGINACIÓN */
        .paginacion {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 40px;
            flex-wrap: wrap;
        }

        .paginacion a,
        .paginacion span {
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .paginacion a {
            background: rgba(255, 107, 107, 0.2);
            color: #ff6b6b;
            border: 1px solid rgba(255, 107, 107, 0.3);
            text-decoration: none;
            cursor: pointer;
        }

        .paginacion a:hover {
            background: rgba(255, 107, 107, 0.3);
            border-color: #ff6b6b;
        }

        .paginacion span.actual {
            background: linear-gradient(135deg, #ff6b6b 0%, #ff5252 100%);
            color: white;
            border: none;
        }

        .sin-resultados {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .sin-resultados i {
            font-size: 60px;
            color: rgba(255, 107, 107, 0.2);
            margin-bottom: 20px;
            display: block;
        }

        .sin-resultados h3 {
            font-size: 20px;
            margin: 0 0 10px 0;
            color: #ccc;
        }

        .sin-resultados p {
            margin: 0;
        }

        .contador-resultados {
            color: #ccc;
            font-size: 14px;
            margin-bottom: 20px;
        }

        @media (max-width: 1024px) {
            .contenedor-herramientas {
                margin-left: 0;
                padding: 20px;
            }

            .herramientas-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }

            .header-seccion {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }

            .btn-agregar {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 600px) {
            .contenedor-herramientas {
                padding: 15px;
            }

            .header-seccion h1 {
                font-size: 24px;
            }

            .herramientas-grid {
                grid-template-columns: 1fr;
            }

            .filtros-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include(__DIR__ . '/../../includes/navbar.php'); ?>
    
    <div class="main-wrapper">
        <?php include(__DIR__ . '/../../includes/sidebar.php'); ?>
        
        <main class="main-content" style="margin-left: 280px;">
            <div class="contenedor-herramientas">
                <!-- Header -->
                <div class="header-seccion">
                    <h1><i class="fas fa-tools"></i> Explorar Herramientas</h1>
                    <a href="agregar_herramienta.php" class="btn-agregar">
                        <i class="fas fa-plus"></i> Agregar Herramienta
                    </a>
                </div>
                
                <!-- Mensaje de éxito -->
                <?php if (!empty($mensaje_exito)): ?>
                    <div class="alerta-exito">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo $mensaje_exito; ?></span>
                    </div>
                <?php endif; ?>
                
                <!-- Filtros -->
                <form method="GET" class="filtros-container">
                    <div class="filtros-grid">
                        <div class="filtro-grupo">
                            <label for="buscar"><i class="fas fa-search"></i> Buscar</label>
                            <input 
                                type="text" 
                                id="buscar" 
                                name="buscar" 
                                placeholder="Nombre, marca o modelo..."
                                value="<?php echo htmlspecialchars($filtros['buscar']); ?>"
                            >
                        </div>
                        
                        <div class="filtro-grupo">
                            <label for="estado"><i class="fas fa-signal"></i> Estado</label>
                            <select id="estado" name="estado">
                                <option value="">Todos los estados</option>
                                <option value="nuevo" <?php echo $filtros['estado'] === 'nuevo' ? 'selected' : ''; ?>>Nuevo</option>
                                <option value="usado" <?php echo $filtros['estado'] === 'usado' ? 'selected' : ''; ?>>Usado</option>
                                <option value="dañado" <?php echo $filtros['estado'] === 'dañado' ? 'selected' : ''; ?>>Dañado</option>
                            </select>
                        </div>
                        
                        <div class="filtro-grupo">
                            <label for="propietario"><i class="fas fa-user"></i> Propietario</label>
                            <select id="propietario" name="propietario">
                                <option value="">Todos los propietarios</option>
                                <option value="institucion" <?php echo $filtros['propietario'] === 'institucion' ? 'selected' : ''; ?>>Institución</option>
                                <option value="profesor" <?php echo $filtros['propietario'] === 'profesor' ? 'selected' : ''; ?>>Profesor</option>
                                <option value="alumno" <?php echo $filtros['propietario'] === 'alumno' ? 'selected' : ''; ?>>Alumno</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="botones-filtros">
                        <button type="submit" class="btn-filtro btn-buscar">
                            <i class="fas fa-search"></i> Buscar
                        </button>
                        <a href="explorar_herramientas.php" class="btn-filtro btn-limpiar" style="text-decoration: none;">
                            <i class="fas fa-redo"></i> Limpiar Filtros
                        </a>
                    </div>
                </form>
                
                <!-- Contador de resultados -->
                <div class="contador-resultados">
                    <i class="fas fa-tools"></i> Se encontraron <strong><?php echo $total; ?></strong> herramienta(s)
                </div>
                
                <!-- Grid de herramientas -->
                <?php if (!empty($herramientas)): ?>
                    <div class="herramientas-grid">
                        <?php foreach ($herramientas as $herramienta): ?>
                            <div class="tarjeta-herramienta">
                                <div class="tarjeta-imagen">
                                    <?php if (!empty($herramienta['imagen'])): ?>
                                        <img src="../../uploads/herramientas/<?php echo htmlspecialchars($herramienta['imagen']); ?>" alt="<?php echo htmlspecialchars($herramienta['nombre']); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-tools tarjeta-imagen-placeholder"></i>
                                    <?php endif; ?>
                                    <span class="badge-estado badge-<?php echo htmlspecialchars($herramienta['estado']); ?>">
                                        <?php echo ucfirst($herramienta['estado']); ?>
                                    </span>
                                </div>
                                
                                <div class="tarjeta-contenido">
                                    <h3 class="tarjeta-titulo"><?php echo htmlspecialchars($herramienta['nombre']); ?></h3>
                                    <p class="tarjeta-descripcion"><?php echo substr(htmlspecialchars($herramienta['descripcion']), 0, 80) . '...'; ?></p>
                                    
                                    <div class="tarjeta-propietario">
                                        <i class="fas fa-user"></i>
                                        <?php 
                                        $propietario = match($herramienta['tipo_propietario']) {
                                            'institucion' => 'Institución',
                                            'profesor' => 'Profesor',
                                            'alumno' => 'Alumno',
                                            default => 'Desconocido'
                                        };
                                        echo $propietario;
                                        ?>
                                    </div>
                                    
                                    <div class="tarjeta-info">
                                        <div class="info-item">
                                            <div class="info-label">Stock</div>
                                            <div class="info-valor"><?php echo $herramienta['cantidad_disponible']; ?></div>
                                        </div>
                                        <div class="info-item">
                                            <div class="info-label">Modo</div>
                                            <div class="info-valor" style="font-size: 12px;">
                                                <?php 
                                                $modo = $herramienta['modo_prestamo'];
                                                echo substr($modo === 'automatico' ? 'Auto' : ($modo === 'requiere_aprobacion' ? 'Aprob.' : 'Privado'), 0, 8);
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="tarjeta-botones">
                                        <button class="btn-tarjeta btn-solicitar" onclick="solicitarHerramienta(<?php echo $herramienta['id_herramienta']; ?>)">
                                            <i class="fas fa-hand-holding"></i> Solicitar
                                        </button>
                                        <a href="detalle_herramienta.php?id=<?php echo $herramienta['id_herramienta']; ?>" class="btn-tarjeta btn-ver-detalles">
                                            <i class="fas fa-eye"></i> Detalles
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Paginación -->
                    <?php if ($total_paginas > 1): ?>
                        <div class="paginacion">
                            <?php if ($pagina_actual > 1): ?>
                                <a href="?buscar=<?php echo urlencode($filtros['buscar']); ?>&estado=<?php echo urlencode($filtros['estado']); ?>&propietario=<?php echo urlencode($filtros['propietario']); ?>&pagina=1">
                                    <i class="fas fa-chevron-double-left"></i>
                                </a>
                                <a href="?buscar=<?php echo urlencode($filtros['buscar']); ?>&estado=<?php echo urlencode($filtros['estado']); ?>&propietario=<?php echo urlencode($filtros['propietario']); ?>&pagina=<?php echo $pagina_actual - 1; ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                                <?php if ($i === $pagina_actual): ?>
                                    <span class="actual"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?buscar=<?php echo urlencode($filtros['buscar']); ?>&estado=<?php echo urlencode($filtros['estado']); ?>&propietario=<?php echo urlencode($filtros['propietario']); ?>&pagina=<?php echo $i; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($pagina_actual < $total_paginas): ?>
                                <a href="?buscar=<?php echo urlencode($filtros['buscar']); ?>&estado=<?php echo urlencode($filtros['estado']); ?>&propietario=<?php echo urlencode($filtros['propietario']); ?>&pagina=<?php echo $pagina_actual + 1; ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                                <a href="?buscar=<?php echo urlencode($filtros['buscar']); ?>&estado=<?php echo urlencode($filtros['estado']); ?>&propietario=<?php echo urlencode($filtros['propietario']); ?>&pagina=<?php echo $total_paginas; ?>">
                                    <i class="fas fa-chevron-double-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="sin-resultados">
                        <i class="fas fa-search"></i>
                        <h3>No hay herramientas disponibles</h3>
                        <p>No se encontraron herramientas con los filtros seleccionados.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
        function solicitarHerramienta(id_herramienta) {
            // Implementar en fase siguiente de préstamos
            alert('Función de solicitud en desarrollo');
        }
    </script>
</body>
</html>
