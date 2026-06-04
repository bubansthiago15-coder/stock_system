<?php
/**
 * Vista: Agregar Componente
 * Formulario para crear nuevos componentes
 */

require_once 'includes/verificar_sesion.php';
require_once 'controllers/controlador_componentes.php';
require_once 'models/modelo_componentes.php';

$mensaje = '';
$tipo_mensaje = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $controlador = new ControladorComponentes(new ModeloComponentes($pdo));
    
    $datos = [
        'nombre' => $_POST['nombre'] ?? '',
        'descripcion' => $_POST['descripcion'] ?? '',
        'marca' => $_POST['marca'] ?? '',
        'modelo' => $_POST['modelo'] ?? '',
        'cantidad_disponible' => $_POST['cantidad_disponible'] ?? 0,
        'estado' => $_POST['estado'] ?? 'nuevo',
        'tipo_propietario' => $_POST['tipo_propietario'] ?? 'institucion',
        'id_propietario' => $_POST['tipo_propietario'] == 'institucion' ? null : $_SESSION['id_usuario'],
        'modo_prestamo' => $_POST['modo_prestamo'] ?? 'requiere_aprobacion',
        'requiere_deposito' => isset($_POST['requiere_deposito']) ? 1 : 0,
        'visibilidad' => $_POST['visibilidad'] ?? 'publico',
        'categoria' => $_POST['categoria'] ?? '',
        'codigo_inventario' => $_POST['codigo_inventario'] ?? '',
        'precio_unitario' => $_POST['precio_unitario'] ?? null
    ];
    
    $resultado = $controlador->crearComponente($datos);
    
    if ($resultado['success']) {
        $tipo_mensaje = 'success';
        $mensaje = $resultado['mensaje'];
        // Limpiar formulario después de éxito
        $_POST = [];
    } else {
        $tipo_mensaje = 'error';
        $mensaje = $resultado['mensaje'];
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Componente - STOCK SYSTEM</title>
    <link rel="stylesheet" href="assets/css/estilos.css">
    <style>
        .form-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 30px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-grid.full {
            grid-template-columns: 1fr;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }
        
        input[type="text"],
        input[type="number"],
        input[type="email"],
        input[type="date"],
        input[type="file"],
        select,
        textarea {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        input[type="text"]:focus,
        input[type="number"]:focus,
        input[type="email"]:focus,
        input[type="date"]:focus,
        input[type="file"]:focus,
        select:focus,
        textarea:focus {
            border-color: #4CAF50;
            outline: none;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }
        
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 8px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .checkbox-group label {
            margin: 0;
            cursor: pointer;
        }
        
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
        }
        
        .file-input-wrapper input[type="file"] {
            position: absolute;
            left: -9999px;
        }
        
        .file-input-label {
            display: inline-block;
            padding: 12px 20px;
            background: #f0f0f0;
            border: 2px dashed #ddd;
            border-radius: 6px;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s ease;
            width: 100%;
            box-sizing: border-box;
        }
        
        .file-input-label:hover {
            border-color: #4CAF50;
            background: #f9f9f9;
        }
        
        .file-preview {
            margin-top: 15px;
            display: none;
        }
        
        .file-preview img {
            max-width: 200px;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
        }
        
        .btn-primary {
            background: #4CAF50;
            color: white;
        }
        
        .btn-primary:hover {
            background: #45a049;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(76, 175, 80, 0.3);
        }
        
        .btn-secondary {
            background: #757575;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #616161;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: none;
        }
        
        .alert.show {
            display: block;
        }
        
        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        
        .alert-error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-top: 30px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #4CAF50;
        }
        
        .info-box {
            background: #e8f5e9;
            border-left: 4px solid #4CAF50;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 14px;
            color: #2e7d32;
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .button-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div style="display: flex;">
        <?php include 'includes/sidebar.php'; ?>
        
        <main style="flex: 1; padding: 20px;">
            <div class="form-container">
                <h1>Agregar Nuevo Componente</h1>
                
                <?php if (!empty($mensaje)): ?>
                    <div class="alert <?php echo $tipo_mensaje == 'success' ? 'alert-success' : 'alert-error'; ?> show">
                        <?php echo htmlspecialchars($mensaje); ?>
                    </div>
                <?php endif; ?>
                
                <div class="info-box">
                    <strong>ℹ️ Información:</strong> Los componentes que agregues serán visibles en el catálogo según la configuración de visibilidad que selecciones.
                </div>
                
                <form method="POST" enctype="multipart/form-data" id="formulario-componente">
                    <!-- Información Básica -->
                    <div class="section-title">Información Básica</div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="nombre">Nombre del Componente *</label>
                            <input type="text" id="nombre" name="nombre" required 
                                   value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>"
                                   placeholder="Ej: Arduino UNO">
                        </div>
                        
                        <div class="form-group">
                            <label for="categoria">Categoría</label>
                            <select id="categoria" name="categoria">
                                <option value="">Seleccionar categoría</option>
                                <option value="Microcontroladores" <?php echo ($_POST['categoria'] ?? '') == 'Microcontroladores' ? 'selected' : ''; ?>>Microcontroladores</option>
                                <option value="Sensores" <?php echo ($_POST['categoria'] ?? '') == 'Sensores' ? 'selected' : ''; ?>>Sensores</option>
                                <option value="Componentes Pasivos" <?php echo ($_POST['categoria'] ?? '') == 'Componentes Pasivos' ? 'selected' : ''; ?>>Componentes Pasivos</option>
                                <option value="LEDs" <?php echo ($_POST['categoria'] ?? '') == 'LEDs' ? 'selected' : ''; ?>>LEDs</option>
                                <option value="Módulos" <?php echo ($_POST['categoria'] ?? '') == 'Módulos' ? 'selected' : ''; ?>>Módulos</option>
                                <option value="Displays" <?php echo ($_POST['categoria'] ?? '') == 'Displays' ? 'selected' : ''; ?>>Displays</option>
                                <option value="Otro" <?php echo ($_POST['categoria'] ?? '') == 'Otro' ? 'selected' : ''; ?>>Otro</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-grid full">
                        <div class="form-group">
                            <label for="descripcion">Descripción</label>
                            <textarea id="descripcion" name="descripcion" 
                                      placeholder="Describe las características y especificaciones del componente..."><?php echo htmlspecialchars($_POST['descripcion'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="marca">Marca</label>
                            <input type="text" id="marca" name="marca" 
                                   value="<?php echo htmlspecialchars($_POST['marca'] ?? ''); ?>"
                                   placeholder="Ej: Arduino, Aosong">
                        </div>
                        
                        <div class="form-group">
                            <label for="modelo">Modelo</label>
                            <input type="text" id="modelo" name="modelo" 
                                   value="<?php echo htmlspecialchars($_POST['modelo'] ?? ''); ?>"
                                   placeholder="Ej: UNO, Rev3">
                        </div>
                    </div>
                    
                    <!-- Inventario -->
                    <div class="section-title">Inventario</div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="cantidad_disponible">Cantidad Disponible *</label>
                            <input type="number" id="cantidad_disponible" name="cantidad_disponible" 
                                   required min="0" value="<?php echo htmlspecialchars($_POST['cantidad_disponible'] ?? '0'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="estado">Estado</label>
                            <select id="estado" name="estado">
                                <option value="nuevo" <?php echo ($_POST['estado'] ?? 'nuevo') == 'nuevo' ? 'selected' : ''; ?>>Nuevo</option>
                                <option value="usado" <?php echo ($_POST['estado'] ?? '') == 'usado' ? 'selected' : ''; ?>>Usado</option>
                                <option value="dañado" <?php echo ($_POST['estado'] ?? '') == 'dañado' ? 'selected' : ''; ?>>Dañado</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="codigo_inventario">Código de Inventario</label>
                            <input type="text" id="codigo_inventario" name="codigo_inventario" 
                                   value="<?php echo htmlspecialchars($_POST['codigo_inventario'] ?? ''); ?>"
                                   placeholder="Ej: COMP-001">
                        </div>
                        
                        <div class="form-group">
                            <label for="precio_unitario">Precio Unitario (Opcional)</label>
                            <input type="number" id="precio_unitario" name="precio_unitario" 
                                   step="0.01" value="<?php echo htmlspecialchars($_POST['precio_unitario'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <!-- Propiedad y Permisos -->
                    <div class="section-title">Propiedad y Permisos</div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="tipo_propietario">Propietario</label>
                            <select id="tipo_propietario" name="tipo_propietario" onchange="actualizarPropietario()">
                                <option value="institucion" <?php echo ($_POST['tipo_propietario'] ?? 'institucion') == 'institucion' ? 'selected' : ''; ?>>Institución</option>
                                <option value="alumno" <?php echo $_SESSION['rol'] == 'alumno' && ($_POST['tipo_propietario'] ?? '') == 'alumno' ? 'selected' : ''; ?> <?php echo $_SESSION['rol'] != 'alumno' ? 'disabled' : ''; ?>>Personal (Mi cuenta)</option>
                                <option value="profesor" <?php echo $_SESSION['rol'] == 'profesor' && ($_POST['tipo_propietario'] ?? '') == 'profesor' ? 'selected' : ''; ?> <?php echo $_SESSION['rol'] != 'profesor' ? 'disabled' : ''; ?>>Personal (Mi cuenta)</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="modo_prestamo">Modo de Préstamo</label>
                            <select id="modo_prestamo" name="modo_prestamo">
                                <option value="automatico" <?php echo ($_POST['modo_prestamo'] ?? '') == 'automatico' ? 'selected' : ''; ?>>Automático (Sin aprobación)</option>
                                <option value="requiere_aprobacion" <?php echo ($_POST['modo_prestamo'] ?? 'requiere_aprobacion') == 'requiere_aprobacion' ? 'selected' : ''; ?>>Requiere Aprobación</option>
                                <option value="privado" <?php echo ($_POST['modo_prestamo'] ?? '') == 'privado' ? 'selected' : ''; ?>>Privado (No se puede prestar)</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="visibilidad">Visibilidad</label>
                            <select id="visibilidad" name="visibilidad">
                                <option value="publico" <?php echo ($_POST['visibilidad'] ?? 'publico') == 'publico' ? 'selected' : ''; ?>>Público (Todos ven)</option>
                                <option value="curso" <?php echo ($_POST['visibilidad'] ?? '') == 'curso' ? 'selected' : ''; ?>>Por Curso</option>
                                <option value="privado" <?php echo ($_POST['visibilidad'] ?? '') == 'privado' ? 'selected' : ''; ?>>Privado (Solo yo)</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <div class="checkbox-group">
                                <input type="checkbox" id="requiere_deposito" name="requiere_deposito" 
                                       <?php echo isset($_POST['requiere_deposito']) ? 'checked' : ''; ?>>
                                <label for="requiere_deposito">Requiere Depósito</label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Imagen -->
                    <div class="section-title">Imagen</div>
                    
                    <div class="form-group">
                        <label>Cargar Imagen del Componente</label>
                        <div class="file-input-wrapper">
                            <input type="file" id="imagen" name="imagen" accept="image/*" onchange="previsualizarImagen(this)">
                            <label for="imagen" class="file-input-label">
                                📷 Clic aquí para seleccionar imagen
                            </label>
                        </div>
                        <div class="file-preview" id="preview">
                            <img id="preview-img" src="" alt="Preview">
                        </div>
                    </div>
                    
                    <!-- Botones -->
                    <div class="button-group">
                        <button type="submit" class="btn btn-primary">✓ Guardar Componente</button>
                        <button type="button" class="btn btn-secondary" onclick="window.history.back()">✕ Cancelar</button>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <script>
        function actualizarPropietario() {
            const select = document.getElementById('tipo_propietario');
            // Lógica adicional si es necesaria
        }
        
        function previsualizarImagen(input) {
            const preview = document.getElementById('preview');
            const previewImg = document.getElementById('preview-img');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                };
                
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.style.display = 'none';
            }
        }
        
        // Validación del formulario
        document.getElementById('formulario-componente').addEventListener('submit', function(e) {
            const nombre = document.getElementById('nombre').value.trim();
            const cantidad = parseInt(document.getElementById('cantidad_disponible').value);
            
            if (!nombre) {
                e.preventDefault();
                alert('El nombre del componente es obligatorio');
                return;
            }
            
            if (cantidad < 0) {
                e.preventDefault();
                alert('La cantidad no puede ser negativa');
                return;
            }
        });
    </script>
</body>
</html>
