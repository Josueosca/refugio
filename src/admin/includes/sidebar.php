 <!-- Incluye: sidebar.php -->
 <?php
 if (session_status() !== PHP_SESSION_ACTIVE) session_start();
 $root_path = dirname(__DIR__, 3); // C:\xampp\htdocs\proyecto-refugio
 $conexion_path = $root_path . '/config/logaut.php';

 ?>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <img src="/proyecto-refugio/public/images/logo.png" alt="Snow Soldier">
        <div class="logo-text">
            <h2>Snow Soldier</h2>
            <p>Sistema de Gestión</p>
        </div>
    </div>
    
    <nav class="sidebar-nav">
        <?php
        // Determinar página actual usando REQUEST_URI para mayor robustez
        $parsed_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '';
        $pagina_actual = basename($parsed_path ?: ($_SERVER['PHP_SELF'] ?? ''));
        if (isset($pagina_actual_override) && is_string($pagina_actual_override) && $pagina_actual_override !== '') {
            $pagina_actual = $pagina_actual_override;
        }
        ?>
        
        <a href="/proyecto-refugio/src/admin/index.php" class="nav-item <?php echo ($pagina_actual == 'index.php') ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i>
            <span class="nav-text">panel administrativo</span>
        </a>
        
        <a href="/proyecto-refugio/src/admin/modules/animales/animales.php" class="nav-item <?php echo ($pagina_actual == 'animales.php') ? 'active' : ''; ?>">
            <i class="fas fa-dog"></i>
            <span class="nav-text">Animales</span>
            <!-- <span class="badge"></span>-->
        </a>
        
        <a href="/proyecto-refugio/src/admin/modules/adopciones/adopciones.php" class="nav-item <?php echo ($pagina_actual == 'adopciones.php') ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            <span class="nav-text">Adopciones</span>
           
            
        </a>
        
     
        
        <a href="/proyecto-refugio/src/admin/modules/medico/historial_medico.php" class="nav-item <?php echo ($pagina_actual == 'historial_medico.php') ? 'active' : ''; ?>">
            <i class="fas fa-heartbeat"></i>
            <span class="nav-text">Médico</span>
        </a>
        
     
        
        <a href="/proyecto-refugio/src/admin/modules/jornadas/jornadas.php" class="nav-item <?php echo ($pagina_actual == 'jornadas.php') ? 'active' : ''; ?>">
            <i class="fas fa-calendar-alt"></i>
            <span class="nav-text">Jornadas</span>
             <!-- <span class="badge"></span>-->
        </a>

        <a href="/proyecto-refugio/src/admin/modules/perfil/perfil.php" class="nav-item <?php echo ($pagina_actual == 'perfil.php') ? 'active' : ''; ?>">
            <i class="fas fa-user-shield"></i>
            <span class="nav-text">Mi Perfil</span>
        </a>
        <a href="/proyecto-refugio/src/admin/modules/inventario/inventario.php" class="nav-item <?php echo ($pagina_actual == 'inventario.php') ? 'active' : ''; ?>">
            <i class="fas fa-boxes"></i>
            <span class="nav-text">Inventario</span>
        </a>
        <a href="/proyecto-refugio/src/admin/modules/denuncias/denuncias.php" class="nav-item <?php echo ($pagina_actual == 'denuncias.php') ? 'active' : ''; ?>">
            <i class="fas fa-exclamation-triangle"></i>
            <span class="nav-text">Denuncias</span>
              <!-- <span class="badge"></span>-->
        </a>
        
    
    
        
     <div style="margin-top: 30px; padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.1);">
    <form action="/proyecto-refugio/config/logout.php" method="POST" class="nav-item logout-form" style="background: none; border: none; padding: 0;">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
        <button type="submit" class="nav-item" style="background: none; border: none; color: inherit; text-align: left; width: 100%; cursor: pointer; padding: 10px 15px; display: flex; align-items: center;">
            <i class="fas fa-sign-out-alt"></i>
            <span class="nav-text">Cerrar Sesión</span>
        </button>
    </form>
</div>
    </nav>
</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<script>
// Script SIMPLE para menú móvil
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const overlay = document.getElementById('sidebarOverlay');
    
    if (mobileMenuBtn && sidebar && overlay) {
        // Abrir menú
        mobileMenuBtn.addEventListener('click', function() {
            sidebar.classList.add('active');
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
        
        // Cerrar menú
        function closeMenu() {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }
        
        // Cerrar al hacer clic en overlay
        overlay.addEventListener('click', closeMenu);
        
        // Cerrar al hacer clic en enlace
        const navLinks = document.querySelectorAll('.nav-item');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    closeMenu();
                }
            });
        });
        
        // Cerrar al redimensionar a desktop
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                closeMenu();
            }
        });
    }
});
</script>