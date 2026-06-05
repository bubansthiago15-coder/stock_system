<?php
/**
 * STOCK SYSTEM - NAVBAR
 * includes/navbar.php
 * 
 * Barra de navegación superior
 */

require_once dirname(__DIR__) . '/includes/middleware.php';
$usuario = obtenerUsuarioActual();
?>

<nav class="navbar">
    <div class="navbar-contenido">
        <div class="navbar-izquierda">
            <button class="btn-menu-toggle" onclick="toggleSidebar()">
                ☰
            </button>
            <a href="dashboard.php" class="logo">
                <span class="logo-icon">🔌</span>
                <span class="logo-texto">STOCK SYSTEM</span>
            </a>
        </div>

        <div class="navbar-centro">
            <form class="busqueda-navbar" onsubmit="buscarGlobal(event)">
                <input type="text" placeholder="🔍 Buscar componentes, proyectos..." id="busqueda-global">
            </form>
        </div>

        <div class="navbar-derecha">
            <button class="btn-icon" onclick="toggleNotificaciones()" title="Notificaciones">
                <span class="icon">🔔</span>
                <span class="badge" id="notificaciones-count">0</span>
            </button>

            <button class="btn-icon" onclick="toggleMensajes()" title="Mensajes">
                <span class="icon">💬</span>
                <span class="badge" id="mensajes-count">0</span>
            </button>

            <div class="menu-usuario">
                <button class="btn-usuario" onclick="toggleMenuUsuario()">
                    <div class="avatar-badge">
                        <span class="avatar-inicial"><?php echo strtoupper(substr($usuario['nombre'], 0, 1)); ?></span>
                    </div>
                    <span class="nombre-usuario"><?php echo htmlspecialchars($usuario['nombre']); ?></span>
                    <span class="icono-menu">▼</span>
                </button>

                <div class="dropdown-menu" id="menu-usuario-dropdown">
                    <div class="info-usuario">
                        <div class="usuario-avatar">
                            <span class="avatar-grande"><?php echo strtoupper(substr($usuario['nombre'], 0, 1) . substr($usuario['apellido'], 0, 1)); ?></span>
                        </div>
                        <div class="usuario-info">
                            <p class="usuario-nombre"><?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']); ?></p>
                            <p class="usuario-email"><?php echo htmlspecialchars($usuario['email']); ?></p>
                            <p class="usuario-rol">
                                <?php
                                $roles = [
                                    'alumno' => '👨‍🎓 Alumno',
                                    'profesor' => '👨‍🏫 Profesor',
                                    'administrador' => '🔧 Administrador'
                                ];
                                echo $roles[$usuario['rol']] ?? '👤 Usuario';
                                ?>
                            </p>
                        </div>
                    </div>

                    <hr class="separador-menu">

                    <a href="<?php echo APP_URL; ?>/perfil" class="opcion-menu">
                        <span class="icono">👤</span>
                        <span class="texto">Mi Perfil</span>
                    </a>

                    <a href="<?php echo APP_URL; ?>/configuracion" class="opcion-menu">
                        <span class="icono">⚙️</span>
                        <span class="texto">Configuración</span>
                    </a>

                    <a href="<?php echo APP_URL; ?>/historial" class="opcion-menu">
                        <span class="icono">📋</span>
                        <span class="texto">Historial</span>
                    </a>

                    <hr class="separador-menu">

                    <a href="<?php echo APP_URL; ?>/logout" class="opcion-menu opcion-salida">
                        <span class="icono">🚪</span>
                        <span class="texto">Cerrar Sesión</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- Notificaciones Popup -->
<div class="popup-notificaciones" id="popup-notificaciones">
    <div class="encabezado-popup">
        <h3>Notificaciones</h3>
        <button class="btn-cerrar" onclick="toggleNotificaciones()">✕</button>
    </div>
    <div class="contenido-notificaciones" id="contenido-notificaciones">
        <p class="sin-notificaciones">No hay notificaciones nuevas</p>
    </div>
</div>

