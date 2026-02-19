// Variables globales
let medicamentosDisponibles = [];
let animalSeleccionado = null;

// Configurar al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    cargarHistorial();
    cargarAnimales();
    actualizarEstadisticas();
    
    // Cargar medicamentos del inventario
    cargarMedicamentos();
    
    // Configurar cierre de modales con ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            cerrarTodosModales();
        }
    });
    
    // Configurar filtros
    document.getElementById('aplicarFiltros').addEventListener('click', aplicarFiltros);
    
    // Buscar al escribir
    document.getElementById('buscarAnimal').addEventListener('input', function(e) {
        if (e.target.value.length > 2 || e.target.value.length === 0) {
            aplicarFiltros();
        }
    });
    
    // Cambiar filtros
    document.getElementById('filtroEstado').addEventListener('change', aplicarFiltros);
    document.getElementById('filtroFecha').addEventListener('change', aplicarFiltros);
    
    // Configurar formularios
    configurarFormularios();
    
    // Forzar posición de modales
    setTimeout(forceModalPosition, 100);
});

// Función para cargar historial médico
function cargarHistorial(filtros = {}) {
    const tbody = document.getElementById('listaHistorial');
    tbody.innerHTML = `
        <tr>
            <td colspan="8" class="text-center">
                <div class="loading-state">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Cargando historial médico...</p>
                </div>
            </td>
        </tr>
    `;
    
    fetch('obtener_historial.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(filtros)
    })
    .then(response => response.json())
    .then(data => {
        tbody.innerHTML = '';
        
        if (data.error) {
            mostrarError('Error al cargar historial: ' + data.error);
            return;
        }
        
        if (!Array.isArray(data)) {
            mostrarError('Error en los datos recibidos');
            return;
        }
        
        if (data.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center">
                        <div class="empty-state">
                            <i class="fas fa-clipboard-list"></i>
                            <h4>No hay consultas registradas</h4>
                            <p>Comienza registrando tu primera consulta</p>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }
        
        data.forEach(consulta => {
            // Formatear fecha
            let fecha = new Date(consulta.fecha_consulta);
            let fechaFormateada = fecha.toLocaleDateString('es-ES', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            
            // Formatear próxima cita (preferir proximo_control)
            let proximaCita = '--';
            let fechaNext = consulta.proximo_control || consulta.proxima_cita || null;
            if (fechaNext) {
                let fechaProxima = new Date(fechaNext);
                proximaCita = fechaProxima.toLocaleDateString('es-ES');
            }
            
            // Badge de estado
            let estadoClase = '';
            let estadoTexto = '';
            switch(consulta.estado_salud) {
                case 'sano': 
                    estadoClase = 'badge-sano';
                    estadoTexto = 'Sano';
                    break;
                case 'en_tratamiento': 
                    estadoClase = 'badge-tratamiento';
                    estadoTexto = 'En Tratamiento';
                    break;
                case 'grave': 
                    estadoClase = 'badge-grave';
                    estadoTexto = 'Grave';
                    break;
                case 'recuperacion': 
                    estadoClase = 'badge-recuperacion';
                    estadoTexto = 'En Recuperación';
                    break;
                case 'observacion': 
                    estadoClase = 'badge-observacion';
                    estadoTexto = 'En Observación';
                    break;
            }
            
            // Truncar diagnóstico y tratamiento
            let diagnostico = consulta.diagnostico || '';
            let tratamiento = consulta.tratamiento || '';
            if (diagnostico.length > 50) diagnostico = diagnostico.substring(0, 50) + '...';
            if (tratamiento.length > 50) tratamiento = tratamiento.substring(0, 50) + '...';
            
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${fechaFormateada}</td>
                <td>
                    <div class="font-semibold">${consulta.nombre_animal || 'Animal no encontrado'}</div>
                    <small class="text-gray-500">${consulta.raza || ''}</small>
                </td>
                <td>${diagnostico}</td>
                <td>${tratamiento}</td>
                <td>${consulta.veterinario}</td>
                <td>${proximaCita}</td>
                <td><span class="badge-salud ${estadoClase}">${estadoTexto}</span></td>
                <td class="acciones-buttons">
                    <button class="btn-icon view" onclick="verDetallesConsulta(${consulta.id_consulta})">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn-icon edit" onclick="editarConsulta(${consulta.id_consulta})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-icon delete" onclick="eliminarConsulta(${consulta.id_consulta})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(row);
        });
    })
    .catch(error => {
        console.error('Error:', error);
        mostrarError('Error al cargar el historial');
    });
}

