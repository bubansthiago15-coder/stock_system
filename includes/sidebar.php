<?php
/**
 * STOCK SYSTEM - SIDEBAR
 * includes/sidebar.php
 * 
 * Menú lateral de navegación
 */

require_once dirname(__DIR__) . '/includes/middleware.php';
$usuario = obtenerUsuarioActual();

$menu_items = [];

// Menú común para todos
$menu_items[] = [
    'titulo' => 'Principal',
    'items' => [
        ['icono' => '📊', 'texto' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
        ['icono' => '📝', 'texto' => 'Mi Perfil', 'url' => APP_URL . '/perfil'],
    ]
];

// Menú para alumnos
if (esAlumno()) {
    $menu_items[] = [
        'titulo' => 'Mis Préstamos',
        'items' => [
            ['icono' => '📦', 'texto' => 'Solicitar Préstamo', 'url' => APP_URL . '/prestamos/solicitar'],
            ['icono' => '📋', 'texto' => 'Mis Préstamos', 'url' => APP_URL . '/prestamos/mis-prestamos'],
            ['icono' => '⏰', 'texto' => 'Reservas', 'url' => APP_URL . '/reservas/mis-reservas'],
        ]
    ];

    $menu_items[] = [
        'titulo' => 'Proyectos',
        'items' => [
            ['icono' => '🚀', 'texto' => 'Mis Proyectos', 'url' => APP_URL . '/proyectos/mis-proyectos'],
            ['icono' => '➕', 'texto' => 'Crear Proyecto', 'url' => APP_URL . '/proyectos/crear'],
        ]
    ];

    $menu_items[] = [
        'titulo' => 'Herramientas',
        'items' => [
            ['icono' => '🤖', 'texto' => 'Bot Técnico', 'url' => APP_URL . '/bot-tecnico'],
            ['icono' => '🔍', 'texto' => 'Explorar Componentes', 'url' => APP_URL . '/componentes/explorar'],
        ]
    ];
}

// Menú para profesores
if (esProfesor()) {
    $menu_items[] = [
        'titulo' => 'Gestión de Préstamos',
        'items' => [
            ['icono' => '✅', 'texto' => 'Solicitudes Pendientes', 'url' => APP_URL . '/prestamos/solicitudes'],
            ['icono' => '📋', 'texto' => 'Préstamos Activos', 'url' => APP_URL . '/prestamos/activos'],
            ['icono' => '📦', 'texto' => 'Devoluciones', 'url' => APP_URL . '/prestamos/devoluciones'],
        ]
    ];

    $menu_items[] = [
        'titulo' => 'Proyectos',
        'items' => [
            ['icono' => '📚', 'texto' => 'Supervisar Proyectos', 'url' => APP_URL . '/proyectos/supervisar'],
            ['icono' => '👥', 'texto' => 'Grupos de Alumnos', 'url' => APP_URL . '/grupos'],
        ]
    ];

    $menu_items[] = [
        'titulo' => 'Inventario',
        'items' => [
            ['icono' => '🔌', 'texto' => 'Mis Componentes', 'url' => APP_URL . '/componentes/mis-componentes'],
            ['icono' => '🔧', 'texto' => 'Mis Herramientas', 'url' => APP_URL . '/herramientas/mis-herramientas'],
        ]
    ];
}

// Menú para administradores
if (esAdmin()) {
    $menu_items[] = [
        'titulo' => 'Administración',
        'items' => [
            ['icono' => '👥', 'texto' => 'Usuarios', 'url' => APP_URL . '/admin/usuarios'],
            ['icono' => '📚', 'texto' => 'Alumnos', 'url' => APP_URL . '/admin/alumnos'],
            ['icono' => '👨‍🏫', 'texto' => 'Profesores', 'url' => APP_URL . '/admin/profesores'],
        ]
    ];

    $menu_items[] = [
        'titulo' => 'Inventario',
        'items' => [
            ['icono' => '🔌', 'texto' => 'Componentes', 'url' => APP_URL . '/admin/componentes'],
            ['icono' => '🔧', 'texto' => 'Herramientas', 'url' => APP_URL . '/admin/herramientas'],
        ]
    ];

    $menu_items[] = [
        'titulo' => 'Sistemas',
        'items' => [
            ['icono' => '📊', 'texto' => 'Estadísticas', 'url' => APP_URL . '/estadisticas'],
            ['icono' => '🚨', 'texto' => 'Alertas', 'url' => APP_URL . '/alertas'],
            ['icono' => '📋', 'texto' => 'Historial', 'url' => APP_URL . '/historial'],
        ]
    ];

    $menu_items[] = [
        'titulo' => 'Configuración',
        'items' => [
            ['icono' => '⚙️', 'texto' => 'Sistema', 'url' => APP_URL . '/admin/configuracion'],
            ['icono' => '🔐', 'texto' => 'Seguridad', 'url' => APP_URL . '/admin/seguridad'],
        ]
    ];
}
?>

<aside class="sidebar">
    <div class="sidebar-header">
        <h2>Menú</h2>
        <button class="btn-cerrar-sidebar" onclick="toggleSidebar()">✕</button>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($menu_items as $seccion): ?>
            <div class="seccion-menu">
                <div class="titulo-seccion">
                    <?php echo htmlspecialchars($seccion['titulo']); ?>
                </div>

                <ul class="items-menu">
                    <?php foreach ($seccion['items'] as $item): ?>
                        <li>
                            <a href="<?php echo htmlspecialchars($item['url']); ?>" 
                               class="item-menu <?php echo (strpos($_SERVER['REQUEST_URI'], rtrim($item['url'], '/')) !== false) ? 'activo' : ''; ?>">
                                <span class="icono-item"><?php echo $item['icono']; ?></span>
                                <span class="texto-item"><?php echo htmlspecialchars($item['texto']); ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="info-usuario-sidebar">
            <div class="avatar-sidebar">
                <span class="avatar-inicial-sidebar"><?php echo strtoupper(substr($usuario['nombre'], 0, 1)); ?></span>
            </div>
            <div>
                <p class="nombre-sidebar"><?php echo htmlspecialchars($usuario['nombre']); ?></p>
                <p class="rol-sidebar"><?php echo ucfirst($usuario['rol'] ?? 'Usuario'); ?></p>
            </div>
        </div>
    </div>
</aside>

<style>
    .sidebar {
        width: 280px;
        background: #2c3e50;
        color: white;
        display: flex;
        flex-direction: column;
        height: 100vh;
        position: fixed;
        left: 0;
        top: 70px;
        box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        z-index: 90;
        transition: transform 0.3s ease;
        overflow-y: auto;
    }

    .sidebar.abierto {
        transform: translateX(0);
    }

    .sidebar-header {
        padding: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .sidebar-header h2 {
        font-size: 16px;
        margin: 0;
    }

    .btn-cerrar-sidebar {
        display: none;
        background: none;
        border: none;
        color: white;
        font-size: 20px;
        cursor: pointer;
    }

    .sidebar-nav {
        flex: 1;
        padding: 20px 0;
        overflow-y: auto;
    }

    .seccion-menu {
        margin-bottom: 20px;
    }

    .titulo-seccion {
        padding: 0 20px 10px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        color: #95a5a6;
        letter-spacing: 0.5px;
    }

    .items-menu {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .items-menu li {
        margin: 0;
    }

    .item-menu {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 20px;
        color: #bdc3c7;
        text-decoration: none;
        transition: all 0.3s ease;
        font-size: 14px;
    }

    .item-menu:hover {
        background: rgba(102, 126, 234, 0.2);
        color: #667eea;
        padding-left: 25px;
    }

    .item-menu.activo {
        background: #667eea;
        color: white;
        border-left: 4px solid #5568d3;
        padding-left: 16px;
    }

    .icono-item {
        font-size: 16px;
    }

    .texto-item {
        flex: 1;
    }

    .sidebar-footer {
        padding: 20px;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }

    .info-usuario-sidebar {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .avatar-sidebar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 12px;
        flex-shrink: 0;
    }

    .avatar-inicial-sidebar {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .nombre-sidebar {
        font-size: 12px;
        font-weight: 600;
        margin: 0;
    }

    .rol-sidebar {
        font-size: 11px;
        color: #95a5a6;
        margin: 0;
    }

    @media (max-width: 768px) {
        .sidebar {
            transform: translateX(-100%);
            width: 100%;
            top: 70px;
            right: 0;
            left: auto;
        }

        .sidebar.abierto {
            transform: translateX(0);
        }

        .btn-cerrar-sidebar {
            display: block;
        }

        .btn-menu-toggle {
            display: block;
        }
    }

    /* Scrollbar personalizado */
    .sidebar::-webkit-scrollbar {
        width: 6px;
    }

    .sidebar::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.05);
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.2);
        border-radius: 3px;
    }

    .sidebar::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.3);
    }
</style>
