<?php
// src/user/includes/header.php (MODIFICADO)

// Verificar sesión (iniciar sólo si no hay sesión activa)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Datos del usuario desde sesión (para usuario público)
$nombre_completo = $_SESSION['usuario_nombre'] ?? 'Usuario';
$email = $_SESSION['usuario_email'] ?? 'usuario@refugiocanino.org';
$iniciales = !empty($nombre_completo) ? strtoupper(substr($nombre_completo, 0, 1)) : 'U';

// Obtener página actual: preferir REQUEST_URI (más robusto cuando se incluyen módulos desde index.php)
$parsed_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '';
$pagina_actual = basename($parsed_path ?: ($_SERVER['PHP_SELF'] ?? ''));

// Permitir a un módulo sobrescribir el título antes de incluir este header
if (isset($pagina_actual_override) && is_string($pagina_actual_override) && $pagina_actual_override !== '') {
    $pagina_actual = $pagina_actual_override;
}

// Definir títulos según la página (AJUSTADO PARA USUARIO)
$titulos = [
    'index.php' => ['Gestión de usuario', ''],
    'mis_animales.php' => ['Mis Animales', 'Animales bajo tu cuidado'],
    'tareas.php' => ['Mis Tareas', 'Tareas pendientes'],
    'seguimiento.php' => ['Seguimiento', 'Seguimiento de animales'],
    'reportes.php' => ['Reportes Diarios', 'Registro de actividades'],
    'calendario.php' => ['Mi Calendario', 'Eventos y citas'],
    'perfil.php' => ['Mi Perfil', 'Configuración de cuenta'],
    'denuncias.php' => ['Mis Denuncias', 'Denuncias registradas'],
    'mis_denuncias.php' => ['Mis Denuncias', ''],
    'ver_denuncia.php' => ['Denuncias', ''],
    



];

if (isset($titulos[$pagina_actual])) {
    $titulo_pagina = $titulos[$pagina_actual][0];
    $subtitulo_pagina = $titulos[$pagina_actual][1];
} else {
    $titulo_pagina = 'Dashboard';
    $subtitulo_pagina = 'Panel de Usuario';
}
// Consultar notificaciones del usuario
$user_notifs = [];
$user_notif_count = 0;
$rootPath = dirname(__DIR__, 3);
$conexionPath = $rootPath . '/config/conexion.php';
if (file_exists($conexionPath)) {
    require_once $conexionPath;
    if ($pdo && isset($_SESSION['usuario_id'])) {
        try {
            $s = $pdo->prepare("SELECT * FROM notificaciones WHERE destino_usuario = ? AND leido = 0 ORDER BY fecha DESC LIMIT 5");
            $s->execute([$_SESSION['usuario_id']]);
            $user_notifs = $s->fetchAll();
            $user_notif_count = count($user_notifs);
        } catch (Exception $e) {
            error_log('Error al obtener notificaciones usuario: ' . $e->getMessage());
        }
    }
}
?>

<header class="main-header">
    <div style="display: flex; align-items: center; gap: 15px;">
        <!-- BOTÓN HAMBURGUESA PARA MÓVIL -->
        <button type="button" class="mobile-menu-btn" id="mobileMenuBtn">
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
                <button id="userNotifBtn" style="position:relative;border:none;background:transparent;cursor:pointer;font-size:18px">
                    <i class="fas fa-bell"></i>
                    <?php if($user_notif_count > 0): ?>
                        <span id="userNotifCount" style="position:absolute;top:-6px;right:-6px;background:#ef4444;color:white;border-radius:50%;padding:2px 6px;font-size:12px;"><?php echo $user_notif_count; ?></span>
                    <?php endif; ?>
                </button>
                <div id="userNotifDropdown" style="display:none;position:absolute;right:10px;top:46px;background:white;border:1px solid #e5e7eb;box-shadow:0 6px 18px rgba(0,0,0,0.08);width:320px;border-radius:8px;z-index:999;padding:8px">
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:6px 8px;border-bottom:1px solid #f3f4f6;margin-bottom:8px">
                        <strong>Tus notificaciones</strong>
                        <button id="userMarkReadBtn" style="background:transparent;border:none;color:#3b82f6;cursor:pointer">Marcar leídas</button>
                    </div>
                    <div style="max-height:260px;overflow:auto">
                        <?php if($user_notif_count === 0): ?>
                            <div style="padding:12px;color:#6b7280;text-align:center">No hay notificaciones</div>
                        <?php else: ?>
                            <?php foreach($user_notifs as $n): ?>
                                <div style="padding:8px;border-radius:6px;border:1px solid #f3f4f6;margin-bottom:8px">
                                    <div style="font-size:14px;font-weight:600"><?php echo htmlspecialchars($n['tipo']); ?></div>
                                    <div style="font-size:13px;color:#6b7280;margin-top:6px"><?php echo nl2br(htmlspecialchars($n['mensaje'])); ?></div>
                                    <div style="font-size:12px;color:#9ca3af;margin-top:6px"><?php echo htmlspecialchars($n['fecha']); ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="user-profile">
                <!-- Avatar con inicial o foto -->
                    <div class="user-avatar">
                        <?php if (!empty($_SESSION['usuario_foto'])): ?>
                            <img src="/proyecto-refugio/public/uploads/usuarios/<?php echo htmlspecialchars($_SESSION['usuario_foto']); ?>" alt="<?php echo htmlspecialchars($nombre_completo); ?>" style="width:40px;height:40px;border-radius:50%;object-fit:cover;display:inline-block;" />
                        <?php else: ?>
                            <?php echo $iniciales; ?>
                        <?php endif; ?>
                    </div>
                
                <!-- Información del usuario -->
                <div class="user-info">
                    <h4><?php echo htmlspecialchars($nombre_completo); ?></h4>
                    <p><?php echo htmlspecialchars($email); ?></p>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