// Función para cargar animales
function cargarAnimales(onlyTratamiento = false) {
    const url = onlyTratamiento ? 'obtener_animales.php?estado=en_tratamiento' : 'obtener_animales.php';
    return fetch(url)
        .then(response => response.json())
        .then(data => {
            const select = document.getElementById('selectAnimal');
            select.innerHTML = '<option value="">Seleccionar animal</option>';

            if (data.error) {
                const msg = data.error || 'Error al cargar animales';
                select.innerHTML = `<option value="">${msg}</option>`;
                return data;
            }

            // Usar la lista que devuelve el servidor (ya aplica el filtro cuando onlyTratamiento=true)
            let lista = data;

            if (!Array.isArray(lista) || lista.length === 0) {
                if (onlyTratamiento) {
                    select.innerHTML = '<option value="">No hay animales en tratamiento</option>';
                } else {
                    select.innerHTML = '<option value="">No hay animales disponibles</option>';
                }
                return data;
            }

            lista.forEach(animal => {
                const option = document.createElement('option');
                option.value = animal.id_animal;
                const estadoMostrar = animal.estado_salud || animal.estado || 'Sin estado';
                option.textContent = `${animal.nombre} - ${animal.raza || 'Sin raza'} (${estadoMostrar})`;
                option.setAttribute('data-animal', JSON.stringify(animal));
                select.appendChild(option);
            });

            // Usar asignación a onChange para evitar listeners duplicados en recargas
            select.onchange = function() {
                const selectedOption = this.options[this.selectedIndex];
                if (selectedOption && selectedOption.value) {
                    const animal = JSON.parse(selectedOption.getAttribute('data-animal'));
                    mostrarInfoAnimal(animal);
                    animalSeleccionado = animal;
                } else {
                    ocultarInfoAnimal();
                    animalSeleccionado = null;
                }
            };

            return data;
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('selectAnimal').innerHTML = '<option value="">Error al cargar animales</option>';
            return [];
        });
}

// Función para mostrar información del animal
function mostrarInfoAnimal(animal) {
    const infoDiv = document.getElementById('infoAnimal');
    infoDiv.classList.remove('hidden');
    const estadoMostrar = animal.estado_salud || animal.estado || 'Sano';
    infoDiv.innerHTML = `
        <h4>${animal.nombre}</h4>
        <p><strong>Especie:</strong> ${animal.especie || 'No especificada'}</p>
        <p><strong>Raza:</strong> ${animal.raza || 'No especificada'}</p>
        <p><strong>Edad:</strong> ${animal.edad || 'Desconocida'}</p>
        <p><strong>Peso actual:</strong> ${animal.peso ? animal.peso + ' kg' : 'No registrado'}</p>
        <p><strong>Estado actual:</strong> <span class="badge-salud badge-${(animal.estado_salud || animal.estado || 'sano')}">${estadoMostrar}</span></p>
    `;

    // Colocar peso actual en el modal de nueva consulta si existe
    const pesoActualEl = document.getElementById('pesoActual');
    const pesoInput = document.querySelector('input[name="peso"]');
    const pesoErrorEl = document.getElementById('pesoError');
    if (pesoActualEl) {
        pesoActualEl.textContent = 'Peso actual: ' + (animal.peso ? animal.peso + ' kg' : 'No registrado');
    }
    if (pesoInput) {
        // Guardar peso previo para validaciones en tiempo real
        pesoInput.dataset.prevWeight = animal.peso ? String(animal.peso) : '';
        // Si no hay peso previo, limpiar mensajes
        if (!animal.peso) {
            pesoInput.style.borderColor = '';
            if (pesoErrorEl) { pesoErrorEl.style.display = 'none'; pesoErrorEl.textContent = ''; }
            window.pesoValido = true;
        }
    }
}

