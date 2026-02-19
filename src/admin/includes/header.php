<?php
// src/admin/includes/header.php


// Datos del usuario desde sesión (soporta claves `usuario_*` o legacy `nombre`)
$nombre_completo = $_SESSION['usuario_nombre'] ?? $_SESSION['nombre'] ?? 'Administrador';
$email = $_SESSION['usuario_email'] ?? $_SESSION['email'] ?? 'admin@refugiocanino.org';
$iniciales = !empty($nombre_completo) ? strtoupper(substr($nombre_completo, 0, 1)) : 'A';

// Obtener página actual (más robusto cuando se usan includes desde index)
$parsed_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '';
$pagina_actual = basename($parsed_path ?: ($_SERVER['PHP_SELF'] ?? ''));

// Permitir override por la página si se define antes de incluir el header
if (isset($pagina_actual_override) && is_string($pagina_actual_override) && $pagina_actual_override !== '') {
    $pagina_actual = $pagina_actual_override;
}
$titulo_pagina = 'Dashboard';
$subtitulo_pagina = 'Sistema de Gestión';

// Definir títulos según la página
$titulos = [
    'index.php' => ['Sistema de Gestión', ''],
    'animales.php' => ['Animales', 'Gestión de animales'],
    'adopciones.php' => ['Adopciones', 'Gestión de adopciones'],
    'jornadas.php' => ['Jornadas', 'Gestión de jornadas'],
    'historial_medico.php' => ['Historial Médico', ''],
    'perfil.php' => ['Perfil', 'datos personales'],
    'inventario.php' => ['Inventario', 'Gestión de inventario'],
    'denuncias.php' => ['Denuncias', 'Gestión de denuncias'],
    'ver_denuncia_admin.php' => ['mi denuncias', ''],

];

if (isset($titulos[$pagina_actual])) {
    $titulo_pagina = $titulos[$pagina_actual][0];
    $subtitulo_pagina = $titulos[$pagina_actual][1];
}

// Conexión a la base de datos para notificaciones de devoluciones
$rootPath = dirname(__DIR__, 3); // llega al root del proyecto
$conexionPath = $rootPath . '/config/conexion.php';
$devoluciones = [];
$devoluciones_count = 0;
$notifs = [];
$notifs_count = 0;
if (file_exists($conexionPath)) {
    require_once $conexionPath;
    if ($pdo) {
        try {
                    // Intentar obtener notificaciones no leídas (si existe columna 'leido')
                    $s = $pdo->prepare("SELECT * FROM historial_devoluciones h LEFT JOIN usuarios u ON h.id_usuario = u.id_usuario WHERE h.leido = 0 ORDER BY h.fecha_devolucion DESC LIMIT 5");
                    $s->execute();
                    $devoluciones = $s->fetchAll();
                    $devoluciones_count = count($devoluciones);
        } catch (PDOException $e) {
            // Si falla (por ejemplo columna 'leido' no existe), mostrar las devoluciones recientes (7 días)
            try {
                $stmt = $pdo->prepare("SELECT h.*, u.nombre, u.apellido FROM historial_devoluciones h LEFT JOIN usuarios u ON h.id_usuario = u.id_usuario WHERE h.fecha_devolucion >= DATE_SUB(NOW(), INTERVAL 7 DAY) ORDER BY h.fecha_devolucion DESC LIMIT 5");
                $stmt->execute();
                $devoluciones = $stmt->fetchAll();
                $devoluciones_count = count($devoluciones);
            } catch (Exception $ex) {
                error_log('Error al obtener devoluciones: ' . $ex->getMessage());
            }
        }
        // Obtener notificaciones para admin (tabla notificaciones)
        try {
            // Obtener últimas notificaciones: destinadas a admin o globales (NULL/empty/todos/all)
            $s2 = $pdo->prepare("SELECT * FROM notificaciones WHERE (destino_usuario = 'admin' OR destino_usuario IS NULL OR destino_usuario = '' OR LOWER(destino_usuario) = 'todos' OR LOWER(destino_usuario) = 'all') ORDER BY fecha DESC LIMIT 8");
            $s2->execute();
            $notifs = $s2->fetchAll();
            // contar no leídas con la misma condición
            $c = $pdo->prepare("SELECT COUNT(*) AS c FROM notificaciones WHERE (destino_usuario = 'admin' OR destino_usuario IS NULL OR destino_usuario = '' OR LOWER(destino_usuario) = 'todos' OR LOWER(destino_usuario) = 'all') AND leido = 0");
            $c->execute(); $cc = $c->fetch(); $notifs_count = intval($cc['c'] ?? 0);
        } catch (Exception $ex) {
            // no hay tabla o error; ignorar y loguear para diagnóstico
            error_log('Error al obtener notificaciones admin: ' . $ex->getMessage());
        }

            // Fallback usando mysqli si PDO no devolvió resultados (evita que no se muestren notificaciones)
            if ((empty($notifs) || $notifs_count === 0) && isset($mysqli) && $mysqli) {
                try {
                    $notifs = [];
                    $res = $mysqli->query("SELECT * FROM notificaciones WHERE (destino_usuario = 'admin' OR destino_usuario IS NULL OR destino_usuario = '' OR LOWER(destino_usuario) = 'todos' OR LOWER(destino_usuario) = 'all') ORDER BY fecha DESC LIMIT 8");
                    if ($res) {
                        while ($row = $res->fetch_assoc()) { $notifs[] = $row; }
                    }
                    $r2 = $mysqli->query("SELECT COUNT(*) AS c FROM notificaciones WHERE (destino_usuario = 'admin' OR destino_usuario IS NULL OR destino_usuario = '' OR LOWER(destino_usuario) = 'todos' OR LOWER(destino_usuario) = 'all') AND leido = 0");
                    if ($r2) { $cc = $r2->fetch_assoc(); $notifs_count = intval($cc['c'] ?? 0); }
                } catch (Exception $e) {
                    error_log('Fallback mysqli notifs failed: '.$e->getMessage());
                }
            }
    }
}

