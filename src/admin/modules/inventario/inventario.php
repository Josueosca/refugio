<?php
// Ruta de conexión
$root_path = dirname(__DIR__, 4);
$conexion_path = $root_path . '/config/conexion.php';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario - Refugio Canino</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- estilos -->
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/modules/inventario/css/inventario.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/footer.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/sidebar.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/header.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/estilos.css">
    
    <!-- Para alertas -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>
<?php include_once __DIR__ . '/../../includes/verificar_sesion.php'; ?>
<body>
    <?php include __DIR__ . '/../../../includes/loader.php'; ?>
   
    <?php include $root_path . '/src/admin/includes/sidebar.php'; ?>
    <?php include $root_path . '/src/admin/includes/header.php'; ?>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="main-content">
        <div class="inventario-container">
            <!-- TÍTULO Y ACCIONES -->
            <div class="inventario-header">
                <div class="inventario-title">
                    <h1><i class="fas fa-pills icon-title"></i> Inventario Veterinario</h1>
                    <p class="subtitle">Gestión profesional de medicamentos, suministros y equipo para el refugio</p>
                </div>
                <div class="header-actions">
                    <button onclick="generarReportePDF()" class="btn btn-secondary">
                        <i class="fas fa-file-pdf"></i> Reporte PDF
                    </button>
                    <button onclick="abrirModalNuevoItem()" class="btn btn-primary">
                        <i class="fas fa-plus-circle"></i> Nuevo Medicamento
                    </button>
                </div>
            </div>

            <!-- ESTADÍSTICAS RÁPIDAS -->
            <div class="stats-grid">
                <div class="stat-card stat-orange">
                    <div class="stat-content">
                        <div class="stat-text">
                            <p class="stat-label">Total Medicamentos</p>
                            <h3 id="totalItems">0</h3>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-capsules"></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card stat-blue">
                    <div class="stat-content">
                        <div class="stat-text">
                            <p class="stat-label">Bajo Stock</p>
                            <h3 id="bajoStock">0</h3>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card stat-green">
                    <div class="stat-content">
                        <div class="stat-text">
                            <p class="stat-label">Próximos a Vencer</p>
                            <h3 id="proximoVencer">0</h3>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card stat-red">
                    <div class="stat-content">
                        <div class="stat-text">
                            <p class="stat-label">Agotados</p>
                            <h3 id="agotados">0</h3>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-times-circle"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FILTROS AVANZADOS -->
            <div class="inventario-filtros">
                <div class="filtros-grid">
                    <div class="filtro-group">
                        <label for="buscarItem"><i class="fas fa-search"></i> Buscar Medicamento</label>
                        <input type="text" id="buscarItem" placeholder="Nombre, código, proveedor..." class="filtro-input">
                    </div>

                    <div class="filtro-group">
                        <label for="filtroTipo"><i class="fas fa-tags"></i> Tipo</label>
                        <select id="filtroTipo" class="filtro-select">
                            <option value="todos">Todos los tipos</option>
                            <option value="medicamento">Medicamentos</option>
                            <option value="alimento">Alimentos</option>
                            <option value="insumo">Insumos</option>
                            <option value="higiene">Higiene</option>
                            <option value="equipo">Equipo</option>
                            <option value="donacion">Donaciones</option>
                        </select>
                    </div>

                    <div class="filtro-group">
                        <label for="filtroCategoria"><i class="fas fa-paw"></i> Especie</label>
                        <select id="filtroCategoria" class="filtro-select">
                            <option value="todos">Todas las especies</option>
                            <option value="canino">Canino</option>
                            <option value="felino">Felino</option>
                            <option value="ave">Aves</option>
                            <option value="roedor">Roedores</option>
                            <option value="reptil">Reptiles</option>
                        </select>
                    </div>

                    <div class="filtro-group">
                        <label for="filtroEstado"><i class="fas fa-chart-line"></i> Estado</label>
                        <select id="filtroEstado" class="filtro-select">
                            <option value="todos">Todos los estados</option>
                            <option value="disponible">Disponible</option>
                            <option value="agotado">Agotado</option>
                            <option value="bajo_stock">Bajo Stock</option>
                            <option value="vencido">Vencido</option>
                        </select>
                    </div>

                    <button id="aplicarFiltros" class="btn btn-outline" style="margin-top: 1.5rem;">
                        <i class="fas fa-filter"></i> Filtrar
                    </button>
                    <button id="limpiarFiltros" class="btn btn-outline" style="margin-top: 1.5rem;">
                        <i class="fas fa-broom"></i> Limpiar
                    </button>
                </div>
            </div>

            <!-- TABLA DE INVENTARIO PROFESIONAL -->
            <div class="table-container">
                <div class="table-header">
                    <div class="flex items-center justify-between">
                        <h2><i class="fas fa-list"></i> Catálogo de Medicamentos</h2>
                        <div class="flex items-center gap-2">
                            <span class="text-sm text-gray-500" id="totalResultados">Mostrando 0 items</span>
                            <button onclick="exportarExcel()" class="btn btn-sm btn-outline">
                                <i class="fas fa-file-excel"></i> Excel
                            </button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="inventario-table">
                        <thead>
                            <tr>
                                <th></th>
                                <th>Producto</th>
                                <th>Información</th>
                                <th>Stock</th>
                                <th>Caducidad</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="listaInventario">
                            <tr>
                                <td colspan="7" class="text-center">
                                    <div class="loading-state">
                                        <i class="fas fa-spinner fa-spin"></i>
                                        <p>Cargando inventario...</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- MODAL NUEVO ITEM - PROFESIONAL -->
    <div id="modalNuevoItem" class="modal-overlay hidden">
        <div class="modal-content large">
            <div class="modal-header">
                <div style="flex: 1;">
                    <h3 id="modalTitulo"><i class="fas fa-plus-circle"></i> Nuevo Medicamento</h3>
                    <p>Registre un nuevo medicamento o insumo veterinario</p>
                </div>
                <button onclick="cerrarModalNuevoItem()" class="modal-close" aria-label="Cerrar modal">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="modal-body">
                <form id="formNuevoItem" enctype="multipart/form-data">
                    <input type="hidden" name="id_item" id="formIdItem" value="">
                    
                    <div class="form-grid">
                        <!-- Columna Izquierda -->
                        <div class="space-y-6">
                            <!-- Sección de imagen removida ya que no está en la tabla -->
                            
                            <div class="form-group">
                                <label class="form-label">Nombre del Producto *</label>
                                <input type="text" name="nombre" required class="form-input"
                                       placeholder="Ej: Amoxicilina 250mg, Vacuna Antirrábica">
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Tipo *</label>
                                    <select name="tipo" required class="form-input">
                                        <option value="">Seleccionar tipo</option>
                                        <option value="medicamento">Medicamento</option>
                                        <option value="alimento">Alimento</option>
                                        <option value="insumo">Insumo</option>
                                        <option value="higiene">Higiene</option>
                                        <option value="equipo">Equipo</option>
                                        <option value="donacion">Donación</option>
                                    </select>
                                </div>
                                <!-- Especie removed: columna no disponible en el esquema de inventario -->
                            </div>
                        </div>
                        
                        <!-- Columna Derecha -->
                        <div class="space-y-6">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Cantidad Actual *</label>
                                    <input type="number" name="cantidad_actual" required 
                                           min="0" class="form-input" placeholder="0" onchange="actualizarEstado()">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Stock Mínimo *</label>
                                    <input type="number" name="cantidad_minima" required 
                                           min="1" class="form-input" placeholder="5" value="5" onchange="actualizarEstado()">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Unidad *</label>
                                    <select name="unidad" required class="form-input">
                                        <option value="">Seleccionar unidad</option>
                                        <option value="comprimidos">Comprimidos</option>
                                        <option value="cápsulas">Cápsulas</option>
                                        <option value="ml">Mililitros (ml)</option>
                                        <option value="ampollas">Ampollas</option>
                                        <option value="viales">Viales</option>
                                        <option value="dosis">Dosis</option>
                                        <option value="kg">Kilogramos (kg)</option>
                                        <option value="litros">Litros (L)</option>
                                        <option value="unidades">Unidades</option>
                                    </select>
                                </div>
                            </div>

                                <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Fecha de Vencimiento</label>
                                    <input type="date" name="fecha_vencimiento" class="form-input" onchange="actualizarEstado()">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Ubicación</label>
                                <select name="ubicacion" class="form-input">
                                    <option value="">Seleccionar ubicación</option>
                                    <option value="Almacen Principal">Almacén Principal</option>
                                    <option value="Refrigerador 1">Refrigerador 1</option>
                                    <option value="Refrigerador 2">Refrigerador 2</option>
                                    <option value="Botiquín Emergencias">Botiquín Emergencias</option>
                                    <option value="Caja Fuerte">Caja Fuerte</option>
                                    <option value="Sala Procedimientos">Sala de Procedimientos</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group full-width mt-4">
                        <label class="form-label">Proveedor</label>
                        <input type="text" name="proveedor" class="form-input"
                               placeholder="Nombre del proveedor o donante">
                    </div>

                    <div class="form-group full-width mt-4">
                        <label class="form-label">Descripción Detallada</label>
                        <textarea name="descripcion" rows="4" class="form-textarea"
                                  placeholder="Indicaciones, composición, contraindicaciones, etc."></textarea>
                    </div>

                    <!-- Estado Calculado -->
                    <div class="form-group full-width mt-4">
                        <label class="form-label">Estado Calculado</label>
                        <div id="estadoCalculado" class="estado-preview">
                            <span class="badge badge-disponible">Disponible</span>
                            <small class="text-gray-500 ml-2">Basado en stock y fecha de vencimiento</small>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <button type="button" onclick="cerrarModalNuevoItem()" class="btn btn-outline">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button id="btnGuardarItem" type="submit" form="formNuevoItem" class="btn btn-primary">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL DETALLES ITEM - PROFESIONAL -->
    <div id="modalDetallesItem" class="modal-overlay hidden">
        <div class="modal-content large">
            <div class="modal-header simple">
                <div style="flex: 1;">
                    <h3 id="detalleTitulo"></h3>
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

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    // Configurar al cargar la página
    document.addEventListener('DOMContentLoaded', function() {
        cargarInventario();
        actualizarEstadisticas();
        
        // Configurar eventos
        document.getElementById('aplicarFiltros').addEventListener('click', aplicarFiltros);
        document.getElementById('limpiarFiltros').addEventListener('click', limpiarFiltros);
        document.getElementById('buscarItem').addEventListener('input', function(e) {
            if (e.target.value.length > 2 || e.target.value.length === 0) {
                aplicarFiltros();
            }
        });
        
        document.getElementById('filtroTipo').addEventListener('change', aplicarFiltros);
        document.getElementById('filtroEstado').addEventListener('change', aplicarFiltros);
        // Ajustes dinámicos del formulario de nuevo/editar según tipo
        const tipoSelectForm = document.querySelector('select[name="tipo"]');
        if (tipoSelectForm) {
            tipoSelectForm.addEventListener('change', function(e) {
                updateFormForTipo(e.target.value);
                updateModalTitle(e.target.value);
            });
            // Inicializar opciones según el valor actual
            updateFormForTipo(tipoSelectForm.value || 'medicamento');
        }
        
        // Cerrar modales con ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                cerrarModalNuevoItem();
                cerrarModalDetalles();
            }
        });
        
        // Ajuste dinámico del header
        updateAdminHeaderHeight();
    });
    
    // Función para cargar inventario
    function cargarInventario(filtros = {}) {
        const tbody = document.getElementById('listaInventario');
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center">
                    <div class="loading-state">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p>Cargando inventario...</p>
                    </div>
                </td>
            </tr>
        `;
        
        fetch('obtener_inventario.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(filtros)
        })
        .then(response => {
            // Leer texto en todos los casos (ayuda a depurar responses no-JSON)
            return response.text().then(text => ({ ok: response.ok, status: response.status, text }));
        })
        .then(({ ok, status, text }) => {
            // Intentar parsear JSON si el backend devolvió JSON
            let data = null;
            try {
                data = text ? JSON.parse(text) : null;
            } catch (e) {
                console.warn('Respuesta no JSON de obtener_inventario.php:', text);
                mostrarError('Error en la respuesta del servidor. Por favor, revise la consola para más detalles.');
                return;
            }

            if (!ok) {
                console.error('obtener_inventario.php HTTP error', status, text);
                mostrarError(text || `Error HTTP ${status}`);
                return;
            }

            if (data && data.error) {
                console.error('obtener_inventario.php error:', data.error);
                mostrarError(data.error);
                return;
            }

            if (!Array.isArray(data) || data.length === 0) {
                mostrarInventarioVacio();
                return;
            }

            // Limpiar la tabla antes de agregar nuevos datos
            tbody.innerHTML = '';
            
            // Actualizar contador
            document.getElementById('totalResultados').textContent = `Mostrando ${data.length} items`;

            // Renderizar cada item
            data.forEach(item => {
                renderItemRow(item);
            });

            // Actualizar estadísticas con los datos
            actualizarEstadisticas(data);
        })
        .catch(error => {
            console.error('Fetch error en obtener_inventario.php:', error);
            mostrarError('Error al cargar el inventario: ' + (error.message || error));
        });
    }
    
    // Función para renderizar una fila de item - CORREGIDA
    function renderItemRow(item) {
        const tbody = document.getElementById('listaInventario');
        
        // Determinar estado y clase
        const { estado, estadoClase } = calcularEstado(item);
        
        // Formatear fechas
        const fechaVencimiento = formatearFecha(item.fecha_vencimiento);
        const diasVencimiento = calcularDiasVencimiento(item.fecha_vencimiento);
        
        // Badge de tipo - CORREGIDO: manejo seguro de valores null/undefined
        let tipoClase = 'badge-medicamento';
        let tipoTexto = 'Item';
        
        if (item.tipo) {
            switch(item.tipo.toLowerCase()) {
                case 'medicamento': 
                    tipoClase = 'badge-medicamento';
                    tipoTexto = 'Medicamento';
                    break;
                case 'alimento': 
                    tipoClase = 'badge-alimento';
                    tipoTexto = 'Alimento';
                    break;
                case 'insumo': 
                    tipoClase = 'badge-insumo';
                    tipoTexto = 'Insumo';
                    break;
                case 'higiene': 
                    tipoClase = 'badge-higiene';
                    tipoTexto = 'Higiene';
                    break;
                case 'equipo': 
                    tipoClase = 'badge-equipo';
                    tipoTexto = 'Equipo';
                    break;
                case 'donacion': 
                    tipoClase = 'badge-donacion';
                    tipoTexto = 'Donación';
                    break;
                default:
                    tipoClase = 'badge-gray-500';
                    tipoTexto = item.tipo || 'Item';
            }
        }
        
        // Badge de especie - CORREGIDO: manejo seguro de valores null/undefined
        let especieClase = 'badge-gray-500';
        let especieTexto = 'General';
        
        // `categoria_animal` no disponible en esquema; dejar la especie por defecto 'General'
        
        const row = document.createElement('tr');
        row.innerHTML = `
            <td style="width: 60px;">
                <div class="item-image-placeholder">
                    <i class="fas fa-pills"></i>
                </div>
            </td>
            <td>
                <div class="font-semibold text-gray-800">${escapeHtml(item.nombre || 'Sin nombre')}</div>
                <div class="flex items-center gap-2 mt-1">
                    <span class="badge-tipo ${tipoClase}">${escapeHtml(tipoTexto)}</span>
                    <span class="badge ${especieClase}">${escapeHtml(especieTexto)}</span>
                </div>
                <!-- Código de barras eliminado -->
            </td>
            <td>
                <div class="text-sm">
                    <div><strong>Proveedor:</strong> ${escapeHtml(item.proveedor || 'No especificado')}</div>
                    <div><strong>Ubicación:</strong> ${escapeHtml(item.ubicacion || 'Almacén')}</div>
                    <div><strong>Unidad:</strong> ${escapeHtml(item.unidad || 'N/A')}</div>
                </div>
            </td>
            <td>
                <div class="stock-info">
                    <div class="font-bold text-lg ${item.cantidad_actual <= (item.cantidad_minima || 0) ? 'text-yellow-600' : 'text-green-600'}">
                        ${item.cantidad_actual || 0}
                    </div>
                    <div class="text-sm text-gray-500">
                        Mín: ${item.cantidad_minima || 5}
                    </div>
                </div>
            </td>
            <td>
                ${fechaVencimiento}
                ${diasVencimiento < 30 && diasVencimiento > 0 ? 
                    `<div class="text-xs ${diasVencimiento < 15 ? 'text-red-600' : 'text-yellow-600'} font-semibold mt-1">
                        <i class="fas fa-clock"></i> ${diasVencimiento} días
                    </div>` : 
                    ''
                }
            </td>
            <td>
                <span class="badge ${estadoClase}">${estado}</span>
            </td>
            <td>
                <div class="acciones-tabla">
                    <button onclick="verDetallesItem(${item.id_item})" class="btn-view btn-sm" title="Ver detalles">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button onclick="editarItem(${item.id_item})" class="btn-edit btn-sm" title="Editar">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button onclick="eliminarItem(${item.id_item})" class="btn-delete btn-sm" title="Eliminar">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        `;
        tbody.appendChild(row);
    }
    
    // Función para escapar HTML
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text ? text.toString().replace(/[&<>"']/g, m => map[m]) : '';
    }
    
    // Función para calcular estado - CORREGIDA
    function calcularEstado(item) {
        let estado = 'Disponible';
        let estadoClase = 'badge-disponible';
        let hoy = new Date();
        
        // Convertir a números seguros
        const cantidadActual = parseInt(item.cantidad_actual) || 0;
        const cantidadMinima = parseInt(item.cantidad_minima) || 5;
        
        if (cantidadActual <= 0) {
            estado = 'Agotado';
            estadoClase = 'badge-agotado';
        } else if (item.fecha_vencimiento) {
            let vencimiento = new Date(item.fecha_vencimiento);
            if (isNaN(vencimiento.getTime())) {
                // Fecha inválida
                if (cantidadActual <= cantidadMinima) {
                    estado = 'Bajo Stock';
                    estadoClase = 'badge-bajo-stock';
                }
            } else if (vencimiento < hoy) {
                estado = 'Vencido';
                estadoClase = 'badge-vencido';
            } else if (cantidadActual <= cantidadMinima) {
                estado = 'Bajo Stock';
                estadoClase = 'badge-bajo-stock';
            }
        } else if (cantidadActual <= cantidadMinima) {
            estado = 'Bajo Stock';
            estadoClase = 'badge-bajo-stock';
        }
        
        return { estado, estadoClase };
    }
    
    // Función para calcular días hasta vencimiento
    function calcularDiasVencimiento(fechaVencimiento) {
        if (!fechaVencimiento) return 999;
        let hoy = new Date();
        let vencimiento = new Date(fechaVencimiento);
        
        // Verificar si la fecha es válida
        if (isNaN(vencimiento.getTime())) return 999;
        
        let diferencia = vencimiento - hoy;
        return Math.ceil(diferencia / (1000 * 60 * 60 * 24));
    }
    
    // Función para formatear fecha
    function formatearFecha(fecha) {
        if (!fecha) return '--';
        let fechaObj = new Date(fecha);
        
        // Verificar si la fecha es válida
        if (isNaN(fechaObj.getTime())) return '--';
        
        return fechaObj.toLocaleDateString('es-ES', {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
        });
    }
    
    // Función para actualizar estado en tiempo real
    function actualizarEstado() {
        const cantidad = parseInt(document.querySelector('input[name="cantidad_actual"]').value) || 0;
        const minimo = parseInt(document.querySelector('input[name="cantidad_minima"]').value) || 5;
        const fechaVenc = document.querySelector('input[name="fecha_vencimiento"]').value;
        
        let estado = 'Disponible';
        let clase = 'badge-disponible';
        
        if (cantidad <= 0) {
            estado = 'Agotado';
            clase = 'badge-agotado';
        } else if (fechaVenc) {
            const hoy = new Date();
            const vencimiento = new Date(fechaVenc);
            
            if (vencimiento < hoy) {
                estado = 'Vencido';
                clase = 'badge-vencido';
            } else if (cantidad <= minimo) {
                estado = 'Bajo Stock';
                clase = 'badge-bajo-stock';
            }
        } else if (cantidad <= minimo) {
            estado = 'Bajo Stock';
            clase = 'badge-bajo-stock';
        }
        
        document.getElementById('estadoCalculado').innerHTML = `
            <span class="badge ${clase}">${estado}</span>
            <small class="text-gray-500 ml-2">Basado en stock y fecha de vencimiento</small>
        `;
    }
    
    // Funciones para modales
    function abrirModalNuevoItem() {
        // Reiniciar formulario y ajustar campos según tipo por defecto
        document.getElementById('formNuevoItem').reset();
        document.getElementById('formIdItem').value = '';
        // Ajustar título genérico y unidades según tipo seleccionado (por defecto 'medicamento')
        const tipoSelect = document.querySelector('select[name="tipo"]');
        const tipoVal = tipoSelect ? tipoSelect.value || 'medicamento' : 'medicamento';
        updateFormForTipo(tipoVal);
        updateModalTitle(tipoVal, true);
        actualizarEstado();
        openModal('modalNuevoItem');
    }
    
    function cerrarModalNuevoItem() {
        closeModal('modalNuevoItem');
    }
    
    function verDetallesItem(id) {
        fetch(`obtener_detalles_item.php?id=${id}`)
            .then(response => response.json())
            .then(item => {
                if (item.error) {
                    Swal.fire('Error', item.error, 'error');
                    return;
                }
                
                document.getElementById('detalleTitulo').textContent = item.nombre || 'Detalles del Item';
                
                // Calcular estado
                const { estado, estadoClase } = calcularEstado(item);
                
                // Formatear información
                const fechaVencimiento = formatearFecha(item.fecha_vencimiento);
                const diasVencimiento = calcularDiasVencimiento(item.fecha_vencimiento);
                const fechaRegistro = item.fecha_registro ? new Date(item.fecha_registro).toLocaleDateString('es-ES', {
                    day: '2-digit',
                    month: 'long',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                }) : 'No registrada';
                
                // Determinar color de alerta por vencimiento
                let alertaVencimiento = '';
                if (diasVencimiento <= 0) {
                    alertaVencimiento = 'text-red-600 font-bold';
                } else if (diasVencimiento <= 30) {
                    alertaVencimiento = 'text-yellow-600 font-semibold';
                }
                
                const contenido = document.getElementById('detallesContenido');
                contenido.innerHTML = `
                    <div class="detalle-grid-profesional">
                        <!-- Información principal -->
                        <div class="detalle-info">
                            <div class="detalle-header">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-xl font-bold text-gray-800">${escapeHtml(item.nombre || 'Sin nombre')}</h4>
                                    <span class="badge ${estadoClase} text-lg">${estado}</span>
                                </div>
                                <div class="flex items-center gap-3 mt-2">
                                    <span class="badge-tipo badge-medicamento">${escapeHtml(item.tipo || 'Item')}</span>
                                    <span class="badge badge-blue-500">General</span>
                                    <!-- Código de barras eliminado -->
                                </div>
                            </div>
                            
                            <div class="detalle-stats">
                                <div class="stat-box">
                                    <div class="stat-label">Stock Actual</div>
                                    <div class="stat-value ${(item.cantidad_actual || 0) <= (item.cantidad_minima || 0) ? 'text-yellow-600' : 'text-green-600'}">
                                        ${item.cantidad_actual || 0} ${item.unidad || ''}
                                    </div>
                                    <div class="stat-sub">Mínimo: ${item.cantidad_minima || 5} ${item.unidad || ''}</div>
                                </div>
                                
                                <div class="stat-box">
                                    <div class="stat-label">Vencimiento</div>
                                    <div class="stat-value ${alertaVencimiento}">
                                        ${fechaVencimiento}
                                    </div>
                                    ${diasVencimiento < 999 ? `
                                    <div class="stat-sub ${alertaVencimiento}">
                                        <i class="fas fa-clock"></i> ${diasVencimiento <= 0 ? 'Vencido' : `${diasVencimiento} días restantes`}
                                    </div>` : ''}
                                </div>
                            </div>
                            
                            <!-- Información detallada -->
                            <div class="detalle-metadata">
                                <div class="metadata-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <div>
                                        <strong>Ubicación:</strong>
                                        <span>${escapeHtml(item.ubicacion || 'No especificada')}</span>
                                    </div>
                                </div>
                                
                                <div class="metadata-item">
                                    <i class="fas fa-truck"></i>
                                    <div>
                                        <strong>Proveedor:</strong>
                                        <span>${escapeHtml(item.proveedor || 'No especificado')}</span>
                                    </div>
                                </div>
                                
                                <div class="metadata-item">
                                    <i class="fas fa-calendar-plus"></i>
                                    <div>
                                        <strong>Registrado:</strong>
                                        <span>${fechaRegistro}</span>
                                    </div>
                                </div>
                                
                                <div class="metadata-item">
                                    <i class="fas fa-sync-alt"></i>
                                    <div>
                                        <strong>Última actualización:</strong>
                                        <span>${item.ultima_actualizacion ? new Date(item.ultima_actualizacion).toLocaleDateString('es-ES') : 'No disponible'}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Descripción -->
                    ${item.descripcion ? `
                    <div class="detalle-descripcion mt-6">
                        <h5 class="text-lg font-semibold text-gray-700 mb-2">Descripción</h5>
                        <div class="descripcion-content">
                            ${escapeHtml(item.descripcion)}
                        </div>
                    </div>` : ''}
                    
                    <!-- Acciones -->
                    <div class="detalle-acciones mt-6">
                        <div class="flex gap-3">
                            <button onclick="editarItem(${id})" class="btn btn-primary flex-1">
                                <i class="fas fa-edit"></i> Editar Medicamento
                            </button>
                            <button onclick="eliminarItem(${id})" class="btn btn-delete flex-1">
                                <i class="fas fa-trash"></i> Eliminar
                            </button>
                        </div>
                    </div>
                `;
                
                openModal('modalDetallesItem');
            })
            .catch(err => {
                console.error('Error:', err);
                Swal.fire('Error', 'No se pudieron cargar los detalles', 'error');
            });
    }
    
    function cerrarModalDetalles() {
        closeModal('modalDetallesItem');
    }
    
    function editarItem(id) {
        fetch(`obtener_detalles_item.php?id=${id}`)
            .then(response => response.json())
            .then(item => {
                if (item.error) {
                    Swal.fire('Error', item.error, 'error');
                    return;
                }
                
                document.getElementById('modalTitulo').innerHTML = '<i class="fas fa-edit"></i> Editar Item';
                document.getElementById('formIdItem').value = item.id_item;
                document.querySelector('input[name="nombre"]').value = item.nombre || '';
                document.querySelector('select[name="tipo"]').value = item.tipo || '';
                // Actualizar unidades según tipo antes de asignar valor
                updateFormForTipo(item.tipo || document.querySelector('select[name="tipo"]').value || 'medicamento');
                // categoria_animal removed from form
                document.querySelector('input[name="cantidad_actual"]').value = item.cantidad_actual || 0;
                document.querySelector('input[name="cantidad_minima"]').value = item.cantidad_minima || 5;
                document.querySelector('select[name="unidad"]').value = item.unidad || '';
                document.querySelector('input[name="fecha_vencimiento"]').value = item.fecha_vencimiento || '';
                document.querySelector('select[name="ubicacion"]').value = item.ubicacion || '';
                document.querySelector('input[name="proveedor"]').value = item.proveedor || '';
                document.querySelector('textarea[name="descripcion"]').value = item.descripcion || '';
                
                actualizarEstado();
                openModal('modalNuevoItem');
            })
            .catch(err => {
                console.error('Error:', err);
                Swal.fire('Error', 'No se pudo cargar el item para editar', 'error');
            });
    }
    
    function eliminarItem(id) {
        Swal.fire({
            title: '¿Estás seguro?',
            text: "Esta acción eliminará el medicamento permanentemente",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('eliminar_item.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id: id })
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        Swal.fire('Eliminado', 'El medicamento ha sido eliminado', 'success');
                        cargarInventario();
                        actualizarEstadisticas();
                    } else {
                        Swal.fire('Error', result.message || 'No se pudo eliminar', 'error');
                    }
                })
                .catch(err => {
                    console.error('Error:', err);
                    Swal.fire('Error', 'Error de red al eliminar', 'error');
                });
            }
        });
    }

    // Actualiza el formulario (opciones de unidad y placeholders) según el tipo seleccionado
    function updateFormForTipo(tipo) {
        const unidadSelect = document.querySelector('select[name="unidad"]');
        if (!unidadSelect) return;

        const optionsByTipo = {
            'medicamento': [ ['comprimidos','Comprimidos'], ['cápsulas','Cápsulas'], ['ml','Mililitros (ml)'], ['mg','Miligramos (mg)'], ['dosis','Dosis'] ],
            'alimento': [ ['kg','Kilogramos (kg)'], ['g','Gramos (g)'], ['unidad','Unidad'], ['l','Litros (L)'] ],
            'insumo': [ ['unidades','Unidades'], ['paquete','Paquete'], ['set','Set'] ],
            'higiene': [ ['unidades','Unidades'], ['ml','Mililitros (ml)'], ['g','Gramos (g)'] ],
            'equipo': [ ['unidad','Unidad'], ['set','Set'] ],
            'donacion': [ ['unidades','Unidades'], ['kg','Kilogramos (kg)'], ['l','Litros (L)'] ]
        };

        const opts = optionsByTipo[tipo] || optionsByTipo['insumo'];

        // Guardar valor actual para intentar conservar la selección
        const current = unidadSelect.value;
        unidadSelect.innerHTML = '';
        opts.forEach(opt => {
            const o = document.createElement('option');
            o.value = opt[0];
            o.textContent = opt[1];
            unidadSelect.appendChild(o);
        });

        // Restaurar si existe, si no seleccionar la primera
        if (current && Array.from(unidadSelect.options).some(o => o.value === current)) {
            unidadSelect.value = current;
        } else {
            unidadSelect.selectedIndex = 0;
        }

        // Actualizar título del modal para reflejar el tipo si está abierto
        updateModalTitle(tipo);
    }

    function updateModalTitle(tipo, isNew = false) {
        const titleEl = document.getElementById('modalTitulo');
        if (!titleEl) return;
        const capitalized = tipo ? tipo.charAt(0).toUpperCase() + tipo.slice(1) : 'Item';
        if (isNew) {
            titleEl.innerHTML = `<i class="fas fa-plus-circle"></i> Nuevo ${capitalized}`;
        } else {
            // Si el título actual tiene 'Editar', preservarlo
            const isEdit = titleEl.textContent.toLowerCase().includes('editar');
            titleEl.innerHTML = `<i class="fas ${isEdit ? 'fa-edit' : 'fa-plus-circle'}"></i> ${isEdit ? 'Editar' : 'Nuevo'} ${capitalized}`;
        }
    }
    
    // Funciones auxiliares
    function limpiarFiltros() {
        document.getElementById('buscarItem').value = '';
        document.getElementById('filtroTipo').value = 'todos';
        document.getElementById('filtroEstado').value = 'todos';
        aplicarFiltros();
    }
    
    function mostrarError(mensaje) {
        const tbody = document.getElementById('listaInventario');
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center">
                    <div class="error-state">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p>${escapeHtml(mensaje)}</p>
                        <button onclick="cargarInventario()" class="btn btn-primary mt-3">
                            <i class="fas fa-redo"></i> Reintentar
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }
    
    function mostrarInventarioVacio() {
        const tbody = document.getElementById('listaInventario');
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center">
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <h4>Inventario Vacío</h4>
                        <p>No hay medicamentos registrados</p>
                        <button onclick="abrirModalNuevoItem()" class="btn btn-primary mt-3">
                            <i class="fas fa-plus"></i> Agregar Primer Medicamento
                        </button>
                    </div>
                </td>
            </tr>
        `;
        document.getElementById('totalResultados').textContent = 'Mostrando 0 items';
    }
    
    // Función para aplicar filtros
    function aplicarFiltros() {
        const filtros = {
            buscar: document.getElementById('buscarItem').value,
            tipo: document.getElementById('filtroTipo').value,
            estado: document.getElementById('filtroEstado').value
        };
        
        // Convertir "todos" a vacío
        if (filtros.tipo === 'todos') filtros.tipo = '';
        if (filtros.estado === 'todos') filtros.estado = '';
        
        cargarInventario(filtros);
    }
    
    // Función para actualizar estadísticas
    function actualizarEstadisticas(inventario = null) {
        if (!inventario) {
            fetch('obtener_estadisticas_inventario.php')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('totalItems').textContent = data.total || 0;
                    document.getElementById('bajoStock').textContent = data.bajo_stock || 0;
                    document.getElementById('proximoVencer').textContent = data.proximo_vencer || 0;
                    document.getElementById('agotados').textContent = data.agotados || 0;
                });
            return;
        }
        
        // Calcular estadísticas localmente
        let hoy = new Date();
        let treintaDias = new Date();
        treintaDias.setDate(hoy.getDate() + 30);
        
        let total = inventario.length;
        let bajoStock = 0;
        let proximoVencer = 0;
        let agotados = 0;
        
        inventario.forEach(item => {
            // Agotados
            if ((item.cantidad_actual || 0) <= 0) {
                agotados++;
            }
            // Bajo stock (pero no agotado)
            else if ((item.cantidad_actual || 0) <= (item.cantidad_minima || 0)) {
                bajoStock++;
            }
            
            // Próximos a vencer (en los próximos 30 días)
            if (item.fecha_vencimiento) {
                let fechaVenc = new Date(item.fecha_vencimiento);
                if (!isNaN(fechaVenc.getTime()) && fechaVenc > hoy && fechaVenc <= treintaDias) {
                    proximoVencer++;
                }
            }
        });
        
        document.getElementById('totalItems').textContent = total;
        document.getElementById('bajoStock').textContent = bajoStock;
        document.getElementById('proximoVencer').textContent = proximoVencer;
        document.getElementById('agotados').textContent = agotados;
    }
    
    // Función para exportar a Excel
