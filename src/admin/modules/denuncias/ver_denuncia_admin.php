<?php
// src/admin/modules/denuncias/ver_denuncia_admin.php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['usuario_id']) || (($_SESSION['usuario_rol'] ?? $_SESSION['rol'] ?? '') !== 'admin')) {
    header('Location: /proyecto-refugio/src/admin/index.php');
    exit;
}

$root = dirname(__DIR__, 4);
require_once $root . '/config/conexion.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    die('ID de denuncia inválido');
}

try {
    $stmt = $pdo->prepare("SELECT d.*, td.nombre as tipo_denuncia, u.nombre AS rep_nombre, u.apellido AS rep_apellido, u.email AS rep_email FROM denuncias d LEFT JOIN tipo_denuncia td ON d.id_tipo_denuncia = td.id_tipo LEFT JOIN usuarios u ON d.id_reportante = u.id_usuario WHERE d.id_denuncia = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $den = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$den) die('Denuncia no encontrada');

    $stmtf = $pdo->prepare("SELECT * FROM denuncia_fotos WHERE id_denuncia = :id");
    $stmtf->execute([':id' => $id]);
    $fotos = $stmtf->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die('Error al cargar denuncia: ' . $e->getMessage());
}
?>

<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Denuncia Admin - <?php echo htmlspecialchars($den['codigo_seguimiento']); ?></title>
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/sidebar.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/header.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/estilos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/modules/denuncias/css/ver_denuncia_admin.css">
</head>
<body>
    <?php include dirname(__DIR__, 2) . '/includes/header.php'; ?>
    <?php include dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="detalle-denuncia-container">
            <div class="detalle-header">
                <h1>
                    <i class="fas fa-file-shield"></i>
                    Denuncia 
                    <span class="codigo-seguimiento">
                        <i class="fas fa-hashtag"></i>
                        <?php echo htmlspecialchars($den['codigo_seguimiento']); ?>
                    </span>
                </h1>
            </div>

            <div class="detalle-content">
                <div class="info-grid">
                    <!-- COLUMNA IZQUIERDA -->
                    <div class="info-column">
                        <!-- Información General -->
                        <div class="info-card">
                            <h3><i class="fas fa-info-circle"></i> Información General</h3>
                            <div class="info-item">
                                <strong>Tipo de Denuncia</strong>
                                <p><?php echo htmlspecialchars($den['tipo_denuncia']); ?></p>
                            </div>
                            <div class="info-item">
                                <strong>Estado Actual</strong>
                                <p>
                                    <span class="estado-badge <?php echo htmlspecialchars($den['estado']); ?>">
                                        <i class="fas fa-circle"></i>
                                        <?php echo htmlspecialchars($den['estado']); ?>
                                    </span>
                                </p>
                            </div>
                            <div class="info-item">
                                <strong>Fecha de Reporte</strong>
                                <p><?php echo date('d/m/Y H:i', strtotime($den['fecha_reporte'])); ?></p>
                            </div>
                        </div>

                        <!-- Ubicación -->
                        <div class="info-card">
                            <h3><i class="fas fa-map-marker-alt"></i> Ubicación</h3>
                            <div class="info-item">
                                <strong>Zona</strong>
                                <p><?php echo htmlspecialchars($den['ubicacion']); ?></p>
                            </div>
                            <div class="info-item">
                                <strong>Dirección Detallada</strong>
                                <p><?php echo nl2br(htmlspecialchars($den['direccion'])); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- COLUMNA DERECHA -->
                    <div class="info-column">
                        <!-- Reportante -->
                        <div class="info-card">
                            <h3><i class="fas fa-user-circle"></i> Reportante</h3>
                            <div class="info-item">
                                <strong>Información</strong>
                                <?php if (!empty($den['anonimo'])): ?>
                                    <p><i class="fas fa-user-secret"></i> Reportado como <strong>Anónimo</strong></p>
                                <?php else: ?>
                                    <p>
                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($den['rep_nombre'] . ' ' . ($den['rep_apellido'] ?? '')); ?><br>
                                        <small><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($den['rep_email'] ?? ''); ?></small>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Descripción -->
                        <div class="info-card">
                            <h3><i class="fas fa-align-left"></i> Descripción</h3>
                            <div class="info-item">
                                <strong>Detalles del Reporte</strong>
                                <p><?php echo nl2br(htmlspecialchars($den['descripcion'])); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($fotos)): ?>
                    <div class="fotos-section">
                        <h3><i class="fas fa-camera"></i> Pruebas Adjuntas</h3>
                        <div class="fotos-grid">
                            <?php foreach($fotos as $f):
                                $full = '/proyecto-refugio/public/uploads/denuncias/' . $f['foto_url'];
                                $thumb = '/proyecto-refugio/public/uploads/denuncias/thumbs/' . $f['foto_url'];
                                $thumb_fs = $root . '/public/uploads/denuncias/thumbs/' . $f['foto_url'];
                            ?>
                                <div class="foto-item" data-full="<?php echo htmlspecialchars($full); ?>">
                                    <?php if (preg_match('/\.(jpg|jpeg|png|gif)$/i', $f['foto_url'])): ?>
                                        <?php if (file_exists($thumb_fs)): ?>
                                            <a href="<?php echo $full; ?>" target="_blank" title="Ver imagen completa">
                                                <img src="<?php echo $thumb; ?>" alt="Prueba denuncia <?php echo htmlspecialchars($den['codigo_seguimiento']); ?>">
                                            </a>
                                        <?php else: ?>
                                            <a href="<?php echo $full; ?>" target="_blank" title="Ver imagen completa">
                                                <img src="<?php echo $full; ?>" alt="Prueba denuncia <?php echo htmlspecialchars($den['codigo_seguimiento']); ?>">
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <a href="<?php echo $full; ?>" target="_blank" title="Ver archivo multimedia">
                                            <i class="fas fa-file-video"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="controls">
                    <label for="admin_obs">
                        <i class="fas fa-comment-medical"></i>
                        Observaciones para el usuario
                    </label>
                    <textarea id="admin_obs" placeholder="Escribe aquí las observaciones que se enviarán en la notificación al usuario..."></textarea>

                    <div class="acciones-grid">
                        <button class="accion-btn" data-accion="asignada" data-id="<?php echo $den['id_denuncia']; ?>">
                            <i class="fas fa-user-check"></i> Asignar
                        </button>
                        <button class="accion-btn" data-accion="en_camino" data-id="<?php echo $den['id_denuncia']; ?>">
                            <i class="fas fa-car"></i> En Camino
                        </button>
                        <button class="accion-btn" data-accion="resuelta" data-id="<?php echo $den['id_denuncia']; ?>">
                            <i class="fas fa-check-circle"></i> Resuelta
                        </button>
                        <button class="accion-btn" data-accion="rechazada" data-id="<?php echo $den['id_denuncia']; ?>">
                            <i class="fas fa-times-circle"></i> Rechazar
                        </button>
                    </div>
                </div>

                <div class="btn-volver-container">
                    <a href="denuncias.php" class="btn-volver">
                        <i class="fas fa-arrow-left"></i> Volver a Denuncias
                    </a>
                </div>
            </div>
        </div>
    </main>

    <script>
    document.addEventListener('click', function(e){
        var btn = e.target.closest && e.target.closest('button[data-accion]');
        if(!btn) return;
        var accion = btn.getAttribute('data-accion');
        var id = btn.getAttribute('data-id');
        var obs = document.getElementById('admin_obs').value || '';
        if(!confirm('Confirmar acción ' + accion + ' para denuncia #' + id + '?')) return;
        var body = new URLSearchParams();
        body.append('id_denuncia', id);
        body.append('accion', accion);
        body.append('observacion', obs);
        fetch('/proyecto-refugio/src/admin/api/handle_denuncia.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: body.toString()})
        .then(r=>r.json()).then(function(data){
            if(data && data.success){
                // Actualizar badge de estado
                var badge = document.querySelector('.estado-badge');
                if(badge) {
                    badge.className = 'estado-badge ' + accion;
                    badge.innerHTML = '<i class="fas fa-circle"></i> ' + accion;
                }
                
                alert('Estado actualizado y notificación enviada al usuario');
            } else {
                alert('Error: ' + (data.message || 'no se pudo actualizar'));
            }
        }).catch(function(err){ console.error(err); alert('Error en la petición'); });
    });
    </script>
    <script>
    // Hacer clic en la tarjeta de evidencia abra el archivo en nueva pestaña
    document.addEventListener('DOMContentLoaded', function(){
        document.querySelectorAll('.foto-item').forEach(function(item){
            var link = item.querySelector('a');
            var full = item.getAttribute('data-full');
            // Si hay un enlace dentro, permitir su comportamiento normal
            if (link) {
                // Evitar que eventos de click en el contenedor interfieran
                item.addEventListener('click', function(e){
                    // Si el click vino directamente sobre el enlace o su hijo, dejar que el <a> maneje
                    if (e.target.closest('a')) return;
                    // En otro caso, abrir la url en nueva pestaña
                    if (full) window.open(full, '_blank');
                });
            } else if (full) {
                item.style.cursor = 'pointer';
                item.addEventListener('click', function(){ window.open(full, '_blank'); });
            }
        });
    });
    </script>
</body>
</html>