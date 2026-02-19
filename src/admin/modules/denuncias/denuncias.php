<?php
// src/admin/modules/denuncias/denuncias.php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['usuario_id']) || (($_SESSION['usuario_rol'] ?? $_SESSION['rol'] ?? '') !== 'admin')) {
    header('Location: /proyecto-refugio/src/admin/index.php');
    exit;
}

$root = dirname(__DIR__, 4);
require_once $root . '/config/conexion.php';

$denuncias = [];
try {
    $stmt = $pdo->query("SELECT d.*, u.nombre, u.apellido FROM denuncias d LEFT JOIN usuarios u ON d.id_reportante = u.id_usuario ORDER BY d.fecha_reporte DESC LIMIT 200");
    $denuncias = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = 'Error al cargar denuncias: ' . $e->getMessage();
}
?>

<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Denuncias - Admin</title>
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/sidebar.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/header.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/estilos.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/modules/denuncias/css/denuncias_admin.css">
     <!--   <style>.tabla{width:100%;border-collapse:collapse}.tabla th,.tabla td{border:1px solid #eee;padding:8px;text-align:left}.accion-btn{padding:6px 10px;border-radius:6px;border:none;cursor:pointer}</style>-->

    </head>
<body>
    <?php include dirname(__DIR__, 2) . '/includes/header.php'; ?>
    <?php include dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="main-content">
        <div style="max-width:1100px;margin:30px auto;padding:20px">
            <h1>Denuncias recibidas</h1>
            <?php if (!empty($error)): ?><div class="mensaje-error"><?php echo $error; ?></div><?php endif; ?>

            <table class="tabla">
                <thead>
                    <tr><th>ID</th><th>Código</th><th>Tipo</th><th>Reporte</th><th>Ubicación</th><th>Estado</th><th>Fecha</th><th>Acciones</th></tr>
                </thead>
                <tbody>
                    <?php foreach($denuncias as $d): ?>
                        <tr>
                            <td><?php echo $d['id_denuncia']; ?></td>
                            <td><?php echo htmlspecialchars($d['codigo_seguimiento']); ?></td>
                            <td><?php echo htmlspecialchars($d['id_tipo_denuncia']); ?></td>
                            <td><?php echo ($d['anonimo'] ? 'Anónimo' : htmlspecialchars(($d['nombre'] ?? '') . ' ' . ($d['apellido'] ?? ''))); ?></td>
                            <td><?php echo htmlspecialchars($d['ubicacion']); ?></td>
                            <td id="estado-<?php echo $d['id_denuncia']; ?>"><?php echo htmlspecialchars($d['estado']); ?></td>
                            <td><?php echo htmlspecialchars($d['fecha_reporte']); ?></td>
                            <td>
                                <a href="/proyecto-refugio/src/admin/modules/denuncias/ver_denuncia_admin.php?id=<?php echo $d['id_denuncia']; ?>" class="accion-btn">Ver</a>
                                <button class="accion-btn" data-id="<?php echo $d['id_denuncia']; ?>" data-accion="asignada">Asignar</button>
                                <button class="accion-btn" data-id="<?php echo $d['id_denuncia']; ?>" data-accion="en_camino">proceso</button>
                                <button class="accion-btn" data-id="<?php echo $d['id_denuncia']; ?>" data-accion="resuelta">Resuelta</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script>
    document.addEventListener('click', function(e){
        var btn = e.target.closest && e.target.closest('button[data-id]');
        if(!btn) return;
        var id = btn.getAttribute('data-id');
        var accion = btn.getAttribute('data-accion');
        if(!confirm('Confirmar acción: ' + accion + ' para denuncia #' + id + '?')) return;
        var form = new URLSearchParams(); form.append('id_denuncia', id); form.append('accion', accion);
        fetch('/proyecto-refugio/src/admin/api/handle_denuncia.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: form.toString()})
        .then(r=>r.json()).then(function(data){
            if(data && data.success){
                var st = document.getElementById('estado-' + id); if(st) st.textContent = accion;
                alert('Estado actualizado');
            } else { alert('Error: ' + (data.message || 'No se pudo actualizar')); }
        }).catch(function(err){ console.error(err); alert('Error en la petición'); });
    });
    </script>
</body>
</html>
