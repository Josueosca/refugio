<?php
// Vista de calendario para usuarios
if (session_status() === PHP_SESSION_NONE) session_start();

// Verificar sesión de usuario
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /proyecto-refugio/src/user/index.php');
    exit;
}

$root = dirname(__DIR__, 4);
require_once $root . '/config/conexion.php';

$sidebarPath = $root . '/src/user/includes/sidebar_user.php';
$headerPath = $root . '/src/user/includes/header_user.php';
$footerPath = $root . '/src/user/includes/footer_user.php';
?>
<!doctype html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Calendario de Jornadas - Refugio Canino</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/estilos.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/footer.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/sidebar.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/header.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/modules/calendario/css/estilos.css">
    <style>
        :root {
            --primary: #3b82f6;
            --primary-dark: #2563eb;
            --primary-light: #dbeafe;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-800: #1f2937;
        }
    </style>
</head>
<body class="h-full bg-gray-50">

    <?php if (file_exists($sidebarPath)) include $sidebarPath; ?>
    <?php if (file_exists($headerPath)) include $headerPath; ?>

    <main class="main-content with-fixed-header">
        <!-- Encabezado del Calendario -->
        <div class="calendar-header">
            <div class="calendar-header-left">
                <h1><i class="fas fa-calendar-alt"></i> Calendario de Jornadas</h1>
            </div>
            <div class="calendar-header-right">
                <button id="printBtn" class="btn btn-outline">
                    <i class="fas fa-print"></i> Imprimir
                </button>
            </div>
        </div>

        <!-- Barra de Controles -->
        <div class="calendar-controls">
            <div class="controls-section">
                <div class="fondo-selector">
                    <label class="control-label"><i class="fas fa-image"></i> Fondo del Calendario:</label>
                    <select id="bgSelect" class="bg-select">
                        <option value="">Sin fondo</option>
                        <option value="gradient-blue">Gradiente Azul</option>
                        <option value="gradient-green">Gradiente Verde</option>
                        <option value="pattern">Patrón Suave</option>
                        <option value="custom">Subir imagen...</option>
                    </select>
                    <input type="file" id="bgUpload" accept="image/*" style="display: none;">
                </div>
                
                <div class="export-options">
                    <button id="exportBtn" class="btn btn-primary">
                        <i class="fas fa-download"></i> Exportar como PNG
                    </button>
                    <button id="exportPdfBtn" class="btn btn-outline">
                        <i class="fas fa-file-pdf"></i> PDF
                    </button>
                </div>
            </div>

            <div class="controls-section">
                <div class="navigation-controls">
                    <button id="prevBtn" class="btn-icon" title="Mes anterior">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button id="todayBtn" class="btn">
                        <i class="fas fa-calendar-day"></i> Hoy
                    </button>
                    <button id="nextBtn" class="btn-icon" title="Mes siguiente">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                    
                    <div class="date-picker-container">
                        <label class="control-label">Ir a:</label>
                        <div class="date-picker-group compact">
                            <select id="monthSelect" class="month-select">
                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                <option value="<?php echo $i; ?>"><?php echo date('F', mktime(0, 0, 0, $i, 1)); ?></option>
                                <?php endfor; ?>
                            </select>
                            <select id="yearSelect" class="year-select">
                                <?php for ($y = date('Y') - 2; $y <= date('Y') + 5; $y++): ?>
                                <option value="<?php echo $y; ?>" <?php echo $y == date('Y') ? 'selected' : ''; ?>>
                                    <?php echo $y; ?>
                                </option>
                                <?php endfor; ?>
                            </select>
                            <button id="goToDateBtn" class="btn btn-sm">Ir</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="controls-section">
                <div class="view-controls">
                    <button data-view="dayGridMonth" class="viewBtn btn active">
                        <i class="fas fa-calendar-alt"></i> Mes
                    </button>
                    <button data-view="timeGridWeek" class="viewBtn btn">
                        <i class="fas fa-calendar-week"></i> Semana
                    </button>
                    <button data-view="timeGridDay" class="viewBtn btn">
                        <i class="fas fa-calendar-day"></i> Día
                    </button>
                    <button data-view="listMonth" class="viewBtn btn">
                        <i class="fas fa-list"></i> Lista
                    </button>
                    <button data-view="yearView" class="viewBtn btn">
                        <i class="fas fa-calendar"></i> Año
                    </button>
                </div>
            </div>
        </div>

        <!-- (Estadísticas ocultas por solicitud) -->

        <!-- Contenedor del Calendario -->
        <div id="calendarContainer" class="calendar-container">
            <div id="calendar"></div>
        </div>

        <!-- Leyenda -->
        <div class="calendar-legend">
            <div class="legend-title">Leyenda:</div>
            <div class="legend-items">
                <div class="legend-item">
                    <span class="legend-color bg-blue-500"></span>
                    <span>Jornada Regular</span>
                </div>
                <div class="legend-item">
                    <span class="legend-color bg-green-500"></span>
                    <span>Jornada Especial</span>
                </div>
                <div class="legend-item">
                    <span class="legend-color bg-purple-500"></span>
                    <span>Voluntariado</span>
                </div>
                <div class="legend-item">
                    <span class="legend-color bg-yellow-500"></span>
                    <span>Adopciones</span>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal de detalle -->
    <div id="calModal" class="modal-overlay" style="display: none;">
        <div class="modal-container">
            <div class="modal-header">
                <h3 id="calModalTitle">Detalles de la Jornada</h3>
                <button id="calModalClose" class="modal-close">&times;</button>
            </div>
            <div class="modal-body" id="calModalBody">
                <div class="modal-loading">
                    <i class="fas fa-spinner fa-spin"></i> Cargando detalles...
                </div>
            </div>
            <div class="modal-footer">
                <button id="calModalDownload" class="btn btn-primary">
                    <i class="fas fa-download"></i> Descargar detalles
                </button>
                <button id="calModalClose2" class="btn btn-outline">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- Notificaciones -->
    <div id="notification" class="notification hidden">
        <span id="notificationText"></span>
        <button onclick="hideNotification()">&times;</button>
    </div>

    <?php if (file_exists($footerPath)) include $footerPath; ?>

    <!-- Librerías necesarias -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@fullcalendar/daygrid@6.1.8/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@fullcalendar/timegrid@6.1.8/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@fullcalendar/list@6.1.8/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="/proyecto-refugio/src/user/modules/calendario/js/script.js"></script>
</body>
</html>