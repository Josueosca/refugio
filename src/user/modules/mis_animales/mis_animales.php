<?php
// Iniciar sesión y opcionalmente incluir verificación si existe
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$verif = __DIR__ . '/../../config/includes/verificar_sesion.php';
if (file_exists($verif)) {
    include $verif;
}
?>

<!doctype html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Animales - Refugio Canino</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/estilos.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/footer.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/sidebar.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/header.css">
    <!-- NUEVO CSS PARA MIS ANIMALES -->
    <link rel="stylesheet" href="css/mis_animales.css">
</head>

<body class="h-full">
    <?php
    $sidebarPath = __DIR__ . '/../../includes/sidebar_user.php';
    if (file_exists($sidebarPath)) {
        include $sidebarPath;
    }
    ?>
    <?php
    $headerPath = __DIR__ . '/../../includes/header_user.php';
    if (file_exists($headerPath)) {
        include $headerPath;
    }
    ?>
    
    <!-- CONTENIDO PRINCIPAL -->
    <main class="main-content">
        <div class="mis-animales-container">
            <!-- ENCABEZADO -->
            <div class="page-header">
                <h1>Mis Animales Asignados</h1>
                <p>Aquí puedes ver los animales que tienes bajo tu cuidado</p>
            </div>
            
            <!-- ANIMALES ASIGNADOS AL USUARIO -->
            <div class="section">
                <div class="section-header">
                    <h2 class="section-title">Mis Animales en Cuidado</h2>
                </div>
                
                <div class="animales-grid grid-3" id="animalesAsignados">
                    <!-- Los animales asignados se cargarán aquí con JavaScript -->
                    <div class="loading-state">
                        <i class="fas fa-dog"></i>
                        <p>Cargando tus animales...</p>
                    </div>
                </div>
            </div>
            
            <!-- CATÁLOGO DE ANIMALES PARA ADOPTAR -->
            <div class="section">
                <div class="section-header">
                    <h2 class="section-title">Animales Disponibles para Adoptar</h2>
                    <div class="filters-container">
                        <!-- Botones de especie -->
                        <button class="filter-btn especie-btn active" data-especie="todos">Todos</button>
                        <button class="filter-btn especie-btn" data-especie="perros">Perros</button>
                        <button class="filter-btn especie-btn" data-especie="gatos">Gatos</button>
                        <button class="filter-btn especie-btn" data-especie="tortugas">Tortugas</button>
                        <button class="filter-btn especie-btn" data-especie="otros">Otros</button>
                    </div>
                </div>

                <div class="animales-grid grid-4" id="catalogoAnimales">
                    <!-- Los animales disponibles se cargarán aquí con JavaScript -->
                    <div class="loading-state">
                        <i class="fas fa-paw"></i>
                        <p>Cargando animales disponibles...</p>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- MODAL PARA ADOPTAR -->
    <div class="modal-overlay" id="modalAdoptar">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Solicitar Adopción</h3>
            </div>
            <div class="modal-body">
                <form id="formAdoptar">
                    <input type="hidden" id="animal_id_adoptar">
                    
                    <div class="form-group">
                        <label>Animal seleccionado:</label>
                        <div id="animalInfo" class="animal-info-box"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Observaciones (opcional):</label>
                        <textarea id="observaciones" class="form-control" rows="3" placeholder="Escribe aquí cualquier observación adicional..."></textarea>
                    </div>

                    <div class="form-group">
                        <label>
                            <input type="checkbox" id="marcar_tratamiento" value="1">
                            Marcar animal como <strong>en tratamiento</strong> (por enfermedad/lesión)
                        </label>
                    </div>
                    
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
                        <button type="submit" class="btn btn-adoptar">Solicitar Adopción</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- MODAL PARA DEVOLVER -->
    <div class="modal-overlay" id="modalDevolver">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Devolver Animal</h3>
            </div>
            <div class="modal-body">
                <form id="formDevolver">
                    <input type="hidden" id="animal_id_devolver">
                    
                    <div class="form-group">
                        <p>¿Estás seguro que quieres devolver este animal al refugio?</p>
                        <div id="animalInfoDevolver" class="animal-info-box my-4"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Razón de la devolución:</label>
                        <textarea id="razon_devolucion" class="form-control" rows="3" placeholder="Explica por qué quieres devolver al animal..." required></textarea>
                    </div>
                    
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="cerrarModalDevolver()">Cancelar</button>
                        <button type="submit" class="btn btn-devolver">Confirmar Devolución</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <?php
    $footerPath = __DIR__ . '/../../includes/footer_user.php';
    if (file_exists($footerPath)) {
        include $footerPath;
    }
    ?>
    