<style>
    .navbar {
        background: white;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        position: sticky;
        top: 0;
        z-index: 100;
        border-bottom: 1px solid #eee;
    }

    .navbar-contenido {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0 20px;
        height: 70px;
    }

    .navbar-izquierda {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .btn-menu-toggle {
        display: none;
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
        color: #667eea;
    }

    .logo {
        display: flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
        font-weight: 700;
        color: #333;
        font-size: 16px;
    }

    .logo-icon {
        font-size: 24px;
    }

    .navbar-centro {
        flex: 1;
        margin: 0 30px;
    }

    .busqueda-navbar {
        display: flex;
    }

    .busqueda-navbar input {
        width: 100%;
        max-width: 400px;
        padding: 10px 15px;
        border: 1px solid #ddd;
        border-radius: 20px;
        font-size: 14px;
        background: #f5f5f5;
    }

    .busqueda-navbar input:focus {
        outline: none;
        background: white;
        border-color: #667eea;
    }

    .navbar-derecha {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .btn-icon {
        background: none;
        border: none;
        font-size: 20px;
        cursor: pointer;
        position: relative;
        color: #666;
        transition: color 0.3s ease;
    }

    .btn-icon:hover {
        color: #667eea;
    }

    .badge {
        position: absolute;
        top: -5px;
        right: -5px;
        background: #ff4757;
        color: white;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 700;
    }

    .menu-usuario {
        position: relative;
    }

    .btn-usuario {
        display: flex;
        align-items: center;
        gap: 10px;
        background: none;
        border: none;
        cursor: pointer;
        padding: 5px 10px;
        border-radius: 8px;
        transition: background 0.3s ease;
    }

    .btn-usuario:hover {
        background: #f5f5f5;
    }

    .avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
    }

    .avatar-badge {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 14px;
        flex-shrink: 0;
    }

    .avatar-inicial {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .avatar-grande {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 16px;
    }

    .nombre-usuario {
        font-size: 14px;
        font-weight: 600;
        color: #333;
    }

    .icono-menu {
        font-size: 10px;
        color: #999;
    }

    .dropdown-menu {
        position: absolute;
        top: 100%;
        right: 0;
        background: white;
        border: 1px solid #ddd;
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        min-width: 280px;
        margin-top: 10px;
        display: none;
    }

    .dropdown-menu.activo {
        display: block;
    }

    .info-usuario {
        padding: 15px;
        display: flex;
        gap: 12px;
        border-bottom: 1px solid #eee;
    }

    .usuario-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        overflow: hidden;
    }

    .usuario-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .usuario-info {
        flex: 1;
    }

    .usuario-nombre {
        font-weight: 600;
        margin-bottom: 3px;
    }

    .usuario-email {
        font-size: 12px;
        color: #666;
        margin-bottom: 3px;
    }

    .usuario-rol {
        font-size: 11px;
        color: #999;
    }

    .separador-menu {
        border: none;
        border-top: 1px solid #eee;
        margin: 0;
    }

    .opcion-menu {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 15px;
        color: #333;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .opcion-menu:hover {
        background: #f5f5f5;
        color: #667eea;
    }

    .opcion-menu .icono {
        font-size: 16px;
    }

    .opcion-menu .texto {
        font-size: 14px;
    }

    .opcion-salida {
        color: #ff4757;
    }

    .opcion-salida:hover {
        background: #ffe6e6;
        color: #ff2929;
    }

    .popup-notificaciones {
        position: fixed;
        top: 70px;
        right: 20px;
        background: white;
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        width: 400px;
        max-height: 500px;
        display: none;
        z-index: 200;
    }

    .popup-notificaciones.activo {
        display: flex;
        flex-direction: column;
    }

    .encabezado-popup {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px;
        border-bottom: 1px solid #eee;
    }

    .encabezado-popup h3 {
        font-size: 14px;
        font-weight: 600;
    }

    .btn-cerrar {
        background: none;
        border: none;
        font-size: 16px;
        cursor: pointer;
        color: #999;
    }

    .contenido-notificaciones {
        overflow-y: auto;
        max-height: 430px;
    }

    .sin-notificaciones {
        padding: 30px 15px;
        text-align: center;
        color: #999;
        font-size: 14px;
    }

    @media (max-width: 768px) {
        .btn-menu-toggle {
            display: block;
        }

        .navbar-centro {
            display: none;
        }

        .nombre-usuario {
            display: none;
        }

        .popup-notificaciones {
            width: calc(100% - 40px);
            right: 20px;
        }
    }
</style>

<script>
    function toggleSidebar() {
        const sidebar = document.querySelector('.sidebar');
        sidebar.classList.toggle('abierto');
    }

    function toggleMenuUsuario() {
        const menu = document.getElementById('menu-usuario-dropdown');
        menu.classList.toggle('activo');
    }

    function toggleNotificaciones() {
        const popup = document.getElementById('popup-notificaciones');
        popup.classList.toggle('activo');
    }

    function toggleMensajes() {
        // TODO: Implementar lógica de mensajes
        // Por ahora mostrar un message de no disponible
        alert('Función de mensajes en desarrollo');
    }

    function buscarGlobal(event) {
        event.preventDefault();
        const termino = document.getElementById('busqueda-global').value;
        if (termino) {
            window.location.href = `busqueda.php?q=${encodeURIComponent(termino)}`;
        }
    }

    // Cerrar menú al hacer click fuera
    document.addEventListener('click', function(event) {
        const menu = document.getElementById('menu-usuario-dropdown');
        const btn = document.querySelector('.btn-usuario');

        if (!btn.contains(event.target) && !menu.contains(event.target)) {
            menu.classList.remove('activo');
        }
    });
</script>
