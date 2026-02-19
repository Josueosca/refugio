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
    <title>Historial Médico - Refugio Canino</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- estilos -->
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/modules/medico/css/historial_medico.css">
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
        <div class="historial-medico-container">
            <!-- TÍTULO Y ACCIONES -->
            <div class="historial-header">
                <div class="historial-title">
                    <h1><i class="fas fa-stethoscope icon-title"></i> Historial Médico</h1>
                    <p class="subtitle">Gestión de tratamientos y consultas veterinarias</p>
                </div>
                <div class="header-actions">
                    <button onclick="generarReportePDF()" class="btn-pdf">
                        <i class="fas fa-file-pdf"></i> Generar PDF
                    </button>
                    <button onclick="abrirModalNuevaConsulta()" class="btn-nueva-consulta">
                        <i class="fas fa-plus"></i> Nueva Consulta
                    </button>
                </div>
            </div>

            <!-- ESTADÍSTICAS RÁPIDAS -->
            <div class="stats-grid">
                <div class="stat-card stat-purple">
                    <div class="stat-content">
                        <div class="stat-text">
                            <p class="stat-label">Consultas Hoy</p>
                            <h3 id="consultasHoy">0</h3>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card stat-orange">
                    <div class="stat-content">
                        <div class="stat-text">
                            <p class="stat-label">Tratamientos Activos</p>
                            <h3 id="tratamientosActivos">0</h3>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-prescription-bottle-alt"></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card stat-blue">
                    <div class="stat-content">
                        <div class="stat-text">
                            <p class="stat-label">Vacunas Pendientes</p>
                            <h3 id="vacunasPendientes">0</h3>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-syringe"></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card stat-green">
                    <div class="stat-content">
                        <div class="stat-text">
                            <p class="stat-label">Animales Sanos</p>
                            <h3 id="animalesSanos">0</h3>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FILTROS -->
            <div class="historial-filtros">
                <div class="filtros-grid">
                    <div class="filtro-group">
                        <label for="buscarAnimal">Buscar animal</label>
                        <input type="text" id="buscarAnimal" placeholder="Nombre del animal..." class="filtro-input">
                    </div>

                    <div class="filtro-group">
                        <label for="filtroEstado">Estado de Salud</label>
                        <select id="filtroEstado" class="filtro-select">
                            <option value="todos">Todos</option>
                            <option value="sano">Sano</option>
                            <option value="en_tratamiento">En Tratamiento</option>
                            <option value="grave">Grave</option>
                            <option value="recuperacion">En Recuperación</option>
                        </select>
                    </div>

                    <div class="filtro-group">
                        <label for="filtroFecha">Fecha</label>
                        <select id="filtroFecha" class="filtro-select">
                            <option value="todos">Todas las fechas</option>
                            <option value="hoy">Hoy</option>
                            <option value="semana">Esta semana</option>
                            <option value="mes">Este mes</option>
                        </select>
                    </div>

                    <button id="aplicarFiltros" class="btn-filtro">
                        <i class="fas fa-filter"></i> Filtrar
                    </button>
                </div>
            </div>

            <!-- TABLA DE HISTORIAL -->
            <div class="table-container">
                <div class="table-header">
                    <h2>Historial de Consultas</h2>
                </div>

                <div class="table-responsive">
                    <table class="historial-table">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Animal</th>
                                <th>Diagnóstico</th>
                                <th>Tratamiento</th>
                                <th>Veterinario</th>
                                <th>Próxima Cita</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="listaHistorial">
                            <tr>
                                <td colspan="8" class="text-center">
                                    <div class="loading-state">
                                        <i class="fas fa-spinner fa-spin"></i>
                                        <p>Cargando historial médico...</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- MODAL NUEVA CONSULTA -->
    <div id="modalNuevaConsulta" class="modal-overlay hidden">
        <div class="modal-content modal-consulta">
            <div class="modal-header">
                <div style="flex: 1;">
                    <h3 id="modalTitulo">Nueva Consulta Médica</h3>
                    <p>Registra los detalles de la consulta veterinaria</p>
                </div>
                <button onclick="cerrarModalNuevaConsulta()" class="modal-close" aria-label="Cerrar modal">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="modal-body">
                <form id="formNuevaConsulta">
                    <input type="hidden" name="id_consulta" id="formIdConsulta" value="">
                    
                    <div class="form-grid-columns">
                        <!-- Columna Izquierda -->
                        <div>
                            <div class="form-group-enhanced">
                                <label class="form-label-enhanced">
                                    <i class="fas fa-paw"></i> Seleccionar Animal *
                                </label>
                                <div class="select-wrapper">
                                    <select name="id_animal" required class="form-input-enhanced" id="selectAnimal">
                                        <option value="">Cargando animales...</option>
                                    </select>
                                    <div class="select-arrow">
                                        <i class="fas fa-chevron-down"></i>
                                    </div>
                                </div>
                                <div id="infoAnimal" class="animal-info hidden">
                                    <!-- Información dinámica del animal -->
                                </div>
                            </div>

                            <div class="form-group-enhanced">
                                <label class="form-label-enhanced">Fecha de Consulta *</label>
                                <input type="datetime-local" name="fecha_consulta" required class="form-input-enhanced" 
                                       value="<?php echo date('Y-m-d\TH:i'); ?>">
                            </div>

                            <div class="form-group-enhanced">
                                <label class="form-label-enhanced">Veterinario Responsable *</label>
                                <input type="text" name="veterinario" required class="form-input-enhanced" 
                                       placeholder="Nombre del veterinario">
                            </div>

                            <div class="form-group-enhanced">
                                <label class="form-label-enhanced">Peso (kg)</label>
                                <div class="input-with-unit">
                                    <input type="number" name="peso" step="0.1" class="form-input-enhanced" placeholder="0.0">
                                    <span class="unit">kg</span>
                                </div>
                                <small id="pesoActual" style="color:#666; display:block; margin-top:6px;">Peso actual: -- kg</small>
                                <div id="pesoError" style="color:#e02424; display:none; margin-top:6px; font-size:0.95em;"></div>
                            </div>
                        </div>
                        
                        <!-- Columna Derecha -->
                        <div>
                            <div class="form-group-enhanced">
                                <label class="form-label-enhanced">Temperatura (°C)</label>
                                <div class="input-with-unit">
                                    <input type="number" name="temperatura" step="0.1" class="form-input-enhanced" placeholder="0.0">
                                    <span class="unit">°C</span>
                                </div>
                            </div>

                            <div class="form-group-enhanced">
                                <label class="form-label-enhanced">Estado de Salud *</label>
                                <select name="estado_salud" required class="form-input-enhanced">
                                    <option value="">Seleccionar estado</option>
                                    <option value="sano">Sano</option>
                                    <option value="en_tratamiento">En Tratamiento</option>
                                    <option value="grave">Grave</option>
                                    <option value="recuperacion">En Recuperación</option>
                                    <option value="observacion">En Observación</option>
                                </select>
                            </div>

                            <div class="form-group-enhanced">
                                <label class="form-label-enhanced">Próxima Cita</label>
                                <input type="datetime-local" name="proximo_control" class="form-input-enhanced">
                                <input type="hidden" name="proxima_cita" id="input_proxima_cita_hidden" value="">
                            </div>

                            <div class="form-group-enhanced">
                                <label class="form-label-enhanced">Costo de Consulta</label>
                                <div class="input-with-unit">
                                    <input type="number" name="costo" step="0.01" class="form-input-enhanced" placeholder="0.00">
                                    <span class="unit">$</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group full-width mt-4">
                        <label class="form-label-enhanced">Diagnóstico *</label>
                        <textarea name="diagnostico" rows="3" required class="form-input-enhanced"
                                  placeholder="Descripción del diagnóstico, síntomas observados..."></textarea>
                    </div>

                    <div class="medicamentos-area">
                        <label class="form-label-enhanced">
                            <i class="fas fa-pills"></i> Tratamiento Prescrito *
                        </label>
                        <textarea name="tratamiento" rows="3" required class="form-input-enhanced"
                                  placeholder="Medicamentos, dosis, frecuencia..."></textarea>
                        
                            <div class="mt-3">
                            <button type="button" onclick="abrirModalMedicamentos()" class="btn-medicamento btn-medicamento-outline">
                                <i class="fas fa-pills"></i> Agregar del Inventario
                            </button>
                            <button type="button" onclick="abrirModalNuevoItem()" class="btn-medicamento btn-medicamento-outline">
                                <i class="fas fa-plus-circle"></i> Nuevo Medicamento
                            </button>
                        </div>
                    </div>

                    <div class="form-group full-width mt-4">
                        <label class="form-label">Observaciones</label>
                        <textarea name="observaciones" rows="2" class="form-textarea"
                                  placeholder="Notas adicionales, recomendaciones..."></textarea>
                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <button type="button" onclick="cerrarModalNuevaConsulta()" class="btn btn-outline">
                    Cancelar
                </button>
                <button type="submit" form="formNuevaConsulta" class="btn btn-primary">
                    <i class="fas fa-save"></i> Guardar Consulta
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL MEDICAMENTOS DEL INVENTARIO -->
    <div id="modalMedicamentos" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header simple">
                <div style="flex: 1;">
                    <h3>Medicamentos Disponibles</h3>
                    <p>Selecciona medicamentos del inventario</p>
                </div>
                <button onclick="cerrarModalMedicamentos()" class="modal-close" aria-label="Cerrar modal">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="modal-body">
                <div class="search-box">
                    <input type="text" id="buscarMedicamento" placeholder="Buscar medicamento..." class="form-input">
                </div>
                
                <div class="medicamentos-list" id="listaMedicamentos">
                    <div class="loading-state">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p>Cargando medicamentos...</p>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" onclick="cerrarModalMedicamentos()" class="btn btn-outline">
                    Cancelar
                </button>
            </div>
        </div>
    </div>

    <!-- REUTILIZAR MODAL NUEVO ITEM (inventario) -->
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

    <!-- MODAL DETALLES CONSULTA -->
    <div id="modalDetallesConsulta" class="modal-overlay hidden">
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
    <script src="/proyecto-refugio/src/admin/modules/medico/js/historial_medico.js"></script>
</body>
</html>