<script>
// Datos del usuario
const usuarioId = <?php echo isset($_SESSION['usuario_id']) ? json_encode($_SESSION['usuario_id']) : 'null'; ?>;
const usuarioNombre = <?php echo isset($_SESSION['usuario_nombre']) ? json_encode($_SESSION['usuario_nombre']) : 'null'; ?>;

// Rutas absolutas del módulo (asegura que fetch funcione desde cualquier página)
const MODULE_BASE = '/proyecto-refugio/src/user/modules/mis_animales/';
const API_ROOT = '/proyecto-refugio/api/';

let filtroEspecie = 'todos';

// Cargar animales asignados al usuario
function cargarAnimalesAsignados() {
    fetch(`${MODULE_BASE}animales_asignados.php?usuario_id=${usuarioId}`, { credentials: 'include' })
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('animalesAsignados');
            if (data.animales && data.animales.length > 0) {
                container.innerHTML = data.animales.map(animal => `
                    <div class="animal-card">
                        <div class="animal-image">
                            <img src="${animal.foto || '/proyecto-refugio/public/images/default-animal.jpg'}" 
                                 alt="${animal.nombre}">
                            <span class="animal-badge ${animal.estado === 'adoptado' ? 'badge-adoptado' : 'badge-cuidado'}">
                                ${animal.estado === 'adoptado' ? 'Adoptado' : 'En cuidado'}
                            </span>
                        </div>
                        <div class="animal-content">
                            <h3 class="animal-name">${animal.nombre}</h3>
                            <div class="animal-details">
                                <div class="detail-item">
                                    <i class="fas fa-paw"></i>
                                    <span>${animal.especie} • ${animal.raza || 'Mestizo'}</span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-calendar"></i>
                                    <span>${animal.edad_meses} meses</span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-weight"></i>
                                    <span>${animal.peso} kg</span>
                                </div>
                            </div>
                            <button class="btn btn-devolver" onclick="abrirModalDevolver(${animal.id_animal}, '${animal.nombre.replace(/'/g, "\\'")}')">
                                <i class="fas fa-undo"></i> Devolver
                            </button>
                        </div>
                    </div>
                `).join('');
            } else {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-dog"></i>
                        <h4>No tienes animales asignados</h4>
                        <p>Comienza adoptando un animal del catálogo disponible</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('animalesAsignados').innerHTML = `
                <div class="error-state">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h4>Error al cargar los animales</h4>
                    <p>Por favor, intenta nuevamente más tarde</p>
                </div>
            `;
        });
}

// Cargar catálogo de animales disponibles
function cargarCatalogoAnimales(especie = 'todos') {
    const estado = 'adoptable';
    fetch(`${API_ROOT}animales_disponibles.php?especie=${encodeURIComponent(especie)}&estado=${encodeURIComponent(estado)}`, { credentials: 'include' })
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('catalogoAnimales');
            if (data.animales && data.animales.length > 0) {
                container.innerHTML = data.animales.map(animal => `
                    <div class="animal-card">
                        <div class="animal-image">
                            <img src="${animal.foto || '/proyecto-refugio/public/images/default-animal.jpg'}" 
                                 alt="${animal.nombre}">
                            <span class="animal-badge badge-disponible">
                                Disponible
                            </span>
                        </div>
                        <div class="animal-content">
                            <h3 class="animal-name">${animal.nombre}</h3>
                            <div class="animal-details">
                                <div class="detail-item">
                                    <i class="fas fa-paw"></i>
                                    <span>${animal.especie} • ${animal.raza || 'Mestizo'}</span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-calendar"></i>
                                    <span>${animal.edad_meses} meses</span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-weight"></i>
                                    <span>${animal.peso} kg</span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-heart"></i>
                                    <span>${animal.estado_salud}</span>
                                </div>
                            </div>
                            <button class="btn btn-adoptar" onclick="abrirModalAdoptar(${animal.id_animal}, '${animal.nombre.replace(/'/g, "\\'")}', '${animal.especie.replace(/'/g, "\\'")}')">
                                <i class="fas fa-home"></i> Solicitar Adopción
                            </button>
                        </div>
                    </div>
                `).join('');
            } else {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-paw"></i>
                        <h4>No hay animales disponibles</h4>
                        <p>No hay animales disponibles en esta categoría</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            const container = document.getElementById('catalogoAnimales');
            container.innerHTML = `
                <div class="error-state">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h4>Error al cargar</h4>
                    <p>No se pudieron cargar los animales disponibles</p>
                </div>
            `;
        });
}

