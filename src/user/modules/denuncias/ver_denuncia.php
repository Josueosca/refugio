<?php
// src/user/modules/denuncias/ver_denuncia.php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /proyecto-refugio/src/user/index.php');
    exit;
}

$root = dirname(__DIR__, 4);
require_once $root . '/config/conexion.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    die('ID de denuncia inválido');
}

try {
    $stmt = $pdo->prepare("SELECT d.*, td.nombre as tipo_denuncia FROM denuncias d LEFT JOIN tipo_denuncia td ON d.id_tipo_denuncia = td.id_tipo WHERE d.id_denuncia = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $den = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$den) die('Denuncia no encontrada');
    if ($den['id_reportante'] != $_SESSION['usuario_id']) die('No tienes permiso para ver esta denuncia');

    $stmtf = $pdo->prepare("SELECT * FROM denuncia_fotos WHERE id_denuncia = :id");
    $stmtf->execute([':id' => $id]);
    $fotos = $stmtf->fetchAll(PDO::FETCH_ASSOC);
    
    // Iconos según urgencia
    $iconos_urgencia = [
        'baja' => ['icon' => 'fa-check-circle', 'color' => 'text-success'],
        'media' => ['icon' => 'fa-exclamation-circle', 'color' => 'text-warning'],
        'alta' => ['icon' => 'fa-exclamation-triangle', 'color' => 'text-danger'],
        'emergencia' => ['icon' => 'fa-skull-crossbones', 'color' => 'text-danger']
    ];
    
    $urgencia_data = $iconos_urgencia[$den['urgencia']] ?? ['icon' => 'fa-exclamation-circle', 'color' => 'text-warning'];
    
    // Iconos según estado
    $iconos_estado = [
        'pendiente' => 'fa-clock',
        'asignada' => 'fa-user-check',
        'en_camino' => 'fa-truck',
        'resuelta' => 'fa-check-circle',
        'rechazada' => 'fa-times-circle'
    ];
    
    $estado_icon = $iconos_estado[$den['estado']] ?? 'fa-question-circle';
    
} catch (Exception $e) {
    die('Error al cargar denuncia: ' . $e->getMessage());
}
?>

<!doctype html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Detalle de Denuncia - <?php echo htmlspecialchars($den['codigo_seguimiento']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/estilos.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/sidebar.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/header.css">
    <link rel="stylesheet" href="css/ver_denuncia.css">
</head>
<body class="h-full">
    <?php $sidebarPath = __DIR__ . '/../../includes/sidebar_user.php'; if (file_exists($sidebarPath)) include $sidebarPath; ?>
    <?php $headerPath = __DIR__ . '/../../includes/header_user.php'; if (file_exists($headerPath)) include $headerPath; ?>

    <main class="main-content">
        <div class="ver-denuncia-container">
            <!-- CABECERA PRINCIPAL -->
            <div class="denuncia-header-main">
                <h1 class="denuncia-title">
                    <i class="fas fa-exclamation-triangle"></i>
                    Detalle de Denuncia
                </h1>
                
                <div class="codigo-badge">
                    <i class="fas fa-qrcode"></i> <?php echo htmlspecialchars($den['codigo_seguimiento']); ?>
                </div>
                
                <!-- PANEL DE ESTADO RÁPIDO -->
                <div class="estado-panel">
                    <div class="estado-item">
                        <strong>Estado Actual</strong>
                        <div class="estado-valor">
                            <span class="status-badge <?php echo htmlspecialchars($den['estado']); ?>">
                                <i class="fas <?php echo $estado_icon; ?>"></i>
                                <?php echo htmlspecialchars(ucfirst($den['estado'])); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="estado-item">
                        <strong>Nivel de Urgencia</strong>
                        <div class="estado-valor <?php echo $urgencia_data['color']; ?>">
                            <i class="fas <?php echo $urgencia_data['icon']; ?>"></i>
                            <?php echo htmlspecialchars(ucfirst($den['urgencia'])); ?>
                        </div>
                    </div>
                    
                    <div class="estado-item">
                        <strong>Fecha de Reporte</strong>
                        <div class="estado-valor">
                            <i class="far fa-calendar-alt"></i>
                            <?php echo date('d/m/Y H:i', strtotime($den['fecha_reporte'])); ?>
                        </div>
                    </div>
                    
                    <div class="estado-item">
                        <strong>Tipo de Denuncia</strong>
                        <div class="estado-valor">
                            <i class="fas fa-tag"></i>
                            <?php echo htmlspecialchars($den['tipo_denuncia']); ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CONTENIDO PRINCIPAL -->
            <div class="denuncia-content">
                <div class="denuncia-grid">
                    <!-- SECCIÓN PRINCIPAL (IZQUIERDA) -->
                    <div class="seccion-principal">
                        <!-- DESCRIPCIÓN -->
                        <div class="info-card">
                            <div class="card-header">
                                <i class="fas fa-align-left"></i>
                                <h3>Descripción del Caso</h3>
                            </div>
                            <div class="descripcion-content">
                                <?php echo nl2br(htmlspecialchars($den['descripcion'])); ?>
                            </div>
                        </div>

                        <!-- UBICACIÓN -->
                        <div class="info-card">
                            <div class="card-header">
                                <i class="fas fa-map-marker-alt"></i>
                                <h3>Ubicación</h3>
                            </div>
                            <div class="info-list">
                                <div class="info-row">
                                    <strong><i class="fas fa-map-pin"></i> Zona/Barrio</strong>
                                    <div class="info-content"><?php echo htmlspecialchars($den['ubicacion']); ?></div>
                                </div>
                                <div class="info-row">
                                    <strong><i class="fas fa-road"></i> Dirección Exacta</strong>
                                    <div class="ubicacion-content"><?php echo nl2br(htmlspecialchars($den['direccion'])); ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- EVIDENCIAS -->
                        <?php if (!empty($fotos)): ?>
                        <div class="info-card evidencias-card">
                            <div class="card-header">
                                <i class="fas fa-camera"></i>
                                <h3>Evidencias Adjuntas</h3>
                            </div>
                            <div class="evidencias-grid">
                                <?php foreach ($fotos as $f): 
                                    $full = '/proyecto-refugio/public/uploads/denuncias/' . $f['foto_url'];
                                    $thumb = '/proyecto-refugio/public/uploads/denuncias/thumbs/' . $f['foto_url'];
                                    $full_fs = $root . '/public/uploads/denuncias/' . $f['foto_url'];
                                    $thumb_fs = $root . '/public/uploads/denuncias/thumbs/' . $f['foto_url'];
                                ?>
                                <div class="evidencia-item">
                                    <a href="<?php echo $full; ?>" target="_blank" title="Ver evidencia completa">
                                        <?php if (preg_match('/\.(jpg|jpeg|png|gif)$/i', $f['foto_url'])): ?>
                                            <?php if (file_exists($thumb_fs)): ?>
                                                <img src="<?php echo $thumb; ?>" alt="Evidencia <?php echo htmlspecialchars($den['codigo_seguimiento']); ?>">
                                            <?php else: ?>
                                                <img src="<?php echo $full; ?>" alt="Evidencia <?php echo htmlspecialchars($den['codigo_seguimiento']); ?>">
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <i class="fas fa-file-video video-icon"></i>
                                        <?php endif; ?>
                                    </a>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- SECCIÓN LATERAL (DERECHA) -->
                    <div class="seccion-lateral">
                        <!-- INFORMACIÓN DEL ANIMAL -->
                        <div class="info-card">
                            <div class="card-header">
                                <i class="fas fa-paw"></i>
                                <h3>Información del Animal</h3>
                            </div>
                            <div class="animal-info-grid">
                                <?php if (!empty($den['especie_animal'])): ?>
                                <div class="animal-item">
                                    <strong>Especie</strong>
                                    <span><?php echo htmlspecialchars($den['especie_animal']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($den['cantidad_animales'])): ?>
                                <div class="animal-item">
                                    <strong>Cantidad</strong>
                                    <span><?php echo htmlspecialchars($den['cantidad_animales']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($den['estado_animal'])): ?>
                                <div class="animal-item">
                                    <strong>Estado</strong>
                                    <span><?php echo htmlspecialchars($den['estado_animal']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- DETALLES ADICIONALES -->
                        <div class="info-card">
                            <div class="card-header">
                                <i class="fas fa-info-circle"></i>
                                <h3>Detalles Adicionales</h3>
                            </div>
                            <div class="info-list">
                                <div class="info-row">
                                    <strong><i class="fas fa-users"></i> Testigos</strong>
                                    <div class="info-content">
                                        <?php echo $den['testigos'] ? 'Sí' : 'No'; ?>
                                        <?php if (!empty($den['descripcion_testigos'])): ?>
                                        <div class="text-muted" style="margin-top: 8px; font-size: 0.9rem;">
                                            <?php echo nl2br(htmlspecialchars($den['descripcion_testigos'])); ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="info-row">
                                    <strong><i class="fas fa-user-secret"></i> Privacidad</strong>
                                    <div class="info-content">
                                        <?php echo $den['anonimo'] ? 'Reporte Anónimo' : 'Reporte Público'; ?>
                                    </div>
                                </div>
                                
                                <div class="info-row">
                                    <strong><i class="fas fa-calendar-alt"></i> Reportado el</strong>
                                    <div class="info-content">
                                        <?php echo date('d/m/Y', strtotime($den['fecha_reporte'])); ?> a las 
                                        <?php echo date('H:i', strtotime($den['fecha_reporte'])); ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ACCIONES RÁPIDAS -->
                        <div class="info-card">
                            <div class="card-header">
                                <i class="fas fa-bolt"></i>
                                <h3>Acciones Rápidas</h3>
                            </div>
                            <div class="info-list">
                                <div class="info-row">
                                    <strong><i class="fas fa-print"></i> Imprimir Reporte</strong>
                                    <div class="info-content">
                                        <button class="btn-imprimir" onclick="window.print()">
                                            <i class="fas fa-print"></i> Imprimir Detalles
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="info-row">
                                    <strong><i class="fas fa-share-alt"></i> Compartir</strong>
                                    <div class="info-content">
                                        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                                            <button class="btn-imprimir" onclick="compartirWhatsApp()">
                                                <i class="fab fa-whatsapp"></i> WhatsApp
                                            </button>
                                            <button class="btn-imprimir" onclick="compartirCorreo()">
                                                <i class="fas fa-envelope"></i> Email
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ACCIONES PRINCIPALES -->
                <div class="acciones-section">
                    <a href="mis_denuncias.php" class="btn-volver">
                        <i class="fas fa-arrow-left"></i> Volver a Mis Denuncias
                    </a>
                    
                    <button class="btn-imprimir" onclick="window.print()">
                        <i class="fas fa-print"></i> Imprimir Reporte
                    </button>
                </div>
            </div>
        </div>
    </main>

    <script>
        function compartirWhatsApp() {
            const codigo = "<?php echo htmlspecialchars($den['codigo_seguimiento']); ?>";
            const tipo = "<?php echo htmlspecialchars($den['tipo_denuncia']); ?>";
            const texto = `Denuncia ${codigo} - ${tipo}. Estado: <?php echo ucfirst($den['estado']); ?>. Para más detalles consulta en el sistema.`;
            const url = `https://wa.me/?text=${encodeURIComponent(texto)}`;
            window.open(url, '_blank');
        }
        
        function compartirCorreo() {
            const asunto = `Denuncia <?php echo htmlspecialchars($den['codigo_seguimiento']); ?>`;
            const cuerpo = `
Denuncia: <?php echo htmlspecialchars($den['codigo_seguimiento']); ?>
Tipo: <?php echo htmlspecialchars($den['tipo_denuncia']); ?>
Estado: <?php echo ucfirst($den['estado']); ?>
Fecha: <?php echo date('d/m/Y H:i', strtotime($den['fecha_reporte'])); ?>
Urgencia: <?php echo ucfirst($den['urgencia']); ?>

Descripción:
<?php echo htmlspecialchars($den['descripcion']); ?>
            `.trim();
            
            window.location.href = `mailto:?subject=${encodeURIComponent(asunto)}&body=${encodeURIComponent(cuerpo)}`;
        }
    </script>
</body>
</html>