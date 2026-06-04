/**
 * SCRIPT GLOBAL - STOCK SYSTEM
 * Funciones auxiliares y utilidades
 */

// ============================================
// FUNCIONES DE AUTENTICACIÓN Y SESIONES
// ============================================

/**
 * Cerrar sesión de forma segura
 */
function cerrarSesion() {
    if (confirm('¿Estás seguro de que deseas cerrar sesión?')) {
        fetch('logout.php', {
            method: 'POST'
        }).then(response => {
            if (response.ok) {
                window.location.href = 'index.php';
            }
        });
    }
}

// ============================================
// FUNCIONES DE GESTIÓN DE COMPONENTES
// ============================================

/**
 * Eliminar componente de forma asíncrona
 */
function eliminarComponente(id_componente) {
    if (confirm('¿Estás seguro de que deseas eliminar este componente?')) {
        fetch('ajax/eliminar_componente.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id_componente: id_componente
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.exito) {
                mostrarNotificacion('Componente eliminado exitosamente', 'exito');
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                mostrarNotificacion(data.mensaje, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            mostrarNotificacion('Error al eliminar el componente', 'error');
        });
    }
}

/**
 * Editar componente (redirige al formulario)
 */
function editarComponente(id_componente) {
    window.location.href = `views/componentes/editar_componente.php?id=${id_componente}`;
}

// ============================================
// FUNCIONES DE GESTIÓN DE HERRAMIENTAS
// ============================================

/**
 * Eliminar herramienta de forma asíncrona
 */
function eliminarHerramienta(id_herramienta) {
    if (confirm('¿Estás seguro de que deseas eliminar esta herramienta?')) {
        fetch('ajax/eliminar_herramienta.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id_herramienta: id_herramienta
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.exito) {
                mostrarNotificacion('Herramienta eliminada exitosamente', 'exito');
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                mostrarNotificacion(data.mensaje, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            mostrarNotificacion('Error al eliminar la herramienta', 'error');
        });
    }
}

/**
 * Editar herramienta (redirige al formulario)
 */
function editarHerramienta(id_herramienta) {
    window.location.href = `views/herramientas/editar_herramienta.php?id=${id_herramienta}`;
}

// ============================================
// FUNCIONES DE PRÉSTAMOS
// ============================================

/**
 * Solicitar componente o herramienta en préstamo
 */
function solicitarPrestamo(tipo, id_item) {
    const tipoNombre = tipo === 'componente' ? 'componente' : 'herramienta';
    const cantidad = prompt(`¿Cuánta cantidad de ${tipoNombre}(s) deseas solicitar?`, '1');
    
    if (cantidad === null || isNaN(cantidad) || cantidad < 1) {
        return;
    }
    
    fetch('ajax/crear_solicitud.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            tipo_item: tipo,
            id_item: id_item,
            cantidad: parseInt(cantidad)
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.exito) {
            mostrarNotificacion('Solicitud de préstamo creada exitosamente', 'exito');
        } else {
            mostrarNotificacion(data.mensaje, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        mostrarNotificacion('Error al crear la solicitud de préstamo', 'error');
    });
}

/**
 * Solicitar componente
 */
function solicitarComponente(id_componente) {
    solicitarPrestamo('componente', id_componente);
}

/**
 * Solicitar herramienta
 */
function solicitarHerramienta(id_herramienta) {
    solicitarPrestamo('herramienta', id_herramienta);
}

// ============================================
// FUNCIONES DE INTERFAZ/UI
// ============================================

/**
 * Mostrar notificación toast
 */