function ocultarInfoAnimal() {
    const infoDiv = document.getElementById('infoAnimal');
    infoDiv.classList.add('hidden');
    infoDiv.innerHTML = '';
}

// Función para cargar medicamentos
function cargarMedicamentos() {
    fetch('obtener_medicamentos.php')
        .then(response => response.json())
        .then(data => {
            medicamentosDisponibles = data;
            actualizarListaMedicamentos(data);
        })
        .catch(error => {
            console.error('Error:', error);
            medicamentosDisponibles = [];
        });
}

function actualizarListaMedicamentos(medicamentos) {
    const lista = document.getElementById('listaMedicamentos');
    if (!medicamentos || medicamentos.length === 0) {
        lista.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-pills"></i>
                <p>No hay medicamentos en el inventario</p>
            </div>
        `;
        return;
    }
    
    lista.innerHTML = '';
    medicamentos.forEach(med => {
        // Determinar estado de stock
        let stockClase = 'stock-disponible';
        let stockTexto = 'Disponible';
        
        if (med.cantidad_actual <= 0) {
            stockClase = 'stock-agotado';
            stockTexto = 'Agotado';
        } else if (med.cantidad_actual <= med.cantidad_minima) {
            stockClase = 'stock-bajo';
            stockTexto = 'Bajo Stock';
        }
        
        const item = document.createElement('div');
        item.className = 'medicamento-item';
        item.innerHTML = `
            <div class="medicamento-info">
                <h4>${med.nombre}</h4>
                <p>${med.descripcion || 'Sin descripción'}</p>
                <small><strong>Unidad:</strong> ${med.unidad}</small>
            </div>
            <div class="medicamento-stock">
                <span class="stock-badge ${stockClase}">${stockTexto}</span>
                <span class="text-sm">${med.cantidad_actual} ${med.unidad}</span>
                <button onclick="agregarMedicamentoATratamiento('${med.nombre}', '${med.dosis || ''}')" 
                        class="btn btn-primary btn-sm" ${med.cantidad_actual <= 0 ? 'disabled' : ''}>
                    <i class="fas fa-plus"></i> Agregar
                </button>
            </div>
        `;
        lista.appendChild(item);
    });
}

// Función para agregar medicamento al tratamiento
function agregarMedicamentoATratamiento(nombre, dosis) {
    const textarea = document.querySelector('textarea[name="tratamiento"]');
    let tratamientoActual = textarea.value;
    
    let nuevoMedicamento = `• ${nombre}`;
    if (dosis) {
        nuevoMedicamento += ` - ${dosis}`;
    }
    
    if (tratamientoActual.trim() === '') {
        tratamientoActual = nuevoMedicamento;
    } else {
        tratamientoActual += '\n' + nuevoMedicamento;
    }
    
    textarea.value = tratamientoActual;
    cerrarModalMedicamentos();
    
    Swal.fire({
        icon: 'success',
        title: 'Medicamento agregado',
        text: 'Se ha agregado al tratamiento prescrito',
        timer: 1500,
        showConfirmButton: false
    });
}

// Funciones para modales
function abrirModalNuevaConsulta() {
    document.getElementById('modalTitulo').textContent = 'Nueva Consulta Médica';
    // Cargar solo animales que están en tratamiento para seleccionar
    cargarAnimales(true).then(() => {
        document.getElementById('formNuevaConsulta').reset();
        document.getElementById('formIdConsulta').value = '';
        ocultarInfoAnimal();
        animalSeleccionado = null;
        openModal('modalNuevaConsulta');
    });
}

function cerrarModalNuevaConsulta() {
    closeModal('modalNuevaConsulta');
}

function abrirModalMedicamentos() {
    openModal('modalMedicamentos');
}

function cerrarModalMedicamentos() {
    closeModal('modalMedicamentos');
}

function abrirModalNuevoMedicamento() {
    document.getElementById('formNuevoMedicamento').reset();
    openModal('modalNuevoMedicamento');
}

function cerrarModalNuevoMedicamento() {
    closeModal('modalNuevoMedicamento');
}

// Reutilizar modal del inventario para crear un nuevo item (medicamento)
function abrirModalNuevoItem() {
    const form = document.getElementById('formNuevoItem');
    if (form) form.reset();
        // Asegurar que el select tipo actualice unidades
        const tipoSelect = document.querySelector('select[name="tipo"]');
        if (tipoSelect) {
            tipoSelect.addEventListener('change', function(e) {
                if (typeof updateFormForTipo === 'function') {
                    updateFormForTipo(e.target.value);
                }
                if (typeof updateModalTitle === 'function') {
                    updateModalTitle(e.target.value, true);
                }
            });
            // Inicializar según valor actual
            if (typeof updateFormForTipo === 'function') updateFormForTipo(tipoSelect.value || 'medicamento');
            if (typeof updateModalTitle === 'function') updateModalTitle(tipoSelect.value || 'medicamento', true);
        }
        openModal('modalNuevoItem');
}

function cerrarModalNuevoItem() {
    closeModal('modalNuevoItem');
}

// Actualizar estado calculado (misma lógica mínima que inventario)
function actualizarEstado() {
    const cantidad = parseInt((document.querySelector('input[name="cantidad_actual"]') || {}).value) || 0;
    const minimo = parseInt((document.querySelector('input[name="cantidad_minima"]') || {}).value) || 5;
    const fechaVenc = (document.querySelector('input[name="fecha_vencimiento"]') || {}).value;

    let estado = 'Disponible';
    let clase = 'badge-disponible';

    if (cantidad <= 0) {
        estado = 'Agotado';
        clase = 'badge-agotado';
    } else if (fechaVenc) {
        const hoy = new Date();
        const vencimiento = new Date(fechaVenc);

        if (!isNaN(vencimiento.getTime()) && vencimiento < hoy) {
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

    const cont = document.getElementById('estadoCalculado');
    if (cont) {
        cont.innerHTML = `\n            <span class="badge ${clase}">${estado}</span>\n            <small class="text-gray-500 ml-2">Basado en stock y fecha de vencimiento</small>\n        `;
    }
}

// Implementaciones defensivas para funciones usadas por el modal del inventario
if (typeof window.updateFormForTipo !== 'function') {
    window.updateFormForTipo = function(tipo) {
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
        const current = unidadSelect.value;
        unidadSelect.innerHTML = '';
        opts.forEach(opt => {
            const o = document.createElement('option');
            o.value = opt[0];
            o.textContent = opt[1];
            unidadSelect.appendChild(o);
        });

        if (current && Array.from(unidadSelect.options).some(o => o.value === current)) {
            unidadSelect.value = current;
        } else {
            unidadSelect.selectedIndex = 0;
        }

        if (typeof window.updateModalTitle === 'function') window.updateModalTitle(tipo);
    };
}

if (typeof window.updateModalTitle !== 'function') {
    window.updateModalTitle = function(tipo, isNew = false) {
        const titleEl = document.getElementById('modalTitulo');
        if (!titleEl) return;
        const capitalized = tipo ? tipo.charAt(0).toUpperCase() + tipo.slice(1) : 'Item';
        if (isNew) {
            titleEl.innerHTML = `<i class="fas fa-plus-circle"></i> Nuevo ${capitalized}`;
        } else {
            const isEdit = titleEl.textContent.toLowerCase().includes('editar');
            titleEl.innerHTML = `<i class="fas ${isEdit ? 'fa-edit' : 'fa-plus-circle'}"></i> ${isEdit ? 'Editar' : 'Nuevo'} ${capitalized}`;
        }
    };
}

// Función para ver detalles de consulta
function verDetallesConsulta(id) {
    fetch(`obtener_detalles.php?id=${id}`)
        .then(response => response.json())
        .then(consulta => {
            if (consulta.error) {
                Swal.fire('Error', consulta.error, 'error');
                return;
            }
            
            document.getElementById('detalleTitulo').textContent = `Consulta: ${consulta.nombre_animal}`;
            
            // Formatear fechas
            let fechaConsulta = new Date(consulta.fecha_consulta);
            let fechaConsultaFormateada = fechaConsulta.toLocaleDateString('es-ES', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            
            let proximaCita = 'No programada';
            let fechaNext = consulta.proximo_control || consulta.proxima_cita || null;
            if (fechaNext) {
                let fechaProxima = new Date(fechaNext);
                proximaCita = fechaProxima.toLocaleDateString('es-ES', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            }
            
            // Determinar estado
            let estadoClase = '';
            let estadoTexto = '';
            switch(consulta.estado_salud) {
                case 'sano': 
                    estadoClase = 'badge-sano';
                    estadoTexto = 'Sano';
                    break;
                case 'en_tratamiento': 
                    estadoClase = 'badge-tratamiento';
                    estadoTexto = 'En Tratamiento';
                    break;
                case 'grave': 
                    estadoClase = 'badge-grave';
                    estadoTexto = 'Grave';
                    break;
                case 'recuperacion': 
                    estadoClase = 'badge-recuperacion';
                    estadoTexto = 'En Recuperación';
                    break;
                case 'observacion': 
                    estadoClase = 'badge-observacion';
                    estadoTexto = 'En Observación';
                    break;
            }
            
            const contenido = document.getElementById('detallesContenido');
            contenido.innerHTML = `
                <div class="detalles-grid">
                    <div class="detalle-card">
                        <h4>Información del Animal</h4>
                        <p><strong>Nombre:</strong> ${consulta.nombre_animal}</p>
                        <p><strong>Especie:</strong> ${consulta.especie || 'No especificada'}</p>
                        <p><strong>Raza:</strong> ${consulta.raza || 'No especificada'}</p>
                        <p><strong>Estado:</strong> <span class="badge-salud ${estadoClase}">${estadoTexto}</span></p>
                    </div>
                    
                    <div class="detalle-card">
                        <h4>Información de la Consulta</h4>
                        <p><strong>Fecha:</strong> ${fechaConsultaFormateada}</p>
                        <p><strong>Veterinario:</strong> ${consulta.veterinario}</p>
                        <p><strong>Próxima cita:</strong> ${proximaCita}</p>
                        <p><strong>Costo:</strong> $${consulta.costo || '0.00'}</p>
                    </div>
                    
                    <div class="detalle-card full-width">
                        <h4>Signos Vitales</h4>
                        <div class="form-row">
                            <p><strong>Peso:</strong> ${consulta.peso || '--'} kg</p>
                            <p><strong>Temperatura:</strong> ${consulta.temperatura || '--'} °C</p>
                        </div>
                    </div>
                    
                    <div class="detalle-card full-width">
                        <h4>Diagnóstico</h4>
                        <p>${consulta.diagnostico || 'No especificado'}</p>
                    </div>
                    
                    <div class="detalle-card full-width">
                        <h4>Tratamiento Prescrito</h4>
                        <p style="white-space: pre-line;">${consulta.tratamiento || 'No se prescribió tratamiento'}</p>
                    </div>
                    
                    ${consulta.observaciones ? `
                    <div class="detalle-card full-width">
                        <h4>Observaciones</h4>
                        <p>${consulta.observaciones}</p>
                    </div>
                    ` : ''}
                    
                    <div class="detalle-card full-width">
                        <h4>Acciones</h4>
                        <div class="acciones-botones">
                            <button onclick="editarConsulta(${id})" class="btn btn-primary btn-block">
                                <i class="fas fa-edit"></i> Editar Consulta
                            </button>
                            <button onclick="eliminarConsulta(${id})" class="btn btn-delete btn-block">
                                <i class="fas fa-trash"></i> Eliminar Consulta
                            </button>
                            <button onclick="generarPDFConsulta(${id})" class="btn btn-secondary btn-block">
                                <i class="fas fa-file-pdf"></i> Generar PDF
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            openModal('modalDetallesConsulta');
        })
        .catch(err => {
            console.error('Error:', err);
            Swal.fire('Error', 'No se pudieron cargar los detalles', 'error');
        });
}

