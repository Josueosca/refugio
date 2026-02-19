<?php
// src/user/modules/denuncias/mis_denuncias.php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /proyecto-refugio/src/user/index.php');
    exit;
}

$root = dirname(__DIR__, 4);
require_once $root . '/config/conexion.php';

$denuncias = [];
try {
    $userId = $_SESSION['usuario_id'];
    $sql = "SELECT d.*, td.nombre as tipo_denuncia,
                   (SELECT COUNT(*) FROM denuncia_fotos df WHERE df.id_denuncia = d.id_denuncia) as total_fotos
            FROM denuncias d
            LEFT JOIN tipo_denuncia td ON d.id_tipo_denuncia = td.id_tipo
            WHERE d.id_reportante = :uid
            ORDER BY d.fecha_reporte DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':uid' => $userId]);
    $denuncias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Actualizar contador en sesión para mostrar en el sidebar
    $_SESSION['mis_denuncias'] = count($denuncias);
} catch (Exception $e) {
    $error = 'Error al cargar denuncias: ' . $e->getMessage();
}

// Mostrar mensaje de creación si existe
$mensaje_exito = '';
if (isset($_SESSION['mensaje_denuncia'])) {
    $mensaje_exito = $_SESSION['mensaje_denuncia'];
    unset($_SESSION['mensaje_denuncia']);
}
?>

<!doctype html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Mis Denuncias - Usuario</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/estilos.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/sidebar.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/header.css">
     <link rel="stylesheet" href="/proyecto-refugio/src/user/modules/denuncias/css/mis_denuncias.css">
</head>
<body class="h-full">
    <?php $sidebarPath = __DIR__ . '/../../includes/sidebar_user.php'; if (file_exists($sidebarPath)) include $sidebarPath; ?>
    <?php $headerPath = __DIR__ . '/../../includes/header_user.php'; if (file_exists($headerPath)) include $headerPath; ?>

    <main class="main-content">
        <div class="mis-denuncias-container">
            <div class="page-header">
                <h1>Mis Denuncias</h1>
                <a href="denuncias.php" class="btn-nueva"><i class="fas fa-plus"></i> Nueva Denuncia</a>
            </div>

            <div class="denuncias-list">
                <?php if (empty($denuncias)): ?>
                    <div class="sin-denuncias">
                        <i class="fas fa-exclamation-circle"></i>
                        <h3>No has realizado ninguna denuncia</h3>
                        <p>Si has sido testigo de maltrato animal, puedes reportarlo aquí.</p>
                        <a href="denuncias.php" class="btn-nueva" style="margin-top: 20px;"><i class="fas fa-exclamation-triangle"></i> Realizar mi primera denuncia</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($denuncias as $d): ?>
                        <div class="denuncia-card <?php echo htmlspecialchars($d['estado']); ?>">
                            <div class="denuncia-header">
                                <div class="denuncia-info">
                                    <h3><?php echo htmlspecialchars($d['tipo_denuncia']); ?></h3>
                                    <div class="denuncia-codigo"><i class="fas fa-qrcode"></i> <?php echo htmlspecialchars($d['codigo_seguimiento']); ?></div>
                                </div>
                                <div class="denuncia-estado"><?php echo htmlspecialchars(ucfirst($d['estado'])); ?></div>
                            </div>
                            <p><?php echo nl2br(htmlspecialchars(substr($d['descripcion'], 0, 200) . '...')); ?></p>
                            <div class="denuncia-details">
                                <div class="detail-item"><label>Ubicación</label><span><?php echo htmlspecialchars($d['ubicacion']); ?></span></div>
                                <div class="detail-item"><label>Fecha de reporte</label><span><?php echo date('d/m/Y', strtotime($d['fecha_reporte'])); ?></span></div>
                                <div class="detail-item"><label>Pruebas adjuntas</label><span><?php echo $d['total_fotos']; ?> archivos</span></div>
                            </div>
                            <div class="denuncia-acciones">
                                <button class="btn-accion" onclick="verDenuncia(<?php echo $d['id_denuncia']; ?>)"><i class="fas fa-eye"></i> Ver detalles</button>
                                <button class="btn-accion" onclick="verSeguimiento('<?php echo htmlspecialchars($d['codigo_seguimiento']); ?>')"><i class="fas fa-search"></i> Seguir estado</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        function verDenuncia(id) { window.location.href = 'ver_denuncia.php?id=' + id; }
        function verSeguimiento(codigo) { alert('Código: ' + codigo); }
    </script>
</body>
</html>