function mostrarNotificacion(mensaje, tipo = 'info', duracion = 3000) {
    const notificacion = document.createElement('div');
    notificacion.className = `notificacion notificacion-${tipo}`;
    notificacion.innerHTML = `
        <div class="notificacion-contenido">
            <i class="fas fa-${tipo === 'exito' ? 'check-circle' : tipo === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${mensaje}</span>
        </div>
    `;
    
    // Estilos inline para las notificaciones
    notificacion.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${tipo === 'exito' ? 'rgba(76, 175, 80, 0.95)' : tipo === 'error' ? 'rgba(244, 67, 54, 0.95)' : 'rgba(33, 150, 243, 0.95)'};
        color: white;
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        z-index: 9999;
        display: flex;
        align-items: center;
        gap: 10px;
        animation: slideInRight 0.3s ease;
    `;
    
    document.body.appendChild(notificacion);
    
    setTimeout(() => {
        notificacion.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => notificacion.remove(), 300);
    }, duracion);
}

/**
 * Alternar menú responsive
 */
function alternarSidebar() {
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        sidebar.classList.toggle('activo');
    }
}

/**
 * Cerrar sidebar al hacer clic fuera
 */
document.addEventListener('click', function(event) {
    const sidebar = document.querySelector('.sidebar');
    const toggleBtn = document.querySelector('.sidebar-toggle');
    
    if (sidebar && toggleBtn && !sidebar.contains(event.target) && !toggleBtn.contains(event.target)) {
        if (window.innerWidth < 1024) {
            sidebar.classList.remove('activo');
        }
    }
});

/**
 * Manejar responsive del sidebar
 */
window.addEventListener('resize', function() {
    const sidebar = document.querySelector('.sidebar');
    if (window.innerWidth >= 1024) {
        if (sidebar) sidebar.classList.remove('activo');
    }
});

// ============================================
// FUNCIONES DE FORMULARIOS
// ============================================

/**
 * Validar formulario antes de enviar
 */
function validarFormulario(formulario) {
    const campos = formulario.querySelectorAll('[required]');
    let valido = true;
    
    campos.forEach(campo => {
        if (!campo.value.trim()) {
            campo.classList.add('error');
            valido = false;
        } else {
            campo.classList.remove('error');
        }
    });
    
    return valido;
}

/**
 * Limpiar formulario
 */
function limpiarFormulario(formulario) {
    formulario.reset();
    formulario.querySelectorAll('.error').forEach(campo => {
        campo.classList.remove('error');
    });
}

// ============================================
// FUNCIONES DE BÚSQUEDA Y FILTROS
// ============================================

/**
 * Filtrar elementos en tiempo real
 */
function filtrarElementos(inputId, containerClass) {
    const input = document.getElementById(inputId);
    if (!input) return;
    
    input.addEventListener('keyup', function() {
        const termino = this.value.toLowerCase();
        const elementos = document.querySelectorAll(`.${containerClass}`);
        
        elementos.forEach(elemento => {
            const texto = elemento.textContent.toLowerCase();
            elemento.style.display = texto.includes(termino) ? '' : 'none';
        });
    });
}

// ============================================
// FUNCIONES DE ALMACENAMIENTO LOCAL
// ============================================

/**
 * Guardar datos en localStorage
 */
function guardarLocal(clave, valor) {
    try {
        localStorage.setItem(clave, JSON.stringify(valor));
        return true;
    } catch (error) {
        console.error('Error al guardar en localStorage:', error);
        return false;
    }
}

/**
 * Obtener datos de localStorage
 */
function obtenerLocal(clave) {
    try {
        const valor = localStorage.getItem(clave);
        return valor ? JSON.parse(valor) : null;
    } catch (error) {
        console.error('Error al obtener de localStorage:', error);
        return null;
    }
}

/**
 * Eliminar datos de localStorage
 */
function eliminarLocal(clave) {
    try {
        localStorage.removeItem(clave);
        return true;
    } catch (error) {
        console.error('Error al eliminar de localStorage:', error);
        return false;
    }
}

// ============================================
// INICIALIZACIÓN AL CARGAR LA PÁGINA
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    // Agregar animaciones CSS si no existen
    if (!document.querySelector('style[data-stock-system]')) {
        const style = document.createElement('style');
        style.setAttribute('data-stock-system', 'true');
        style.innerHTML = `
            @keyframes slideInRight {
                from {
                    transform: translateX(400px);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            
            @keyframes slideOutRight {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(400px);
                    opacity: 0;
                }
            }
            
            @keyframes slideInDown {
                from {
                    transform: translateY(-20px);
                    opacity: 0;
                }
                to {
                    transform: translateY(0);
                    opacity: 1;
                }
            }
            
            .error {
                border-color: #f44336 !important;
                background-color: rgba(244, 67, 54, 0.1) !important;
            }
        `;
        document.head.appendChild(style);
    }
    
    // Inicializar tooltips si existen
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(elemento => {
        elemento.addEventListener('mouseenter', mostrarTooltip);
        elemento.addEventListener('mouseleave', ocultarTooltip);
    });
});

/**
 * Mostrar tooltip
 */
function mostrarTooltip(event) {
    const tooltip = event.target.getAttribute('data-tooltip');
    if (!tooltip) return;
    
    const div = document.createElement('div');
    div.className = 'tooltip-display';
    div.innerHTML = tooltip;
    div.style.cssText = `
        position: absolute;
        background: rgba(0, 0, 0, 0.9);
        color: white;
        padding: 8px 12px;
        border-radius: 4px;
        font-size: 12px;
        white-space: nowrap;
        z-index: 10000;
        pointer-events: none;
    `;
    
    document.body.appendChild(div);
    
    const rect = event.target.getBoundingClientRect();
    div.style.left = (rect.left + rect.width / 2 - div.offsetWidth / 2) + 'px';
    div.style.top = (rect.top - div.offsetHeight - 10) + 'px';
    
    event.target.tooltipElement = div;
}

/**
 * Ocultar tooltip
 */
function ocultarTooltip(event) {
    if (event.target.tooltipElement) {
        event.target.tooltipElement.remove();
    }
}

// ============================================
// FUNCIONES DE UTILIDAD
// ============================================

/**
 * Formatear fecha
 */
function formatearFecha(fecha) {
    const opciones = {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    };
    return new Date(fecha).toLocaleDateString('es-ES', opciones);
}

/**
 * Copiar al portapapeles
 */
function copiarPortapapeles(texto) {
    navigator.clipboard.writeText(texto).then(() => {
        mostrarNotificacion('Copiado al portapapeles', 'exito', 2000);
    }).catch(() => {
        mostrarNotificacion('Error al copiar', 'error', 2000);
    });
}

/**
 * Descargar archivo
 */
function descargarArchivo(contenido, nombreArchivo, tipo = 'text/plain') {
    const elemento = document.createElement('a');
    elemento.setAttribute('href', 'data:' + tipo + ';charset=utf-8,' + encodeURIComponent(contenido));
    elemento.setAttribute('download', nombreArchivo);
    elemento.style.display = 'none';
    
    document.body.appendChild(elemento);
    elemento.click();
    document.body.removeChild(elemento);
}

// ============================================
// CONSOLE LOG PERSONALIZADO
// ============================================

console.log('%c🚀 STOCK SYSTEM v1.0', 'color: #ff6b6b; font-size: 16px; font-weight: bold;');
console.log('%cSistema de gestión de inventario escolar', 'color: #ff6b6b; font-size: 12px;');
