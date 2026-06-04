<?php
/**
 * VISTA: PERFIL DE USUARIO
 * Dashboard personal con gestión de componentes y herramientas
 */

session_start();
require_once(__DIR__ . '/../config/conexion.php');
require_once(__DIR__ . '/../controllers/controlador_componentes.php');
require_once(__DIR__ . '/../controllers/controlador_herramientas.php');

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../index.php');
    exit;
}

$conexion = new Conexion();

// Obtener datos del usuario
$sql = "SELECT * FROM usuarios WHERE id_usuario = ?";
$stmt = $conexion->prepare($sql);
$stmt->execute([$_SESSION['id_usuario']]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

// Obtener reputación
$sql_rep = "SELECT * FROM reputacion WHERE id_usuario = ?";
$stmt_rep = $conexion->prepare($sql_rep);
$stmt_rep->execute([$_SESSION['id_usuario']]);
$reputacion = $stmt_rep->fetch(PDO::FETCH_ASSOC);

$controlador_comp = new ControladorComponentes();
$controlador_herr = new ControladorHerramientas();

// Obtener componentes del usuario
$componentes = $controlador_comp->obtenerDelUsuario($_SESSION['id_usuario']);

// Obtener herramientas del usuario
$herramientas = $controlador_herr->obtenerDelUsuario($_SESSION['id_usuario']);

// Obtener préstamos activos
$sql_prestamos = "SELECT COUNT(*) as total FROM prestamo WHERE id_usuario = ? AND estado = 'pendiente'";
$stmt_prestamos = $conexion->prepare($sql_prestamos);
$stmt_prestamos->execute([$_SESSION['id_usuario']]);
$prestamos = $stmt_prestamos->fetch(PDO::FETCH_ASSOC);

// Obtener proyectos activos
$sql_proyectos = "SELECT COUNT(DISTINCT pg.id_proyecto) as total 
                  FROM proyecto_grupo pg 
                  WHERE pg.id_usuario = ?";
$stmt_proyectos = $conexion->prepare($sql_proyectos);
$stmt_proyectos->execute([$_SESSION['id_usuario']]);
$proyectos = $stmt_proyectos->fetch(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - STOCK SYSTEM</title>
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .perfil-container {
            padding: 30px;
            margin-left: 280px;
        }

        .perfil-header {
            background: linear-gradient(135deg, #ff6b6b 0%, #ff5252 100%);
            border-radius: 15px;
            padding: 40px;
            color: white;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 30px;
            box-shadow: 0 10px 30px rgba(255, 107, 107, 0.3);
        }

        .perfil-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 60px;
            flex-shrink: 0;
            border: 3px solid rgba(255, 255, 255, 0.3);
        }

        .perfil-info h1 {
            margin: 0 0 10px 0;
            font-size: 32px;
        }

        .perfil-info p {
            margin: 5px 0;
            opacity: 0.9;
            font-size: 14px;
        }

        .perfil-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }

        .stat-item {
            background: rgba(255, 255, 255, 0.15);
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .stat-valor {
            font-size: 28px;
            font-weight: 700;
            display: block;
        }

        .stat-label {
            font-size: 12px;
            opacity: 0.9;
            margin-top: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* REPUTACIÓN */
        .reputacion-card {
            background: linear-gradient(135deg, #1e1e2e 0%, #2d2d44 100%);
            border: 1px solid rgba(255, 107, 107, 0.2);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .reputacion-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255, 107, 107, 0.2);
        }

        .reputacion-header i {
            font-size: 32px;
            color: #ff6b6b;
        }

        .reputacion-header h2 {
            color: #fff;
            margin: 0;
        }

        .reputacion-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
        }

        .reputacion-item {
            text-align: center;
        }

        .reputacion-valor {
            font-size: 36px;
            font-weight: 700;
            color: #ff6b6b;
            margin-bottom: 5px;
        }

        .reputacion-label {
            color: #ccc;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .nivel-badge {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 1px;
            margin-top: 15px;
        }

        .nivel-bronce {
            background: rgba(205, 127, 50, 0.3);
            color: #cd7f32;
            border: 1px solid #cd7f32;
        }

        .nivel-plata {
            background: rgba(192, 192, 192, 0.3);
            color: #c0c0c0;
            border: 1px solid #c0c0c0;
        }

        .nivel-oro {
            background: rgba(255, 215, 0, 0.3);
            color: #ffd700;
            border: 1px solid #ffd700;
        }

        .nivel-platino {
            background: rgba(229, 228, 226, 0.3);
            color: #e5e4e2;
            border: 1px solid #e5e4e2;
        }

        /* SECCIONES DE ITEMS */
        .seccion-items {
            background: linear-gradient(135deg, #1e1e2e 0%, #2d2d44 100%);
            border: 1px solid rgba(255, 107, 107, 0.2);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .seccion-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(255, 107, 107, 0.2);
        }

        .seccion-header h2 {
            color: #fff;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 22px;
        }

        .seccion-header i {
            color: #ff6b6b;
            font-size: 26px;
        }

        .btn-agregar-item {
            background: linear-gradient(135deg, #ff6b6b 0%, #ff5252 100%);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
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

        .btn-agregar-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
        }

        .items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 15px;
        }

        .item-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 107, 107, 0.2);
            border-radius: 10px;
            padding: 15px;
            transition: all 0.3s ease;
        }

        .item-card:hover {
            border-color: #ff6b6b;
            background: rgba(255, 107, 107, 0.1);
            transform: translateY(-3px);
        }

        .item-titulo {
            color: #fff;
            font-weight: 700;
            margin: 0 0 10px 0;
            font-size: 14px;
        }

        .item-info {
            font-size: 12px;
            color: #aaa;
            margin: 5px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .item-info i {
            color: #ff6b6b;
            width: 15px;
        }

        .item-stock {
            display: inline-block;
            background: rgba(76, 175, 80, 0.2);
            color: #4CAF50;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            margin-top: 8px;
        }

        .item-acciones {
            display: flex;
            gap: 8px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid rgba(255, 107, 107, 0.2);
        }

        .btn-accion {
            flex: 1;
            padding: 6px 8px;
            border: none;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            background: rgba(255, 107, 107, 0.2);
            color: #ff6b6b;
            border: 1px solid rgba(255, 107, 107, 0.3);
        }

        .btn-accion:hover {
            background: rgba(255, 107, 107, 0.3);
            border-color: #ff6b6b;
        }

        .sin-items {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .sin-items i {
            font-size: 48px;
            color: rgba(255, 107, 107, 0.2);
            margin-bottom: 15px;
            display: block;
        }

        .sin-items p {
            margin: 0;
        }

        @media (max-width: 1024px) {
            .perfil-container {
                margin-left: 0;
            }

            .perfil-header {
                flex-direction: column;
                text-align: center;
            }

            .seccion-header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }

            .btn-agregar-item {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 600px) {
            .perfil-container {
                padding: 15px;
            }

            .perfil-header {
                padding: 25px;
            }

            .perfil-info h1 {
                font-size: 24px;
            }

            .perfil-stats {
                grid-template-columns: 1fr 1fr;
            }

            .items-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include(__DIR__ . '/../includes/navbar.php'); ?>
    
    <div class="main-wrapper">
        <?php include(__DIR__ . '/../includes/sidebar.php'); ?>
        
        <main class="main-content">
            <div class="perfil-container">
                <!-- HEADER DE PERFIL -->
                <div class="perfil-header">
                    <div class="perfil-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    
                    <div class="perfil-info">
                        <h1><?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']); ?></h1>
                        <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($usuario['email']); ?></p>
                        <p><i class="fas fa-graduation-cap"></i> 
                            <?php 
                            if ($_SESSION['rol'] === 'alumno') {
                                echo 'Curso: ' . htmlspecialchars($usuario['curso_division']);
                            } else {
                                echo 'Materia: ' . htmlspecialchars($usuario['materia']);
                            }
                            ?>
                        </p>
                        <p><i class="fas fa-crown"></i> 
                            <?php echo ucfirst($_SESSION['rol']); ?>
                        </p>
                    </div>
                    
                    <div class="perfil-stats">
                        <div class="stat-item">
                            <span class="stat-valor"><?php echo count($componentes); ?></span>
                            <span class="stat-label">Componentes</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-valor"><?php echo count($herramientas); ?></span>
                            <span class="stat-label">Herramientas</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-valor"><?php echo $prestamos['total'] ?? 0; ?></span>
                            <span class="stat-label">Préstamos</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-valor"><?php echo $proyectos['total'] ?? 0; ?></span>
                            <span class="stat-label">Proyectos</span>
                        </div>
                    </div>
                </div>
                
                <!-- REPUTACIÓN -->
                <?php if ($reputacion): ?>
                    <div class="reputacion-card">
                        <div class="reputacion-header">
                            <i class="fas fa-star"></i>
                            <h2>Mi Reputación</h2>
                        </div>
                        
                        <div class="reputacion-info">
                            <div class="reputacion-item">
                                <div class="reputacion-valor"><?php echo $reputacion['puntos_totales'] ?? 0; ?></div>
                                <div class="reputacion-label">Puntos Totales</div>
                            </div>
                            <div class="reputacion-item">
                                <div class="reputacion-valor">
                                    <?php 
                                    $nivel = strtolower($reputacion['nivel'] ?? 'bronce');
                                    echo ucfirst($nivel);
                                    ?>
                                </div>
                                <div class="reputacion-label">Nivel Actual</div>
                            </div>
                        </div>
                        
                        <div style="text-align: center;">
                            <span class="nivel-badge nivel-<?php echo strtolower($reputacion['nivel'] ?? 'bronce'); ?>">
                                <i class="fas fa-medal"></i> 
                                <?php echo strtoupper($reputacion['nivel'] ?? 'BRONCE'); ?>
                            </span>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- MIS COMPONENTES -->
                <div class="seccion-items">
                    <div class="seccion-header">
                        <h2><i class="fas fa-microchip"></i> Mis Componentes</h2>
                        <a href="componentes/agregar_componente.php" class="btn-agregar-item">
                            <i class="fas fa-plus"></i> Agregar
                        </a>
                    </div>
                    
                    <?php if (!empty($componentes)): ?>
                        <div class="items-grid">
                            <?php foreach ($componentes as $comp): ?>
                                <div class="item-card">
                                    <h3 class="item-titulo"><?php echo htmlspecialchars($comp['nombre']); ?></h3>
                                    
                                    <div class="item-info">
                                        <i class="fas fa-tag"></i>
                                        <span><?php echo htmlspecialchars($comp['marca']); ?></span>
                                    </div>
                                    
                                    <div class="item-info">
                                        <i class="fas fa-signal"></i>
                                        <span><?php echo ucfirst($comp['estado']); ?></span>
                                    </div>
                                    
                                    <div class="item-info">
                                        <i class="fas fa-lock"></i>
                                        <span><?php echo ucfirst(str_replace('_', ' ', $comp['modo_prestamo'])); ?></span>
                                    </div>
                                    
                                    <div class="item-info">
                                        <i class="fas fa-eye"></i>
                                        <span><?php echo ucfirst($comp['visibilidad']); ?></span>
                                    </div>
                                    
                                    <span class="item-stock"><i class="fas fa-boxes"></i> <?php echo $comp['cantidad_disponible']; ?> disponibles</span>
                                    
                                    <div class="item-acciones">
                                        <a href="componentes/editar_componente.php?id=<?php echo $comp['id_componente']; ?>" class="btn-accion">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                        <button class="btn-accion" onclick="eliminarComponente(<?php echo $comp['id_componente']; ?>)">
                                            <i class="fas fa-trash"></i> Eliminar
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="sin-items">
                            <i class="fas fa-microchip"></i>
                            <p>Aún no has agregado componentes.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- MIS HERRAMIENTAS -->
                <div class="seccion-items">
                    <div class="seccion-header">
                        <h2><i class="fas fa-tools"></i> Mis Herramientas</h2>
                        <a href="herramientas/agregar_herramienta.php" class="btn-agregar-item">
                            <i class="fas fa-plus"></i> Agregar
                        </a>
                    </div>
                    
                    <?php if (!empty($herramientas)): ?>
                        <div class="items-grid">
                            <?php foreach ($herramientas as $herr): ?>
                                <div class="item-card">
                                    <h3 class="item-titulo"><?php echo htmlspecialchars($herr['nombre']); ?></h3>
                                    
                                    <div class="item-info">
                                        <i class="fas fa-tag"></i>
                                        <span><?php echo htmlspecialchars($herr['marca']); ?></span>
                                    </div>
                                    
                                    <div class="item-info">
                                        <i class="fas fa-signal"></i>
                                        <span><?php echo ucfirst($herr['estado']); ?></span>
                                    </div>
                                    
                                    <div class="item-info">
                                        <i class="fas fa-lock"></i>
                                        <span><?php echo ucfirst(str_replace('_', ' ', $herr['modo_prestamo'])); ?></span>
                                    </div>
                                    
                                    <div class="item-info">
                                        <i class="fas fa-eye"></i>
                                        <span><?php echo ucfirst($herr['visibilidad']); ?></span>
                                    </div>
                                    
                                    <span class="item-stock"><i class="fas fa-boxes"></i> <?php echo $herr['cantidad_disponible']; ?> disponibles</span>
                                    
                                    <div class="item-acciones">
                                        <a href="herramientas/editar_herramienta.php?id=<?php echo $herr['id_herramienta']; ?>" class="btn-accion">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                        <button class="btn-accion" onclick="eliminarHerramienta(<?php echo $herr['id_herramienta']; ?>)">
                                            <i class="fas fa-trash"></i> Eliminar
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="sin-items">
                            <i class="fas fa-tools"></i>
                            <p>Aún no has agregado herramientas.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        function eliminarComponente(id) {
            if (confirm('¿Estás seguro de que deseas eliminar este componente?')) {
                // Implementar eliminación AJAX
                console.log('Eliminar componente:', id);
            }
        }
        
        function eliminarHerramienta(id) {
            if (confirm('¿Estás seguro de que deseas eliminar esta herramienta?')) {
                // Implementar eliminación AJAX
                console.log('Eliminar herramienta:', id);
            }
        }
    </script>
</body>
</html>