// Script para mostrar/ocultar botón según tamaño (sincroniza breakpoint con CSS)
window.addEventListener('DOMContentLoaded', function() {
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    // Mantener consistente con header.css (.mobile-menu-btn visible hasta 1024px)
    const MOBILE_BREAKPOINT = 1024;

    function closeSidebarMobile() {
        if (!sidebar) return;
        sidebar.classList.remove('active');
        sidebar.style.transform = 'translateX(-100%)';
        if (sidebarOverlay) {
            sidebarOverlay.classList.remove('active');
            sidebarOverlay.style.display = 'none';
        }
    }

    function openSidebarMobile() {
        if (!sidebar) return;
        sidebar.classList.add('active');
        sidebar.style.transform = 'translateX(0)';
        if (sidebarOverlay) {
            sidebarOverlay.classList.add('active');
            sidebarOverlay.style.display = 'block';
        }
    }

    function checkScreenSize() {
        if (window.innerWidth <= MOBILE_BREAKPOINT) {
            if (mobileMenuBtn) mobileMenuBtn.style.display = 'flex';
            // en móvil asegurar sidebar cerrado inicialmente
            closeSidebarMobile();
        } else {
            if (mobileMenuBtn) mobileMenuBtn.style.display = 'none';
            // en desktop quitar transform/estilos inline para que CSS maneje el layout
            if (sidebar) {
                sidebar.classList.remove('active');
                sidebar.style.transform = ''; // permitir que CSS posicione
            }
            if (sidebarOverlay) {
                sidebarOverlay.classList.remove('active');
                sidebarOverlay.style.display = 'none';
            }
        }
    }

    // Verificar al cargar y al cambiar tamaño
    checkScreenSize();
    window.addEventListener('resize', checkScreenSize);

    // Toggle sidebar en móvil (click y touch)
    if (mobileMenuBtn && sidebar) {
        const toggleHandler = function(e) {
            // evitar doble activación en algunos navegadores
            if (e) e.preventDefault();
            if (window.innerWidth <= MOBILE_BREAKPOINT) {
                if (sidebar.classList.contains('active')) {
                    closeSidebarMobile();
                } else {
                    openSidebarMobile();
                }
            }
        };
        mobileMenuBtn.addEventListener('click', toggleHandler);
        mobileMenuBtn.addEventListener('touchstart', toggleHandler);
    }

    // Cerrar sidebar al hacer clic en overlay
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function() {
            if (window.innerWidth <= MOBILE_BREAKPOINT) {
                closeSidebarMobile();
            }
        });
    }
});
// Notificaciones usuario: mostrar/ocultar y marcar leídas
document.addEventListener('DOMContentLoaded', function(){
    const btn = document.getElementById('userNotifBtn');
    const dropdown = document.getElementById('userNotifDropdown');
    const markBtn = document.getElementById('userMarkReadBtn');
    if (btn) btn.addEventListener('click', e=>{ e.stopPropagation(); dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none'; });
    document.addEventListener('click', ()=>{ if (dropdown) dropdown.style.display = 'none'; });
    if (markBtn) markBtn.addEventListener('click', ()=>{
        fetch('/proyecto-refugio/src/user/api/mark_notifications_read.php', { method: 'POST' })
            .then(r=>r.json()).then(j=>{ if (j.success) { const b = document.getElementById('userNotifCount'); if (b) b.remove(); dropdown.style.display='none'; } else alert('No se pudo marcar'); })
            .catch(e=>{ console.error(e); alert('Error al marcar'); });
    });
});
</script>