$total_notif_count = $devoluciones_count + $notifs_count;
?>

<header class="main-header">
    <div style="display: flex; align-items: center; gap: 15px;">
        <!-- BOTÓN HAMBURGUESA PARA MÓVIL -->
        <button class="mobile-menu-btn" id="mobileMenuBtn" style="display: none;">
            <i class="fas fa-bars"></i>
        </button>
        
        <div class="page-title">
            <h1><?php echo $titulo_pagina; ?></h1>
            <p><?php echo $subtitulo_pagina; ?></p>
        </div>
    </div>

    
    <div class="user-menu">
        <div style="display:flex;align-items:center;gap:12px">
            <div class="notifications">
                <button id="notifBtn" style="position:relative;border:none;background:transparent;cursor:pointer;font-size:18px">
                    <i class="fas fa-bell"></i>
                    <?php if($total_notif_count > 0): ?>
                        <span id="notifCount" style="position:absolute;top:-6px;right:-6px;background:#ef4444;color:white;border-radius:50%;padding:2px 6px;font-size:12px;"><?php echo $total_notif_count; ?></span>
                    <?php endif; ?>
                </button>
                <div id="notifDropdown" style="display:none;position:absolute;right:10px;top:46px;background:white;border:1px solid #e5e7eb;box-shadow:0 6px 18px rgba(0,0,0,0.08);width:360px;border-radius:8px;z-index:999;padding:8px">
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:6px 8px;border-bottom:1px solid #f3f4f6;margin-bottom:8px">
                        <strong>Notificaciones</strong>
                        <div>
                            <button id="markReadBtn" style="background:transparent;border:none;color:#3b82f6;cursor:pointer;margin-right:8px">Marcar leídas</button>
                            <a href="/proyecto-refugio/src/admin/modules/adopciones/" style="font-size:12px;color:#6b7280">Ver todas</a>
                        </div>
                    </div>
                    <div style="max-height:260px;overflow:auto">
                        <?php if(empty($notifs) && $devoluciones_count === 0): ?>
                            <div style="padding:12px;color:#6b7280;text-align:center">No hay notificaciones</div>
                        <?php else: ?>
                                <?php foreach($notifs as $n): ?>
                                    <?php $isUnread = empty($n['leido']) ? true : false; 
                                        $tipo_lower = strtolower($n['tipo'] ?? '');
                                        $tipo_id = $n['tipo_id'] ?? '';
                                        // Si es notificación de adopción
                                        if (strpos($tipo_lower, 'adop') !== false) {
                                            $href = '/proyecto-refugio/src/admin/modules/adopciones/adopciones.php' . (!empty($tipo_id) ? '?id=' . urlencode($tipo_id) : '');
                                        // Si es directamente tipo 'denuncia' (nativo)
                                        } elseif (strpos($tipo_lower, 'denunc') !== false) {
                                            $href = '/proyecto-refugio/src/admin/modules/denuncias/denuncias.php' . (!empty($tipo_id) ? '?id=' . urlencode($tipo_id) : '');
                                        // Fallback: si se insertó como 'sistema' pero el mensaje contiene un indicador DENUNCIA_ID:123
                                        } elseif (strpos($tipo_lower, 'sistema') !== false) {
                                            $href = '#';
                                            $msg = $n['mensaje'] ?? '';
                                            if (preg_match('/DENUNCIA_ID\s*:\s*(\d+)/i', $msg, $m)) {
                                                $foundId = $m[1];
                                                $href = '/proyecto-refugio/src/admin/modules/denuncias/denuncias.php' . (!empty($foundId) ? '?id=' . urlencode($foundId) : '');
                                                $tipo_id = $foundId;
                                            }
                                        } else {
                                            $href = '#';
                                        }
                                    ?>
                                    <a href="<?php echo $href; ?>" class="notif-item" data-id="<?php echo intval($n['id_notificacion']); ?>" data-tipo="<?php echo htmlspecialchars($n['tipo']); ?>" data-tipo-id="<?php echo htmlspecialchars($n['tipo_id']); ?>" style="display:block;padding:8px;border-radius:6px;border:1px solid #f3f4f6;margin-bottom:8px;<?php echo $isUnread ? 'background:#f3f4f6;font-weight:600;' : ''; ?>color:inherit;text-decoration:none">
                                        <div style="font-size:14px;font-weight:600"><?php echo htmlspecialchars($n['tipo']); ?></div>
                                        <div style="font-size:13px;color:#6b7280;margin-top:6px"><?php echo nl2br(htmlspecialchars($n['mensaje'])); ?></div>
                                        <div style="font-size:12px;color:#9ca3af;margin-top:6px"><?php echo htmlspecialchars($n['fecha']); ?></div>
                                    </a>
                                <?php endforeach; ?>
                            <?php foreach($devoluciones as $d): ?>
                                <div style="padding:8px;border-radius:6px;border:1px solid #f3f4f6;margin-bottom:8px">
                                    <div style="font-size:14px;font-weight:600"><?php echo htmlspecialchars($d['nombre'] . ' ' . ($d['apellido'] ?? '')); ?> — Devolución</div>
                                    <div style="font-size:13px;color:#374151">Animal ID: <?php echo htmlspecialchars($d['id_animal']); ?></div>
                                    <div style="font-size:13px;color:#6b7280;margin-top:6px"><?php echo nl2br(htmlspecialchars($d['razon'])); ?></div>
                                    <div style="font-size:12px;color:#9ca3af;margin-top:6px"><?php echo htmlspecialchars($d['fecha_devolucion']); ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="user-profile">
                <div class="user-avatar">
                    <?php if (!empty($_SESSION['usuario_foto'])): ?>
                        <img src="/proyecto-refugio/public/uploads/usuarios/<?php echo htmlspecialchars($_SESSION['usuario_foto']); ?>" alt="<?php echo htmlspecialchars($nombre_completo); ?>" style="width:40px;height:40px;border-radius:50%;object-fit:cover;display:inline-block;" />
                    <?php else: ?>
                        <?php echo $iniciales; ?>
                    <?php endif; ?>
                </div>
                <div class="user-info">
                    <h4><?php echo htmlspecialchars($nombre_completo); ?></h4>
                    <p><?php echo htmlspecialchars($email); ?></p>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function(){
    // Manejo de visibilidad del botón hamburguesa en móvil
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    function checkScreenSize() {
        if (!mobileMenuBtn) return;
        if (window.innerWidth <= 768) mobileMenuBtn.style.display = 'flex';
        else mobileMenuBtn.style.display = 'none';
    }
    checkScreenSize();
    window.addEventListener('resize', checkScreenSize);

    // Dropdown de notificaciones
    const notifBtn = document.getElementById('notifBtn');
    const dropdown = document.getElementById('notifDropdown');
    const markReadBtn = document.getElementById('markReadBtn');

    if (notifBtn && dropdown) {
        notifBtn.addEventListener('click', function(e){
            e.stopPropagation();
            dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
        });
    }

    document.addEventListener('click', function(){ if (dropdown) dropdown.style.display = 'none'; });

    // Marcar todas como leídas
    if (markReadBtn) {
        markReadBtn.addEventListener('click', function(){
            fetch('/proyecto-refugio/src/admin/api/mark_devoluciones_leidas.php', { method: 'POST' })
            .then(res => res.json())
            .then(data => {
                if (data && data.success) {
                    const badge = document.getElementById('notifCount'); if (badge) badge.remove();
                    if (dropdown) dropdown.style.display = 'none';
                } else {
                    alert('No se pudo marcar como leídas');
                }
            }).catch(err => { console.error(err); alert('Error al marcar notificaciones'); });
        });
    }

    // Handler para cada notificación individual (marcar y redirigir)
    document.querySelectorAll('.notif-item').forEach(function(el){
        el.addEventListener('click', function(e){
            if (e && e.preventDefault) e.preventDefault();
            var id = el.getAttribute('data-id');
            if(!id) return;
            fetch('/proyecto-refugio/src/admin/api/mark_devoluciones_leidas.php', {
                method: 'POST',
                headers: {'Content-Type':'application/x-www-form-urlencoded'},
                body: 'id=' + encodeURIComponent(id)
            }).then(function(res){ return res.json(); }).then(function(data){
                var tipo = (el.getAttribute('data-tipo') || '').toLowerCase();
                var tipoId = el.getAttribute('data-tipo-id') || '';
                if(data && data.success){
                    if(data.redirect){ window.location = data.redirect; return; }
                    // fallback: si es notificación de adopción, llevar a la lista de adopciones
                    if(tipo.indexOf('adop') !== -1) {
                        var url = '/proyecto-refugio/src/admin/modules/adopciones/adopciones.php';
                        if(tipoId) url += '?id=' + encodeURIComponent(tipoId);
                        window.location = url; return;
                    }
                    // caso por defecto: recargar para actualizar estado
                    location.reload();
                } else {
                    console.error('No se pudo marcar la notificación');
                }
            }).catch(function(err){ console.error(err); });
        });
    });
});
</script>
<script>
// Event delegation para acciones de adopciones (evita usar onclick inline)
document.addEventListener('click', function(e){
    var btn = e.target.closest && e.target.closest('.btn-handle-adopcion');
    if (!btn) return;
    e.preventDefault();
    var id = btn.getAttribute('data-id');
    var accion = btn.getAttribute('data-accion');
    if (!id || !accion) return;
    if (!confirm('¿Confirmar ' + accion + ' adopción #' + id + '?')) return;
    var form = new URLSearchParams();
    form.append('id_adopcion', id);
    form.append('accion', accion);
    fetch('/proyecto-refugio/src/admin/api/handle_adopcion.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: form.toString()
    }).then(r=>r.json()).then(function(data){
        if (data && data.success) {
            // quitar fila o actualizar UI
            var row = btn.closest('tr'); if (row) row.remove();
            alert('Acción realizada correctamente');
        } else {
            alert('Error: ' + (data.message || 'no se pudo procesar'));
        }
    }).catch(function(err){ console.error(err); alert('Error en la petición'); });
});
</script>