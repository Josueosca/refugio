<?php
//session_start();

// Ruta de conexión
$root_path = dirname(__DIR__, 4); // C:\xampp\htdocs\proyecto-refugio
$conexion_path = $root_path . '/config/conexion.php';

?>

<!doctype html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jornadas de Esterilización - Refugio Canino</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
    
    <!-- estilos del módulo y admin: usar rutas absolutas para evitar problemas de resolución -->
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/modules/jornadas/css/jornadas.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/footer.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/sidebar.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/header.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/estilos.css">

</head>
<?php include_once __DIR__ . '/../../includes/verificar_sesion.php';
    ?>
<body class="h-full">
    <?php // Incluir loader reutilizable ?>
    <?php include __DIR__ . '/../../../includes/loader.php'; ?>
   
    <?php include $root_path . '/src/admin/includes/sidebar.php'; ?>
    <?php include $root_path . '/src/admin/includes/header.php'; ?>

    <!-- CONTENIDO PRINCIPAL (HTML ajustado a nuevas clases, manteniendo IDs usados por JS) -->
    <main class="main-content" id="mainContent">
        <div class="jornadas-container">
            <!-- TÍTULO Y BOTÓN NUEVA JORNADA -->
            <div class="jornadas-header">
                <div class="jornadas-title">
                    <h1>Jornadas de Esterilización</h1>
                    <p>Organiza y gestiona jornadas de esterilización masiva</p>
                </div>
                <button onclick="abrirModalNuevaJornada()" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nueva Jornada
                </button>
            </div>

            <!-- FILTROS -->
            <div class="jornadas-filtros">
                <div class="filtros-grid">
                    <div class="filtro-group">
                        <label for="buscarJornada">Buscar jornada</label>
                        <input type="text" id="buscarJornada" placeholder="Buscar por título, ubicación..." class="filtro-input">
                    </div>

                    <div class="filtro-group">
                        <label for="filtroEstado">Estado</label>
                        <select id="filtroEstado" class="filtro-select">
                            <option value="todas">Todas las jornadas</option>
                            <option value="programada">Programadas</option>
                            <option value="en_curso">En curso</option>
                            <option value="completada">Completadas</option>
                            <option value="cancelada">Canceladas</option>
                        </select>
                    </div>

                    <div class="filtro-group">
                        <label for="filtroFecha">Fecha</label>
                        <input type="text" id="filtroFecha" placeholder="Seleccionar fecha" class="filtro-input">
                    </div>

                    <button id="aplicarFiltros" class="btn btn-outline" style="margin-top: 1.5rem;">
                        <i class="fas fa-filter"></i> Filtrar
                    </button>
                </div>
            </div>

            <!-- ESTADÍSTICAS RÁPIDAS -->
            <div class="stats-grid-jornadas">
                <div class="stat-card-jornada orange">
                    <div class="stat-header-jornada">
                        <div>
                            <p>Total Jornadas</p>
                            <h3 id="totalJornadas">0</h3>
                        </div>
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                </div>

                <div class="stat-card-jornada blue">
                    <div class="stat-header-jornada">
                        <div>
                            <p>Programadas</p>
                            <h3 id="jornadasProgramadas">0</h3>
                        </div>
                        <i class="fas fa-clock"></i>
                    </div>
                </div>

                <div class="stat-card-jornada green">
                    <div class="stat-header-jornada">
                        <div>
                            <p>Animales Atendidos</p>
                            <h3 id="animalesAtendidos">0</h3>
                        </div>
                        <i class="fas fa-dog"></i>
                    </div>
                </div>

                <div class="stat-card-jornada purple">
                    <div class="stat-header-jornada">
                        <div>
                            <p>Próxima Jornada</p>
                            <h3 id="proximaJornada">--</h3>
                        </div>
                        <i class="fas fa-calendar-day"></i>
                    </div>
                </div>
            </div>

            <!-- LISTADO DE JORNADAS -->
            <div class="jornadas-list-container">
                <div class="jornadas-list-header">
                    <h2>Jornadas Programadas</h2>
                </div>

                <div id="listaJornadas" class="jornadas-list">
                    <!-- Las jornadas se cargarán aquí dinámicamente -->
                    <div class="p-8 text-center text-gray-500">
                        <i class="fas fa-calendar-alt text-4xl mb-4 text-gray-300"></i>
                        <p>Cargando jornadas...</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- MODAL NUEVA JORNADA - ESTRUCTURA CORREGIDA -->
    <div id="modalNuevaJornada" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, var(--primary), #ff8e53); color: white; padding: 1.5rem;">
                <div style="flex: 1;">
                    <h3 class="text-2xl font-bold">Nueva Jornada de Esterilización</h3>
                    <p style="opacity: 0.9; margin-top: 0.25rem;">Completa todos los campos para programar una nueva jornada</p>
                </div>
                <button onclick="cerrarModalNuevaJornada()" class="modal-close" aria-label="Cerrar modal" style="color: white;">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>

            <div class="modal-body">
                <form id="formNuevaJornada">
                    <input type="hidden" name="id_jornada" id="formIdJornada" value="">
                    <div id="jornadaConflictError" style="color:#e02424; display:none; margin-bottom:10px;"></div>
                    <div class="form-grid">
                        <!-- Columna Izquierda -->
                        <div class="space-y-6">
                            <div class="form-group">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Título de la Jornada *</label>
                                <input type="text" name="titulo" required class="form-input"
                                       placeholder="Ej: Jornada de Esterilización Masiva Zona Norte">
                            </div>

                            <div class="form-group">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Tipo *</label>
                                <select name="tipo" required class="form-input">
                                    <option value="esterilizacion">Esterilización</option>
                                    <option value="vacunacion">Vacunación</option>
                                    <option value="desparasitacion">Desparasitación</option>
                                    <option value="consulta">Consulta General</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Fecha *</label>
                                <input type="text" name="fecha" required 
                                       class="form-input fecha-picker"
                                       placeholder="Seleccionar fecha">
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                <div class="form-group">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Hora Inicio *</label>
                                    <input type="time" name="hora_inicio" required class="form-input">
                                </div>
                                <div class="form-group">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Hora Fin *</label>
                                    <input type="time" name="hora_fin" required class="form-input">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Columna Derecha -->
                        <div class="space-y-6">
                            <div class="form-group">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Ubicación *</label>
                                <input type="text" name="ubicacion" required class="form-input"
                                       placeholder="Ej: Centro de Salud Los Ángeles">
                            </div>

                            <div class="form-group">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Dirección Completa *</label>
                                <textarea name="direccion" required rows="3" class="form-textarea"
                                          placeholder="Calle, número, colonia, ciudad..."></textarea>
                            </div>

                            <div class="form-group">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Capacidad Máxima</label>
                                <input type="number" name="capacidad_maxima" min="1" class="form-input"
                                       placeholder="Número máximo de animales">
                            </div>

                            <div class="form-group">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Veterinarios Asignados</label>
                                <textarea name="veterinarios_asignados" rows="2" class="form-textarea"
                                          placeholder="Nombres de veterinarios responsables"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mt-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Descripción</label>
                        <textarea name="descripcion" rows="4" class="form-textarea"
                                  placeholder="Detalles adicionales sobre la jornada..."></textarea>
                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <button type="button" onclick="cerrarModalNuevaJornada()" class="btn btn-outline">
                    Cancelar
                </button>
                <button type="submit" form="formNuevaJornada" class="btn btn-primary">
                    <i class="fas fa-save mr-2"></i> Guardar Jornada
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL DETALLES JORNADA - ESTRUCTURA CORREGIDA -->
    <div id="modalDetallesJornada" class="modal-overlay hidden">
        <div class="modal-content large">
            <div class="modal-header simple">
                <div style="flex: 1;">
                    <h3 class="text-2xl font-bold text-gray-800" id="detalleTitulo"></h3>
                </div>
                <button onclick="cerrarModalDetalles()" class="modal-close" aria-label="Cerrar modal">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="modal-body" id="detallesContenido">
                <!-- Contenido dinámico -->
            </div>
        </div>
    </div>

    <!-- SISTEMA DE RECORDATORIOS -->
    <div id="recordatorioContainer" class="fixed bottom-4 right-4 z-40 space-y-4 hidden">
        <!-- Los recordatorios aparecerán aquí como tarjetas emergentes -->
    </div>

    <script src="../../js/script.js"></script>
    <script>
    // Configurar Flatpickr en español
    document.addEventListener('DOMContentLoaded', function() {
        // Selector de fecha para filtros
        flatpickr("#filtroFecha", {
            dateFormat: "Y-m-d",
            locale: "es",
            mode: "range",
            placeholder: "Rango de fechas"
        });
        
        // Selector de fecha en formulario
        flatpickr(".fecha-picker", {
            dateFormat: "Y-m-d",
            locale: "es",
            minDate: "today"
        });
        
        // Cargar jornadas al iniciar (sin filtro por defecto para mostrar todas, como antes)
    cargarJornadas();
        
        // Configurar recordatorios
        verificarRecordatorios();
        
        // Actualizar estadísticas cada minuto
        setInterval(actualizarEstadisticas, 60000);
        
            // Cargar estadísticas primero (rápido) para que las tarjetas muestren datos inmediatamente
            actualizarEstadisticas();
        
            // Cargar jornadas al iniciar (puede tardar más, se ejecuta en segundo plano)
            cargarJornadas();
        
        // Cerrar modales con ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                cerrarModalNuevaJornada();
                cerrarModalDetalles();
            }
        });
        
        // Forzar posición de modales después de cargar
        setTimeout(forceModalPosition, 100);
    });
    
    // Función para cargar jornadas
    function cargarJornadas(filtros = {}) {
        fetch('obtener_jornadas.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(filtros)
        })
        .then(response => response.json())
        .then(data => {
            // Guardar lista de jornadas globalmente para validaciones en tiempo real
            window.jornadasList = Array.isArray(data) ? data : [];
            const container = document.getElementById('listaJornadas');
            container.innerHTML = '';

            // Manejar error devuelto por el servidor
            if (data && data.error) {
                container.innerHTML = `
                    <div class="p-8 text-center text-red-500">
                        <i class="fas fa-exclamation-triangle text-3xl mb-3"></i>
                        <p>Error al cargar las jornadas: ${data.error}</p>
                    </div>
                `;
                return;
            }

            // Asegurarnos de que la respuesta sea un arreglo
            if (!Array.isArray(data)) {
                container.innerHTML = `
                    <div class="p-8 text-center text-red-500">
                        <i class="fas fa-exclamation-triangle text-3xl mb-3"></i>
                        <p>Respuesta inesperada del servidor al cargar jornadas.</p>
                    </div>
                `;
                console.error('Respuesta inesperada:', data);
                return;
            }

            if (data.length === 0) {
                container.innerHTML = `
                    <div class="p-12 text-center text-gray-500">
                        <i class="fas fa-calendar-times text-5xl mb-4 text-gray-300"></i>
                        <h4 class="text-xl font-medium mb-2">No hay jornadas programadas</h4>
                        <p>Comienza creando tu primera jornada de esterilización</p>
                    </div>
                `;
                return;
            }

            data.forEach(jornada => {
                const fecha = new Date(jornada.fecha + 'T' + jornada.hora_inicio);
                const ahora = new Date();
                const diasFaltantes = Math.ceil((fecha - ahora) / (1000 * 60 * 60 * 24));
                let diasHtml = '';
                if (diasFaltantes < 0) {
                    diasHtml = `<div class="text-2xl font-bold text-gray-500">Jornada antigua</div><div class="text-xs text-gray-500">fecha pasada</div>`;
                } else if (diasFaltantes === 0) {
                    diasHtml = `<div class="text-2xl font-bold text-orange-600">Hoy</div><div class="text-xs text-gray-500">Hoy</div>`;
                } else {
                    diasHtml = `<div class="text-2xl font-bold text-orange-600">${diasFaltantes}</div><div class="text-xs text-gray-500">días restantes</div>`;
                }
                
                let estadoBadge = '';
                switch(jornada.estado) {
                    case 'programada':
                        estadoBadge = `<span class="px-3 py-1 bg-blue-100 text-blue-800 text-xs font-medium rounded-full">Programada</span>`;
                        break;
                    case 'en_curso':
                        estadoBadge = `<span class="px-3 py-1 bg-green-100 text-green-800 text-xs font-medium rounded-full">En curso</span>`;
                        break;
                    case 'completada':
                        estadoBadge = `<span class="px-3 py-1 bg-gray-100 text-gray-800 text-xs font-medium rounded-full">Completada</span>`;
                        break;
                    case 'cancelada':
                        estadoBadge = `<span class="px-3 py-1 bg-red-100 text-red-800 text-xs font-medium rounded-full">Cancelada</span>`;
                        break;
                }
                
                const card = document.createElement('div');
                card.className = 'p-6 hover:bg-gray-50 cursor-pointer transition-colors jornada-card';
                card.setAttribute('data-id', jornada.id_jornada);
                card.innerHTML = `
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-3 mb-3">
                                <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-calendar-alt text-orange-600"></i>
                                </div>
                                <div>
                                    <h4 class="text-lg font-semibold text-gray-800">${jornada.titulo}</h4>
                                    <div class="flex items-center gap-3 mt-1">
                                        ${estadoBadge}
                                        <span class="text-sm text-gray-600">
                                            <i class="fas fa-clock mr-1"></i>${jornada.fecha} • ${jornada.hora_inicio} - ${jornada.hora_fin}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="ml-15">
                                <p class="text-gray-600 mb-3">
                                    <i class="fas fa-map-marker-alt mr-2 text-gray-400"></i>
                                    ${jornada.ubicacion}
                                </p>
                                <p class="text-gray-500 text-sm">
                                    <i class="fas fa-info-circle mr-2 text-gray-400"></i>
                                    ${jornada.descripcion.substring(0, 120)}${jornada.descripcion.length > 120 ? '...' : ''}
                                </p>
                            </div>
                        </div>
                        
                        <div class="flex flex-col items-end gap-3">
                            <div class="text-right">
                                ${diasHtml}
                            </div>
                            <div class="flex gap-2">
                                <button onclick="verDetallesJornada(${jornada.id_jornada})" class="btn btn-view">
                                    <i class="fas fa-eye mr-1"></i> Ver
                                </button>
                                <button onclick="editarJornada(${jornada.id_jornada})" class="btn btn-edit">
                                    <i class="fas fa-edit mr-1"></i> Editar
                                </button>
                                <button onclick="eliminarJornada(${jornada.id_jornada})" class="btn btn-delete">
                                    <i class="fas fa-trash mr-1"></i> Eliminar
                                </button>
                            </div>
                        </div>
                    </div>
                `;
                
                card.addEventListener('click', (e) => {
                    if (!e.target.closest('button')) {
                        verDetallesJornada(jornada.id_jornada);
                    }
                });
                
                container.appendChild(card);
            });
            
            // Actualizar estadísticas
            actualizarEstadisticas(data);
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('listaJornadas').innerHTML = `
                <div class="p-8 text-center text-red-500">
                    <i class="fas fa-exclamation-triangle text-3xl mb-3"></i>
                    <p>Error al cargar las jornadas</p>
                </div>
            `;
        });
    }
    
    // Función para actualizar estadísticas
    function actualizarEstadisticas(jornadas = null) {
        if (!jornadas) {
            fetch('obtener_estadisticas.php')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('totalJornadas').textContent = data.total_jornadas || 0;
                    document.getElementById('jornadasProgramadas').textContent = data.programadas || 0;
                    document.getElementById('animalesAtendidos').textContent = data.animales_atendidos || 0;
                    document.getElementById('proximaJornada').textContent = data.proxima_fecha || '--';
                });
        }

        // Valida en tiempo real si existe una jornada que choque (misma fecha, horas solapadas y misma ubicacion)
        function validarConflictoJornada() {
            const form = document.getElementById('formNuevaJornada');
            if (!form) return true;

            const fecha = form.querySelector('input[name="fecha"]').value;
            const horaInicio = form.querySelector('input[name="hora_inicio"]').value;
            const horaFin = form.querySelector('input[name="hora_fin"]').value;
            const ubicacion = (form.querySelector('input[name="ubicacion"]').value || '').trim().toLowerCase();
            const idActual = document.getElementById('formIdJornada').value || null;
            const errorEl = document.getElementById('jornadaConflictError');

            // Reset
            if (errorEl) { errorEl.style.display = 'none'; errorEl.textContent = ''; }
            window.jornadaConflict = false;

            if (!fecha || !horaInicio || !horaFin) return true;

            // validar horas
            const toMinutes = (t) => {
                const parts = t.split(':'); if (parts.length < 2) return null;
                return parseInt(parts[0],10)*60 + parseInt(parts[1],10);
            };
            const startA = toMinutes(horaInicio);
            const endA = toMinutes(horaFin);
            if (startA === null || endA === null) return true;

            const jornadas = window.jornadasList || [];
            for (let j of jornadas) {
                // Ignorar la misma jornada en edición
                if (idActual && String(j.id_jornada) === String(idActual)) continue;
                if (!j.fecha) continue;
                if (j.fecha !== fecha) continue; // diferente fecha

                // comparar ubicacion: solo conflicto si misma ubicacion (normalizar)
                const ubicJ = (j.ubicacion || '').trim().toLowerCase();
                if (!ubicJ || !ubicacion) continue; // si no hay ubicacion registrada no consideramos
                if (ubicJ !== ubicacion) continue; // distinto lugar -> permitir

                const startB = toMinutes(j.hora_inicio || '00:00');
                const endB = toMinutes(j.hora_fin || '00:00');
                if (startB === null || endB === null) continue;

                // solapamiento: startA < endB && startB < endA
                if (startA < endB && startB < endA) {
                    // conflicto
                    if (errorEl) {
                        errorEl.textContent = `Conflicto: ya existe una jornada en ${j.ubicacion} con horario ${j.hora_inicio} - ${j.hora_fin} el ${j.fecha}`;
                        errorEl.style.display = 'block';
                    }
                    window.jornadaConflict = true;
                    return false;
                }
            }
            return true;
        }

        // Listeners para validar en tiempo real
        (function setupJornadaValidation() {
            const form = document.getElementById('formNuevaJornada');
            if (!form) return;
            const fields = ['fecha','hora_inicio','hora_fin','ubicacion'];
            fields.forEach(name => {
                const el = form.querySelector(`[name="${name}"]`);
                if (!el) return;
                el.addEventListener('input', validarConflictoJornada);
                el.addEventListener('change', validarConflictoJornada);
            });

            // Evitar submit si hay conflicto
            form.addEventListener('submit', function(e) {
                if (window.jornadaConflict) {
                    e.preventDefault();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Conflicto de horario', 'La jornada superpone con otra en la misma ubicación. Ajusta fecha/hora o la ubicación.', 'error');
                    } else {
                        alert('Conflicto de horario: existe otra jornada en la misma ubicación y horario.');
                    }
                }
            });
        })();
    }
    
    // FUNCIÓN CLAVE: Forzar posición correcta de modales
    function forceModalPosition() {
        const modales = document.querySelectorAll('.modal-overlay');
        const sidebar = document.querySelector('.sidebar');
        const sidebarWidth = sidebar ? sidebar.offsetWidth : 260;
        const header = document.querySelector('.main-header');
        const headerHeight = header ? header.offsetHeight : 70;
        
        modales.forEach(modal => {
            if (!modal.classList.contains('hidden')) {
                // Forzar estilos inline
                modal.style.position = 'fixed';
                modal.style.top = '0';
                modal.style.bottom = '0';
                modal.style.zIndex = '11000';
                modal.style.background = 'rgba(0,0,0,0.5)';
                modal.style.display = 'flex';
                modal.style.alignItems = 'center';
                modal.style.justifyContent = 'center';
                modal.style.padding = '20px';
                
                // En desktop: respetar sidebar
                if (window.innerWidth >= 769) {
                    modal.style.left = sidebarWidth + 'px';
                    modal.style.width = 'calc(100% - ' + sidebarWidth + 'px)';
                    modal.style.right = '0';
                } else {
                    // En móvil: respetar header
                    modal.style.left = '0';
                    modal.style.width = '100%';
                    modal.style.alignItems = 'flex-start';
                    modal.style.paddingTop = (headerHeight + 20) + 'px';
                }
                
                // Centrar contenido dentro del área disponible
                const content = modal.querySelector('.modal-content');
                if (content) {
                    content.style.margin = '0 auto';
                    content.style.maxWidth = '900px';
                    content.style.width = '90%';
                }
            }
        });
    }
    
    // Funciones para modales
    function openModal(modalId, focusSelector = null) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        modal.classList.remove('hidden');
        document.body.classList.add('modal-open');

        // Enfocar un elemento dentro del modal si se indica
        if (focusSelector) {
            const el = modal.querySelector(focusSelector);
            if (el) el.focus();
        }

        // Forzar posición después de abrir
        setTimeout(forceModalPosition, 10);
        
        // Cerrar al hacer clic en el overlay
        function onOverlayClick(e) {
            if (e.target === modal) {
                closeModal(modalId);
                modal.removeEventListener('click', onOverlayClick);
            }
        }
        modal.addEventListener('click', onOverlayClick);
    }

    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('modal-open');
    }

    function abrirModalNuevaJornada() {
        document.getElementById('formNuevaJornada').reset();
        openModal('modalNuevaJornada', 'input[name="titulo"]');
    }
    
    function cerrarModalNuevaJornada() {
        closeModal('modalNuevaJornada');
    }
    
    function verDetallesJornada(id) {
        fetch(`obtener_detalles_jornada.php?id=${id}`)
            .then(response => response.json())
            .then(jornada => {
                if (jornada.error) {
                    alert('Error: ' + jornada.error);
                    return;
                }

                document.getElementById('detalleTitulo').textContent = jornada.titulo;
                
                const contenido = document.getElementById('detallesContenido');
                contenido.innerHTML = `
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <!-- Información principal -->
                        <div class="lg:col-span-2 space-y-6">
                            <div class="bg-gray-50 rounded-xl p-5">
                                <h4 class="font-semibold text-gray-800 mb-3">Descripción</h4>
                                <p class="text-gray-600">${jornada.descripcion || 'Sin descripción'}</p>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div class="bg-gray-50 rounded-xl p-5">
                                    <h4 class="font-semibold text-gray-800 mb-2">Fecha y Horario</h4>
                                    <p class="text-gray-600">${jornada.fecha} - ${jornada.hora_inicio} - ${jornada.hora_fin}</p>
                                    <p class="text-gray-600 mt-1">Duración estimada</p>
                                </div>
                                
                                <div class="bg-gray-50 rounded-xl p-5">
                                    <h4 class="font-semibold text-gray-800 mb-2">Ubicación</h4>
                                    <p class="text-gray-600">${jornada.ubicacion}</p>
                                    <p class="text-gray-600 mt-1 text-sm">${jornada.direccion}</p>
                                </div>
                            </div>
                            
                            <div class="bg-gray-50 rounded-xl p-5">
                                <h4 class="font-semibold text-gray-800 mb-3">Veterinarios Asignados</h4>
                                <p class="text-gray-600">${jornada.veterinarios_asignados || 'Por asignar'}</p>
                            </div>
                        </div>
                        
                        <!-- Estadísticas -->
                        <div class="space-y-6">
                            <div class="bg-orange-50 rounded-xl p-5 border border-orange-100">
                                <h4 class="font-semibold text-gray-800 mb-3">Estado</h4>
                                <div class="mb-4">
                                    ${jornada.estado === 'programada' ? '<span class="px-3 py-1 bg-blue-100 text-blue-800 text-xs font-medium rounded-full">Programada</span>' : jornada.estado}
                                </div>
                                
                                <div class="space-y-3">
                                    <div>
                                        <p class="text-sm text-gray-600">Capacidad: ${jornada.capacidad_maxima || 'No definida'}</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-white rounded-xl p-5 border border-gray-200">
                                <h4 class="font-semibold text-gray-800 mb-4">Acciones</h4>
                                <div class="space-y-3">
                                    <button onclick="editarJornada(${id})" class="px-4 py-2 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 text-sm font-medium">Editar</button>
                                    <button onclick="eliminarJornada(${id})" class="px-4 py-2 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 text-sm font-medium">Eliminar</button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                openModal('modalDetallesJornada');
            });
    }
    
    function cerrarModalDetalles() {
        closeModal('modalDetallesJornada');
    }

    // Editar jornada: rellenar formulario y abrir modal
    function editarJornada(id) {
        fetch(`obtener_detalles_jornada.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    alert('Error: ' + data.error);
                    return;
                }

                const form = document.getElementById('formNuevaJornada');
                // Rellenar campos (si existen)
                document.getElementById('formIdJornada').value = data.id_jornada || id;
                if (form.querySelector('input[name="titulo"]')) form.querySelector('input[name="titulo"]').value = data.titulo || '';
                if (form.querySelector('select[name="tipo"]')) form.querySelector('select[name="tipo"]').value = data.tipo || '';
                if (form.querySelector('input[name="fecha"]')) form.querySelector('input[name="fecha"]').value = data.fecha || '';
                if (form.querySelector('input[name="hora_inicio"]')) form.querySelector('input[name="hora_inicio"]').value = data.hora_inicio || '';
                if (form.querySelector('input[name="hora_fin"]')) form.querySelector('input[name="hora_fin"]').value = data.hora_fin || '';
                if (form.querySelector('input[name="ubicacion"]')) form.querySelector('input[name="ubicacion"]').value = data.ubicacion || '';
                if (form.querySelector('textarea[name="direccion"]')) form.querySelector('textarea[name="direccion"]').value = data.direccion || '';
                if (form.querySelector('input[name="capacidad_maxima"]')) form.querySelector('input[name="capacidad_maxima"]').value = data.capacidad_maxima || '';
                if (form.querySelector('textarea[name="veterinarios_asignados"]')) form.querySelector('textarea[name="veterinarios_asignados"]').value = data.veterinarios_asignados || '';
                if (form.querySelector('textarea[name="descripcion"]')) form.querySelector('textarea[name="descripcion"]').value = data.descripcion || '';

                openModal('modalNuevaJornada', 'input[name="titulo"]');
            })
            .catch(err => {
                console.error('Error al obtener jornada:', err);
                alert('Error al obtener detalles de la jornada.');
            });
    }

    // Eliminar jornada con confirmación
    function eliminarJornada(id) {
        if (!confirm('¿Estás seguro de eliminar esta jornada? Esta acción no se puede deshacer.')) return;

        fetch('eliminar_jornada.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                alert('✓ ' + (result.message || 'Jornada eliminada'));
                cargarJornadas();
                actualizarEstadisticas();
            } else {
                alert('✗ ' + (result.message || 'No se pudo eliminar la jornada'));
            }
        })
        .catch(err => {
            console.error('Error al eliminar jornada:', err);
            alert('Error de red al eliminar la jornada');
        });
    }
    
    // Función para verificar recordatorios
    function verificarRecordatorios() {
        fetch('verificar_recordatorios.php')
            .then(response => response.json())
            .then(recordatorios => {
                const container = document.getElementById('recordatorioContainer');

                // Si la respuesta no es un array, puede ser un objeto con estado/errores.
                if (!Array.isArray(recordatorios)) {
                    // Si viene un error, ocultar contenedor y registrar para diagnóstico
                    if (recordatorios && recordatorios.error) {
                        console.warn('verificar_recordatorios returned error:', recordatorios.error);
                    } else {
                        console.info('verificar_recordatorios returned non-array response:', recordatorios);
                    }
                    container.classList.add('hidden');
                    return;
                }

                if (recordatorios.length === 0) {
                    container.classList.add('hidden');
                    return;
                }

                container.classList.remove('hidden');
                container.innerHTML = '';

                recordatorios.forEach(recordatorio => {
                    const card = document.createElement('div');
                    card.className = 'bg-white rounded-xl shadow-lg p-5 max-w-sm border-l-4 border-orange-500 animate-slideIn';
                    card.innerHTML = `
                        <div class="flex items-start gap-3">
                            <div class="bg-orange-100 p-3 rounded-lg">
                                <i class="fas fa-bell text-orange-600"></i>
                            </div>
                            <div class="flex-1">
                                <h5 class="font-semibold text-gray-800">Recordatorio: ${recordatorio.titulo}</h5>
                                <p class="text-sm text-gray-600 mt-1">${recordatorio.descripcion}</p>
                                <div class="flex items-center justify-between mt-3">
                                    <span class="text-xs text-gray-500">
                                        <i class="far fa-clock mr-1"></i>En ${recordatorio.dias_faltantes} días
                                    </span>
                                    <button onclick="this.parentElement.parentElement.parentElement.remove()" class="text-gray-400 hover:text-gray-600">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                    container.appendChild(card);

                    // Auto-eliminar después de 30 segundos
                    setTimeout(() => {
                        if (card.parentElement) {
                            card.remove();
                        }
                    }, 30000);
                });
                // Después de cargar jornadas, re-ejecutar validación si el modal está abierto
                if (document.getElementById('modalNuevaJornada') && !document.getElementById('modalNuevaJornada').classList.contains('hidden')) {
                    validarConflictoJornada();
                }
            })
            .catch(err => {
                console.error('Error al obtener recordatorios:', err);
            });
    }
    
    // Verificar recordatorios cada 5 minutos
    setInterval(verificarRecordatorios, 300000);
    
    // Estilos para animación de recordatorios
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .animate-slideIn {
            animation: slideIn 0.3s ease-out forwards;
        }
        
        .jornada-card:hover {
            background-color: #f9fafb;
        }
    `;
    document.head.appendChild(style);
    
    // Manejar envío del formulario de nueva jornada
    document.getElementById('formNuevaJornada').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const form = this;
        const formData = new FormData(form);
        
        console.log('Datos del formulario:', Object.fromEntries(formData));
        
        // Mostrar loader
        // El botón de submit está fuera del <form> en el modal footer, por eso lo buscamos también por atributo form
        let submitBtn = form.querySelector('button[type="submit"]');
        if (!submitBtn) submitBtn = document.querySelector(`button[type="submit"][form="${form.id}"]`);
        const originalText = submitBtn ? submitBtn.innerHTML : null;
        if (submitBtn) {
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Guardando...';
            submitBtn.disabled = true;
        }
        
        // Enviar datos usando AJAX
        fetch('guardar_jornada.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            console.log('Estado de respuesta:', response.status);
            return response.json();
        })
        .then(result => {
            console.log('Resultado:', result);
            
            if (result.success) {
                // Mostrar mensaje de éxito
                alert('✓ ' + result.message);
                
                // Cerrar modal
                cerrarModalNuevaJornada();
                
                // Recargar la lista de jornadas
                cargarJornadas();
                
                // Actualizar estadísticas
                actualizarEstadisticas();
            } else {
                alert('✗ ' + result.message);
            }
        })
        .catch(error => {
            console.error('Error en la solicitud:', error);
            alert('Error de red o servidor. Verifica la consola para más detalles.');
        })
        .finally(() => {
            // Restaurar botón
            if (submitBtn) {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    });

    // Ajuste dinámico de --admin-header-height
    function updateAdminHeaderHeight() {
        const header = document.querySelector('.main-header');
        const root = document.documentElement;
        const h = header ? header.offsetHeight : 70;
        root.style.setProperty('--admin-header-height', h + 'px');
    }

    // Ejecutar al cargar y al redimensionar
    window.addEventListener('load', updateAdminHeaderHeight);
    window.addEventListener('resize', function() {
        updateAdminHeaderHeight();
        forceModalPosition(); // Recalcular posición de modales
    });

    // También ajustar cuando se abre/cierra el sidebar
    document.querySelectorAll('.mobile-menu-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            setTimeout(function() {
                updateAdminHeaderHeight();
                forceModalPosition();
            }, 320);
        });
    });

    </script>
</body>
</html>