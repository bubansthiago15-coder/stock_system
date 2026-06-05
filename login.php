<?php
/**
 * STOCK SYSTEM - LOGIN
 * login.php
 * 
 * Página de autenticación del sistema
 */

require_once 'config/conexion.php';
require_once 'controllers/usuarios_controlador.php';

// Si ya está autenticado, redirigir al dashboard
if (isset($_SESSION['id_usuario'])) {
    header('Location: ' . APP_URL . '/dashboard');
    exit;
}

// Generar token CSRF si no existe
if (empty($_SESSION[CSRF_TOKEN_NAME])) {
    $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH / 2));
}

$error = '';
$exito = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar token CSRF
    $token = $_POST['csrf_token'] ?? '';
    if (empty($token) || !hash_equals($_SESSION[CSRF_TOKEN_NAME], $token)) {
        $error = 'Token de seguridad inválido. Intenta de nuevo.';
    } else {
        $accion = $_POST['accion'] ?? '';
        
        if ($accion === 'login') {
            $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
            $contraseña = $_POST['contraseña'] ?? '';
            
            if (!$email || !$contraseña) {
                $error = 'Email y contraseña son requeridos';
            } else {
                $controlador = new UsuariosControlador();
                $resultado = $controlador->validarLogin($email, $contraseña);
                
                if ($resultado['exito']) {
                    header('Location: ' . APP_URL . '/dashboard');
                    exit;
                } else {
                    $error = $resultado['mensaje'];
                }
            }
        } elseif ($accion === 'registro') {
            $nombre = filter_var(trim($_POST['nombre'] ?? ''), FILTER_SANITIZE_STRING);
            $apellido = filter_var(trim($_POST['apellido'] ?? ''), FILTER_SANITIZE_STRING);
            $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
            $contraseña = $_POST['contraseña'] ?? '';
            
            if (!$nombre || !$apellido || !$email || !$contraseña) {
                $error = 'Todos los campos son requeridos';
            } else {
                $controlador = new UsuariosControlador();
                $resultado = $controlador->registrarUsuario([
                    'nombre' => $nombre,
                    'apellido' => $apellido,
                    'email' => $email,
                    'contraseña' => $contraseña,
                    'rol' => $_POST['rol'] ?? 'alumno',
                    'curso_division' => $_POST['curso_division'] ?? null
                ]);
                
                if ($resultado['exito']) {
                    $exito = 'Usuario registrado correctamente. Inicia sesión con tus credenciales.';
                    $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH / 2));
                } else {
                    $error = $resultado['mensaje'];
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>STOCK SYSTEM - Iniciar Sesión</title>
    <link rel="stylesheet" href="assets/css/estilos.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: #333;
        }

        .contenedor-auth {
            width: 100%;
            max-width: 450px;
            padding: 20px;
        }

        .tarjeta-login {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: deslizar 0.5s ease;
        }

        @keyframes deslizar {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .encabezado-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 20px;
            text-align: center;
        }

        .encabezado-login h1 {
            font-size: 28px;
            margin-bottom: 5px;
            font-weight: 700;
        }

        .encabezado-login p {
            font-size: 14px;
            opacity: 0.9;
        }

        .contenido-login {
            padding: 40px;
        }

        .alerta {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            animation: aparecer 0.3s ease;
        }

        @keyframes aparecer {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        .alerta-error {
            background: #fee;
            color: #c33;
            border-left: 4px solid #c33;
        }

        .alerta-exito {
            background: #efe;
            color: #3c3;
            border-left: 4px solid #3c3;
        }

        .pestañas-auth {
            display: flex;
            gap: 0;
            margin-bottom: 30px;
            border-bottom: 2px solid #eee;
        }

        .pestaña-btn {
            flex: 1;
            padding: 12px;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            color: #999;
            transition: all 0.3s ease;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
        }

        .pestaña-btn.activa {
            color: #667eea;
            border-bottom-color: #667eea;
        }

        .grupo-formulario {
            margin-bottom: 20px;
        }

        .grupo-formulario label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        .grupo-formulario input,
        .grupo-formulario select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .grupo-formulario input:focus,
        .grupo-formulario select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .boton-login {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .boton-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .boton-login:active {
            transform: translateY(0);
        }

        .grupo-dos-columnas {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .formulario-tab {
            display: none;
        }

        .formulario-tab.activo {
            display: block;
        }

        .enlace-ayuda {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
        }

        .enlace-ayuda a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .enlace-ayuda a:hover {
            text-decoration: underline;
        }

        @media (max-width: 600px) {
            .grupo-dos-columnas {
                grid-template-columns: 1fr;
            }

            .encabezado-login h1 {
                font-size: 24px;
            }

            .contenido-login {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="contenedor-auth">
        <div class="tarjeta-login">
            <div class="encabezado-login">
                <h1>🔌 STOCK SYSTEM</h1>
                <p>Gestión de Inventario Escolar</p>
            </div>

            <div class="contenido-login">
                <?php if ($error): ?>
                    <div class="alerta alerta-error">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($exito): ?>
                    <div class="alerta alerta-exito">
                        <?php echo htmlspecialchars($exito); ?>
                    </div>
                <?php endif; ?>

                <div class="pestañas-auth">
                    <button class="pestaña-btn activa" onclick="mostrarTab('login')">Iniciar Sesión</button>
                    <button class="pestaña-btn" onclick="mostrarTab('registro')">Registrarse</button>
                </div>

                <!-- FORMULARIO DE LOGIN -->
                <form id="login" class="formulario-tab activo" method="POST">
                    <input type="hidden" name="accion" value="login">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION[CSRF_TOKEN_NAME]); ?>">

                    <div class="grupo-formulario">
                        <label for="email-login">📧 Email</label>
                        <input type="email" id="email-login" name="email" required autocomplete="email">
                    </div>

                    <div class="grupo-formulario">
                        <label for="contraseña-login">🔐 Contraseña</label>
                        <input type="password" id="contraseña-login" name="contraseña" required autocomplete="current-password">
                    </div>

                    <button type="submit" class="boton-login">Iniciar Sesión</button>

                    <div class="enlace-ayuda">
                        <a href="#">¿Olvidaste tu contraseña?</a>
                    </div>
                </form>

                <!-- FORMULARIO DE REGISTRO -->
                <form id="registro" class="formulario-tab" method="POST">
                    <input type="hidden" name="accion" value="registro">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION[CSRF_TOKEN_NAME]); ?>">

                    <div class="grupo-dos-columnas">
                        <div class="grupo-formulario">
                            <label for="nombre-reg">Nombre</label>
                            <input type="text" id="nombre-reg" name="nombre" required>
                        </div>

                        <div class="grupo-formulario">
                            <label for="apellido-reg">Apellido</label>
                            <input type="text" id="apellido-reg" name="apellido" required>
                        </div>
                    </div>

                    <div class="grupo-formulario">
                        <label for="email-reg">📧 Email</label>
                        <input type="email" id="email-reg" name="email" required autocomplete="email">
                    </div>

                    <div class="grupo-formulario">
                        <label for="rol-reg">Rol</label>
                        <select id="rol-reg" name="rol" required>
                            <option value="alumno">Alumno</option>
                            <option value="profesor">Profesor</option>
                        </select>
                    </div>

                    <div class="grupo-formulario" id="curso-div" style="display: none;">
                        <label for="curso-reg">Curso/División</label>
                        <input type="text" id="curso-reg" name="curso_division" placeholder="Ej: 7mo 1ra">
                    </div>

                    <div class="grupo-formulario">
                        <label for="contraseña-reg">🔐 Contraseña</label>
                        <input type="password" id="contraseña-reg" name="contraseña" required autocomplete="new-password">
                    </div>

                    <button type="submit" class="boton-login">Crear Cuenta</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function mostrarTab(tab) {
            // Ocultar todos los formularios
            document.querySelectorAll('.formulario-tab').forEach(f => f.classList.remove('activo'));
            document.querySelectorAll('.pestaña-btn').forEach(b => b.classList.remove('activa'));

            // Mostrar formulario seleccionado
            document.getElementById(tab).classList.add('activo');
            event.target.classList.add('activa');
        }

        // Mostrar/ocultar campo de curso
        document.getElementById('rol-reg').addEventListener('change', function() {
            const cursoDive = document.getElementById('curso-div');
            if (this.value === 'alumno') {
                cursoDive.style.display = 'block';
            } else {
                cursoDive.style.display = 'none';
            }
        });
    </script>
</body>
</html>