function exportarExcel() {
    Swal.fire({
        title: 'Exportar a Excel',
        text: '¿Desea exportar todo el inventario?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2A9D8F',
        cancelButtonColor: '#6C757D',
        confirmButtonText: 'Sí, exportar',
        cancelButtonText: 'Cancelar',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            return new Promise((resolve) => {
                // Obtener filtros actuales
                const filtros = {
                    buscar: document.getElementById('buscarItem').value,
                    tipo: document.getElementById('filtroTipo').value,
                    estado: document.getElementById('filtroEstado').value,
                    // categoria removed (not present in DB schema)
                };
                
                // Crear formulario dinámico para enviar filtros
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'exportar_excel.php';
                form.style.display = 'none';
                
                // Agregar filtros como campos ocultos
                Object.keys(filtros).forEach(key => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = key;
                    input.value = filtros[key];
                    form.appendChild(input);
                });
                
                // Agregar token CSRF si existe
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                if (csrfToken) {
                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = 'csrf_token';
                    csrfInput.value = csrfToken;
                    form.appendChild(csrfInput);
                }
                
                document.body.appendChild(form);
                form.submit();
                document.body.removeChild(form);
                
                // Esperar un momento antes de resolver
                setTimeout(() => resolve(), 1000);
            });
        }
    }).then((result) => {
        if (result.isDismissed) {
            Swal.fire('Cancelado', 'La exportación ha sido cancelada', 'info');
        }
    });
}
    
    // Funciones auxiliares para modales
    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('active');
        document.body.classList.add('modal-open');
        
        // Forzar posición
        forceModalPosition();
        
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
        modal.classList.remove('active');
        document.body.classList.remove('modal-open');
    }
    
    // Forzar posición de modales
    function forceModalPosition() {
        const modales = document.querySelectorAll('.modal-overlay');
        const sidebar = document.querySelector('.sidebar');
        const sidebarWidth = sidebar ? sidebar.offsetWidth : 260;
        const header = document.querySelector('.main-header');
        const headerHeight = header ? header.offsetHeight : 70;
        
        modales.forEach(modal => {
            if (!modal.classList.contains('hidden')) {
                modal.style.position = 'fixed';
                modal.style.top = '0';
                modal.style.bottom = '0';
                modal.style.zIndex = '11000';
                modal.style.background = 'rgba(0,0,0,0.5)';
                modal.style.display = 'flex';
                modal.style.alignItems = 'center';
                modal.style.justifyContent = 'center';
                modal.style.padding = '20px';
                
                if (window.innerWidth >= 769) {
                    modal.style.left = sidebarWidth + 'px';
                    modal.style.width = 'calc(100% - ' + sidebarWidth + 'px)';
                    modal.style.right = '0';
                } else {
                    modal.style.left = '0';
                    modal.style.width = '100%';
                    modal.style.alignItems = 'flex-start';
                    modal.style.paddingTop = (headerHeight + 20) + 'px';
                }
                
                const content = modal.querySelector('.modal-content');
                if (content) {
                    content.style.margin = '0 auto';
                    content.style.maxWidth = '900px';
                    content.style.width = '90%';
                }
            }
        });
    }
    
    // Manejar envío del formulario
    document.getElementById('formNuevoItem').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const form = this;
        const formData = new FormData(form);
        
        // Validaciones básicas
        if (!formData.get('nombre') || !formData.get('tipo') || !formData.get('cantidad_actual')) {
            Swal.fire('Error', 'Por favor complete todos los campos obligatorios', 'error');
            return;
        }
        
        // Mostrar loader
        let submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
            submitBtn.disabled = true;
        }
        
        // Enviar datos con FormData
        fetch('guardar_item.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                Swal.fire({
                    title: '¡Éxito!',
                    text: result.message,
                    icon: 'success',
                    showConfirmButton: false,
                    timer: 1500
                });
                cerrarModalNuevoItem();
                cargarInventario();
                actualizarEstadisticas();
            } else {
                Swal.fire('Error', result.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire('Error', 'Error de red o servidor', 'error');
        })
        .finally(() => {
            if (submitBtn) {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    });
    
    // Generar PDF
    function generarReportePDF() {
        Swal.fire({
            title: 'Generando PDF',
            text: 'Preparando reporte del inventario...',
            icon: 'info',
            showConfirmButton: false,
            allowOutsideClick: false
        });
        fetch('generar_pdf_inventario.php')
            .then(response => {
                if (!response.ok) {
                    return response.text().then(t => { throw new Error('HTTP ' + response.status + ' - ' + (t || 'Error al generar PDF')); });
                }

                const ct = (response.headers.get('Content-Type') || '').toLowerCase();

                if (ct.includes('application/pdf')) {
                    return response.blob().then(blob => ({ type: 'pdf', data: blob }));
                }

                if (ct.includes('text/html')) {
                    return response.text().then(html => ({ type: 'html', data: html }));
                }

                return response.text().then(text => { throw new Error(text || 'Respuesta no válida del servidor'); });
            })
            .then(result => {
                if (result.type === 'pdf') {
                    const url = window.URL.createObjectURL(result.data);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'inventario_refugio_' + new Date().toISOString().split('T')[0] + '.pdf';
                    document.body.appendChild(a);
                    a.click();
                    window.URL.revokeObjectURL(url);
                    document.body.removeChild(a);

                    Swal.close();
                    Swal.fire('Éxito', 'PDF generado y descargado', 'success');
                    return;
                }

                if (result.type === 'html') {
                    // Abrir HTML en nueva pestaña para que el usuario pueda imprimir/guardar como PDF
                    const w = window.open('', '_blank');
                    if (!w) throw new Error('No se pudo abrir nueva pestaña (bloqueador de ventanas emergentes)');
                    w.document.write(result.data);
                    w.document.close();
                    Swal.close();
                    Swal.fire('Aviso', 'Se abrió el reporte en una nueva pestaña. Usa imprimir/guardar como PDF desde el navegador.', 'info');
                    return;
                }
            })
            .catch(err => {
                console.error('Error:', err);
                Swal.close();
                Swal.fire('Error', 'No se pudo generar el PDF: ' + err.message, 'error');
            });
    }
    
    // Ajuste dinámico del header
    function updateAdminHeaderHeight() {
        const header = document.querySelector('.main-header');
        const root = document.documentElement;
        const h = header ? header.offsetHeight : 70;
        root.style.setProperty('--admin-header-height', h + 'px');
    }
    
    window.addEventListener('resize', function() {
        updateAdminHeaderHeight();
        forceModalPosition();
    });
    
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