function cerrarModalDetalles() {
    closeModal('modalDetallesConsulta');
}

// Función para editar consulta
function editarConsulta(id) {
    fetch(`obtener_detalles.php?id=${id}`)
        .then(response => response.json())
        .then(consulta => {
            if (consulta.error) {
                Swal.fire('Error', consulta.error, 'error');
                return;
            }
            
            document.getElementById('modalTitulo').textContent = 'Editar Consulta';
            document.getElementById('formIdConsulta').value = consulta.id_consulta;
            
            // Cargar animales y seleccionar el correcto
            cargarAnimales().then(() => {
                const select = document.getElementById('selectAnimal');
                select.value = consulta.id_animal;
                
                // Disparar evento change para mostrar info
                const event = new Event('change');
                select.dispatchEvent(event);
            });
            
            // Formatear fechas para input datetime-local
            let fechaConsulta = new Date(consulta.fecha_consulta);
            let fechaConsultaFormateada = fechaConsulta.toISOString().slice(0, 16);
            
            let proximaCita = '';
            let fechaNext = consulta.proximo_control || consulta.proxima_cita || null;
            if (fechaNext) {
                let fechaProxima = new Date(fechaNext);
                proximaCita = fechaProxima.toISOString().slice(0, 16);
            }
            
            document.querySelector('input[name="fecha_consulta"]').value = fechaConsultaFormateada;
            document.querySelector('input[name="veterinario"]').value = consulta.veterinario || '';
            document.querySelector('input[name="peso"]').value = consulta.peso || '';
            document.querySelector('input[name="temperatura"]').value = consulta.temperatura || '';
            document.querySelector('select[name="estado_salud"]').value = consulta.estado_salud || '';
            // Rellenar ambos campos: preferido `proximo_control` y mantener `proxima_cita` por compatibilidad
            const inputProx = document.querySelector('input[name="proximo_control"]');
            const inputOld = document.querySelector('input[name="proxima_cita"]');
            if (inputProx) inputProx.value = proximaCita;
            if (inputOld) inputOld.value = proximaCita;
            document.querySelector('input[name="costo"]').value = consulta.costo || '';
            document.querySelector('textarea[name="diagnostico"]').value = consulta.diagnostico || '';
            document.querySelector('textarea[name="tratamiento"]').value = consulta.tratamiento || '';
            document.querySelector('textarea[name="observaciones"]').value = consulta.observaciones || '';
            
            openModal('modalNuevaConsulta');
        })
        .catch(err => {
            console.error('Error:', err);
            Swal.fire('Error', 'No se pudo cargar la consulta para editar', 'error');
        });
}