// Función auxiliar para mapear label -> comportamiento backend
function mapEspecieLabelToParam(label) {
    if (!label) return 'todos';
    label = label.toString().toLowerCase();
    if (label === 'perro' || label === 'perros') return 'perros';
    if (label === 'gato' || label === 'gatos') return 'gatos';
    if (label === 'tortuga' || label === 'tortugas') return 'tortugas';
    if (label === 'otros' || label === 'otro') return 'otros';
    return 'todos';
}

// Filtros por especie
document.querySelectorAll('.especie-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.especie-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        const label = this.dataset.especie;
        const param = mapEspecieLabelToParam(label);
        filtroEspecie = param;
        cargarCatalogoAnimales(param);
    });
});

// Modal para adoptar
function abrirModalAdoptar(id, nombre, especie) {
    document.getElementById('animal_id_adoptar').value = id;
    document.getElementById('animalInfo').innerHTML = `
        <strong>${nombre}</strong> - ${especie}<br>
        <small>ID: ${id}</small>
    `;
    document.getElementById('modalAdoptar').classList.add('active');
}

function cerrarModal() {
    document.getElementById('modalAdoptar').classList.remove('active');
}

// Modal para devolver
function abrirModalDevolver(id, nombre) {
    document.getElementById('animal_id_devolver').value = id;
    document.getElementById('animalInfoDevolver').innerHTML = `
        <strong>${nombre}</strong><br>
        <small>ID: ${id}</small>
    `;
    document.getElementById('modalDevolver').classList.add('active');
}

function cerrarModalDevolver() {
    document.getElementById('modalDevolver').classList.remove('active');
}

// Enviar solicitud de adopción
document.getElementById('formAdoptar').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData();
    formData.append('id_animal', document.getElementById('animal_id_adoptar').value);
    formData.append('observaciones', document.getElementById('observaciones').value);
    formData.append('marcar_tratamiento', document.getElementById('marcar_tratamiento').checked ? '1' : '0');
    
    fetch(MODULE_BASE + 'solicitar_adopcion.php', {
        method: 'POST',
        credentials: 'include',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('¡Solicitud de adopción enviada! Te contactaremos pronto.');
            cerrarModal();
            cargarCatalogoAnimales();
            cargarAnimalesAsignados();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al enviar la solicitud');
    });
});

// Enviar solicitud de devolución
document.getElementById('formDevolver').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData();
    formData.append('id_animal', document.getElementById('animal_id_devolver').value);
    formData.append('razon', document.getElementById('razon_devolucion').value);
    
    fetch(MODULE_BASE + 'devolver_animal.php', {
        method: 'POST',
        credentials: 'include',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Solicitud de devolución enviada. El animal volverá al refugio.');
            cerrarModalDevolver();
            cargarAnimalesAsignados();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al enviar la solicitud');
    });
});

// Cerrar modales al hacer clic fuera
document.querySelectorAll('.modal-overlay').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('active');
        }
    });
});

// Cerrar con tecla ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay').forEach(modal => {
            modal.classList.remove('active');
        });
    }
});

// Cargar datos al iniciar
document.addEventListener('DOMContentLoaded', function() {
    if (usuarioId === null) {
        document.getElementById('animalesAsignados').innerHTML = `
            <div class="error-state">
                <i class="fas fa-user-lock"></i>
                <h4>Inicia sesión primero</h4>
                <p>Por favor inicia sesión para ver tus animales asignados</p>
            </div>
        `;
    } else {
        cargarAnimalesAsignados();
    }
    cargarCatalogoAnimales(filtroEspecie);
    
    // Ajustar padding-top para header fijo en móvil
    function ajustarPaddingHeader() {
        var header = document.querySelector('.main-header');
        var main = document.querySelector('.main-content');
        if (!header || !main) return;
        if (window.innerWidth <= 1024) {
            main.style.paddingTop = (header.offsetHeight + 12) + 'px';
        } else {
            main.style.paddingTop = '';
        }
    }
    ajustarPaddingHeader();
    window.addEventListener('resize', ajustarPaddingHeader);
});
</script>
</body>
</html>