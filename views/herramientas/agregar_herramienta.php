<?php
/**
 * VISTA: AGREGAR HERRAMIENTA
 * Formulario moderno para crear nuevas herramientas
 */

session_start();
require_once(__DIR__ . '/../../config/conexion.php');

// Verificar sesión
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../../index.php');
    exit;
}

// Procesar formulario si es POST
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once(__DIR__ . '/../../controllers/controlador_herramientas.php');
    $controlador = new ControladorHerramientas();
    
    $resultado = $controlador->crear($_POST);
    
    $mensaje = $resultado['mensaje'];
    $tipo_mensaje = $resultado['exito'] ? 'exito' : 'error';
    
    if ($resultado['exito']) {
        header('Location: explorar_herramientas.php?msg=creada');
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Herramienta - STOCK SYSTEM</title>
    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .formulario-container {
            max-width: 700px;
            margin: 30px auto;
            background: linear-gradient(135deg, #1e1e2e 0%, #2d2d44 100%);
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 107, 107, 0.2);
        }

        .formulario-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
            border-bottom: 2px solid rgba(255, 107, 107, 0.3);
            padding-bottom: 20px;
        }

        .formulario-header i {
            font-size: 32px;
            color: #ff6b6b;
        }

        .formulario-header h1 {
            font-size: 28px;
            color: #fff;
            margin: 0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #ccc;
            font-weight: 500;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid rgba(255, 107, 107, 0.3);
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #ff6b6b;
            background: rgba(255, 107, 107, 0.1);
            box-shadow: 0 0 10px rgba(255, 107, 107, 0.2);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .imagen-preview {
            margin-top: 10px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            text-align: center;
            border: 2px dashed rgba(255, 107, 107, 0.3);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .imagen-preview:hover {
            border-color: #ff6b6b;
            background: rgba(255, 107, 107, 0.1);
        }

        .imagen-preview img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
        }

        .imagen-preview i {
            font-size: 48px;
            color: #ff6b6b;
            display: block;
            margin-bottom: 10px;
        }

        .custom-checkbox {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        .custom-checkbox input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #ff6b6b;
        }

        .custom-checkbox label {
            margin: 0;
            cursor: pointer;
            color: #ccc;
        }

        .botones {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-enviar {
            background: linear-gradient(135deg, #ff6b6b 0%, #ff5252 100%);
            color: white;
        }

        .btn-enviar:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(255, 107, 107, 0.3);
        }

        .btn-cancelar {
            background: rgba(255, 255, 255, 0.1);
            color: #ccc;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .btn-cancelar:hover {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
        }

        .alerta {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alerta-exito {
            background: rgba(76, 175, 80, 0.2);
            border: 1px solid #4CAF50;
            color: #4CAF50;
        }

        .alerta-error {
            background: rgba(244, 67, 54, 0.2);
            border: 1px solid #f44336;
            color: #f44336;
        }

        .seccion-pares {
            background: rgba(255, 255, 255, 0.02);
            padding: 20px;
            border-radius: 10px;
            border: 1px solid rgba(255, 107, 107, 0.1);
        }

        .seccion-titulo {
            color: #ff6b6b;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 15px;
            font-weight: 700;
        }

        @media (max-width: 600px) {
            .formulario-container {
                margin: 20px;
                padding: 25px;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .botones {
                grid-template-columns: 1fr;
            }

            .formulario-header h1 {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
    <?php include(__DIR__ . '/../../includes/navbar.php'); ?>
    
    <div class="main-wrapper">
        <?php include(__DIR__ . '/../../includes/sidebar.php'); ?>
        
        <main class="main-content">
            <div class="formulario-container">
                <!-- Header -->
                <div class="formulario-header">
                    <i class="fas fa-tools"></i>
                    <h1>Agregar Herramienta</h1>
                </div>
                
                <!-- Mensaje de estado -->
                <?php if (!empty($mensaje)): ?>
                    <div class="alerta alerta-<?php echo $tipo_mensaje; ?>">
                        <i class="fas fa-<?php echo $tipo_mensaje === 'exito' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                        <span><?php echo htmlspecialchars($mensaje); ?></span>
                    </div>
                <?php endif; ?>
                
                <!-- Formulario -->
                <form method="POST" enctype="multipart/form-data">
                    <!-- Información básica -->
                    <div class="seccion-pares">
                        <p class="seccion-titulo">ℹ️ Información Básica</p>
                        
                        <div class="form-group">
                            <label for="nombre">
                                <i class="fas fa-tag"></i> Nombre de la Herramienta *
                            </label>
                            <input 
                                type="text" 
                                id="nombre" 
                                name="nombre" 
                                placeholder="Ej: Destornillador Phillips"
                                required
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="descripcion">
                                <i class="fas fa-align-left"></i> Descripción *
                            </label>
                            <textarea 
                                id="descripcion" 
                                name="descripcion" 
                                placeholder="Describe la herramienta, sus características y usos..."
                                required
                            ></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="marca">
                                    <i class="fas fa-industry"></i> Marca
                                </label>
                                <input 
                                    type="text" 
                                    id="marca" 
                                    name="marca" 
                                    placeholder="Ej: Stanley"
                                >
                            </div>
                            
                            <div class="form-group">
                                <label for="modelo">
                                    <i class="fas fa-microchip"></i> Modelo
                                </label>
                                <input 
                                    type="text" 
                                    id="modelo" 
                                    name="modelo" 
                                    placeholder="Ej: PRO-500"
                                >
                            </div>
                        </div>
                    </div>
                    
                    <!-- Inventario -->
                    <div class="seccion-pares" style="margin-top: 20px;">
                        <p class="seccion-titulo">📦 Inventario</p>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cantidad_disponible">
                                    <i class="fas fa-boxes"></i> Cantidad Disponible *
                                </label>
                                <input 
                                    type="number" 
                                    id="cantidad_disponible" 
                                    name="cantidad_disponible" 
                                    min="1"
                                    value="1"
                                    required
                                >
                            </div>
                            
                            <div class="form-group">
                                <label for="estado">
                                    <i class="fas fa-signal"></i> Estado *
                                </label>
                                <select id="estado" name="estado" required>
                                    <option value="nuevo">Nuevo</option>
                                    <option value="usado">Usado</option>
                                    <option value="dañado">Dañado</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Imagen -->
                    <div class="seccion-pares" style="margin-top: 20px;">
                        <p class="seccion-titulo">🖼️ Imagen</p>
                        
                        <div class="form-group">
                            <label for="imagen">
                                <i class="fas fa-image"></i> Selecciona una imagen
                            </label>
                            <div class="imagen-preview" id="imagenPreview" onclick="document.getElementById('imagen').click()">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Haz clic o arrastra una imagen aquí</p>
                                <small style="color: #999;">PNG, JPG, GIF (Máx. 2MB)</small>
                            </div>
                            <input 
                                type="file" 
                                id="imagen" 
                                name="imagen" 
                                accept="image/*"
                                style="display: none;"
                            >
                        </div>
                    </div>
                    
                    <!-- Permisos de préstamo -->
                    <div class="seccion-pares" style="margin-top: 20px;">
                        <p class="seccion-titulo">🔐 Permisos de Préstamo</p>
                        
                        <div class="form-group">
                            <label for="modo_prestamo">
                                <i class="fas fa-lock"></i> Modo de Préstamo *
                            </label>
                            <select id="modo_prestamo" name="modo_prestamo" required>
                                <option value="automatico">Automático (sin aprobación)</option>
                                <option value="requiere_aprobacion" selected>Requiere aprobación</option>
                                <option value="privado">Privado (solo yo)</option>
                            </select>
                        </div>
                        
                        <div class="custom-checkbox">
                            <input 
                                type="checkbox" 
                                id="requiere_deposito" 
                                name="requiere_deposito" 
                                value="1"
                            >
                            <label for="requiere_deposito">
                                <i class="fas fa-coins"></i> Requiere depósito de garantía
                            </label>
                        </div>
                        
                        <div class="form-group" style="margin-top: 15px;">
                            <label for="visibilidad">
                                <i class="fas fa-eye"></i> Visibilidad *
                            </label>
                            <select id="visibilidad" name="visibilidad" required>
                                <option value="publico" selected>Público (todos lo ven)</option>
                                <option value="curso">Solo mi curso</option>
                                <option value="privado">Privado (solo yo)</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Botones -->
                    <div class="botones">
                        <button type="submit" class="btn btn-enviar">
                            <i class="fas fa-save"></i> Guardar Herramienta
                        </button>
                        <a href="explorar_herramientas.php" class="btn btn-cancelar" style="text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 10px;">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <script>
        // Preview de imagen
        const inputImagen = document.getElementById('imagen');
        const previewDiv = document.getElementById('imagenPreview');
        
        inputImagen.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    previewDiv.innerHTML = `<img src="${event.target.result}" alt="Preview">`;
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Drag and drop
        previewDiv.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.style.borderColor = '#ff6b6b';
            this.style.background = 'rgba(255, 107, 107, 0.1)';
        });
        
        previewDiv.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.style.borderColor = 'rgba(255, 107, 107, 0.3)';
            this.style.background = 'rgba(255, 255, 255, 0.05)';
        });
        
        previewDiv.addEventListener('drop', function(e) {
            e.preventDefault();
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                inputImagen.files = files;
                const changeEvent = new Event('change', { bubbles: true });
                inputImagen.dispatchEvent(changeEvent);
            }
        });
        
        // Validación del formulario
        document.querySelector('form').addEventListener('submit', function(e) {
            const cantidad = parseInt(document.getElementById('cantidad_disponible').value);
            if (cantidad < 1) {
                e.preventDefault();
                alert('La cantidad debe ser mayor a 0');
            }
        });
    </script>
</body>
</html>