// Función para eliminar consulta
function eliminarConsulta(id) {
    Swal.fire({
        title: '¿Estás seguro?',
        text: "Esta acción eliminará la consulta permanentemente",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('eliminar_consulta.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id: id })
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    Swal.fire('Eliminado', 'La consulta ha sido eliminada', 'success');
                    cargarHistorial();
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

// Configurar formularios
function configurarFormularios() {
    // Formulario de nueva consulta
    document.getElementById('formNuevaConsulta').addEventListener('submit', function(e) {
        e.preventDefault();
        // Validación previa al envío: comprobar peso
        const pesoInputCheck = document.querySelector('input[name="peso"]');
        if (pesoInputCheck && window.pesoValido === false) {
            Swal.fire('Error', 'El peso ingresado no cumple las reglas de validación (disminución >10%).', 'error');
            pesoInputCheck.focus();
            return;
        }

        const form = this;
        const formData = new FormData(form);
        
        // Validaciones
        if (!formData.get('id_animal')) {
            Swal.fire('Error', 'Debe seleccionar un animal', 'error');
            return;
        }
        
        if (!formData.get('diagnostico') || !formData.get('tratamiento')) {
            Swal.fire('Error', 'Diagnóstico y tratamiento son obligatorios', 'error');
            return;
        }
        
        // Mostrar loader
        let submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
            submitBtn.disabled = true;
        }
        
        // Enviar datos
        fetch('guardar_consulta.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                Swal.fire('Éxito', result.message || 'Consulta guardada correctamente', 'success');
                cerrarModalNuevaConsulta();
                cargarHistorial();
                actualizarEstadisticas();
            } else {
                Swal.fire('Error', result.message || 'No se pudo guardar', 'error');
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
    
    // Formulario de nuevo medicamento (local) - solo si existe el formulario
    const formNuevoMedicamento = document.getElementById('formNuevoMedicamento');
    if (formNuevoMedicamento) {
        formNuevoMedicamento.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const form = this;
            const formData = new FormData(form);
            
            // Validaciones
            if (!formData.get('nombre')) {
                Swal.fire('Error', 'El nombre del medicamento es obligatorio', 'error');
                return;
            }
            
            // Mostrar loader
            let submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
                submitBtn.disabled = true;
            }
            
            // Enviar datos al inventario (usando la misma ruta que el módulo de inventario)
                fetch('/proyecto-refugio/src/admin/modules/inventario/guardar_item.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    Swal.fire('Éxito', 'Medicamento agregado al inventario', 'success');
                    cerrarModalNuevoMedicamento();
                    cargarMedicamentos();
                } else {
                    Swal.fire('Error', result.message || 'No se pudo guardar', 'error');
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
    }

    // Si existe el formulario del inventario en este módulo, usar la misma lógica de guardado
    const formNuevoItem = document.getElementById('formNuevoItem');
    if (formNuevoItem) {
        formNuevoItem.addEventListener('submit', function(e) {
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

            // Enviar datos al inventario
                fetch('/proyecto-refugio/src/admin/modules/inventario/guardar_item.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    Swal.fire({
                        title: '¡Éxito!',
                        text: result.message || 'Medicamento agregado al inventario',
                        icon: 'success',
                        showConfirmButton: false,
                        timer: 1500
                    });
                    cerrarModalNuevoItem();
                    cargarMedicamentos();
                    actualizarEstadisticas();
                } else {
                    Swal.fire('Error', result.message || 'No se pudo guardar', 'error');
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
    }
}

// Validación en tiempo real del peso de la consulta respecto al peso previo del animal
function validarPesoEnTiempoReal() {
    const pesoInput = document.querySelector('input[name="peso"]');
    const pesoErrorEl = document.getElementById('pesoError');
    if (!pesoInput) return;

    const raw = pesoInput.value === '' ? null : parseFloat(pesoInput.value);
    const prev = pesoInput.dataset.prevWeight ? parseFloat(pesoInput.dataset.prevWeight) : null;

    // Si no existe peso previo, no validar
    if (prev === null || isNaN(prev) || raw === null || isNaN(raw)) {
        pesoInput.style.borderColor = '';
        if (pesoErrorEl) { pesoErrorEl.style.display = 'none'; pesoErrorEl.textContent = ''; }
        window.pesoValido = true;
        return true;
    }

    const minAllowed = prev * 0.9; // no más del 10% de disminución
    if (raw < minAllowed) {
        // inválido
        pesoInput.style.borderColor = '#e02424';
        if (pesoErrorEl) {
            pesoErrorEl.textContent = `El peso ingresado (${raw.toFixed(2)} kg) disminuye más del 10% respecto al último registro (${prev.toFixed(2)} kg).`;
            pesoErrorEl.style.display = 'block';
        }
        window.pesoValido = false;
        return false;
    } else {
        pesoInput.style.borderColor = '';
        if (pesoErrorEl) { pesoErrorEl.style.display = 'none'; pesoErrorEl.textContent = ''; }
        window.pesoValido = true;
        return true;
    }
}

// Attach listeners to peso input to validate in real time
(function setupPesoValidation() {
    const pesoInput = document.querySelector('input[name="peso"]');
    if (!pesoInput) return;
    pesoInput.addEventListener('input', validarPesoEnTiempoReal);
    pesoInput.addEventListener('change', validarPesoEnTiempoReal);
    pesoInput.addEventListener('blur', validarPesoEnTiempoReal);
    // inicializar variable
    window.pesoValido = true;
})();

// Función para aplicar filtros
function aplicarFiltros() {
    const filtros = {
        buscar: document.getElementById('buscarAnimal').value,
        estado: document.getElementById('filtroEstado').value,
        fecha: document.getElementById('filtroFecha').value
    };
    
    // Convertir "todos" a vacío
    if (filtros.estado === 'todos') filtros.estado = '';
    if (filtros.fecha === 'todos') filtros.fecha = '';
    
    cargarHistorial(filtros);
}

// Función para actualizar estadísticas
function actualizarEstadisticas() {
    fetch('obtener_estadisticas.php')
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                console.error('Error estadísticas:', data.error);
                return;
            }
            
            document.getElementById('consultasHoy').textContent = data.consultas_hoy || 0;
            document.getElementById('tratamientosActivos').textContent = data.tratamientos_activos || 0;
            document.getElementById('vacunasPendientes').textContent = data.vacunas_pendientes || 0;
            document.getElementById('animalesSanos').textContent = data.animales_sanos || 0;
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Generar PDF del historial médico
function generarReportePDF() {
    Swal.fire({
        title: 'Generando PDF',
        text: 'Preparando reporte del historial médico...',
        icon: 'info',
        showConfirmButton: false,
        allowOutsideClick: false
    });
    
    fetch('generar_pdf_medico.php')
        .then(response => {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            
            const contentType = response.headers.get('Content-Type') || '';
            
            if (contentType.includes('application/pdf')) {
                return response.blob().then(blob => ({ type: 'pdf', data: blob }));
            }
            
            return response.text().then(text => ({ type: 'html', data: text }));
        })
        .then(result => {
            if (result.type === 'pdf') {
                const url = window.URL.createObjectURL(result.data);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'historial_medico_' + new Date().toISOString().split('T')[0] + '.pdf';
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(url);
                document.body.removeChild(a);
                
                Swal.close();
                Swal.fire('Éxito', 'PDF generado y descargado', 'success');
                return;
            }
            
            if (result.type === 'html') {
                const w = window.open('', '_blank');
                if (!w) throw new Error('No se pudo abrir nueva pestaña');
                w.document.write(result.data);
                w.document.close();
                Swal.close();
                Swal.fire('Aviso', 'Se abrió el reporte en una nueva pestaña', 'info');
                return;
            }
        })
        .catch(err => {
            console.error('Error:', err);
            Swal.close();
            Swal.fire('Error', 'No se pudo generar el PDF: ' + err.message, 'error');
        });
}

// Generar PDF de una consulta específica
function generarPDFConsulta(id) {
    window.open(`generar_pdf_medico.php?id_consulta=${id}`, '_blank');
}

// Funciones auxiliares
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    modal.classList.remove('hidden');
    modal.classList.add('active');
    document.body.classList.add('modal-open');
    
    setTimeout(forceModalPosition, 10);
    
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

function cerrarTodosModales() {
    const modales = document.querySelectorAll('.modal-overlay');
    modales.forEach(modal => {
        modal.classList.add('hidden');
        modal.classList.remove('active');
    });
    document.body.classList.remove('modal-open');
}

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

function mostrarError(mensaje) {
    const tbody = document.getElementById('listaHistorial');
    tbody.innerHTML = `
        <tr>
            <td colspan="8" class="text-center">
                <div class="error-state">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>${mensaje}</p>
                </div>
            </td>
        </tr>
    `;
}

// Ajuste dinámico del header
function updateAdminHeaderHeight() {
    const header = document.querySelector('.main-header');
    const root = document.documentElement;
    const h = header ? header.offsetHeight : 70;
    root.style.setProperty('--admin-header-height', h + 'px');
}

window.addEventListener('load', updateAdminHeaderHeight);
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