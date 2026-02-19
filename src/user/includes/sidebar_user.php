<!-- Incluye: sidebar_user.php -->
<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$root_path = dirname(__DIR__, 3); // C:\xampp\htdocs\proyecto-refugio
?>
<?php
// Determinar página actual de forma robusta (usa REQUEST_URI cuando el módulo se carga desde index.php)
$parsed_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '';
$pagina_actual = basename($parsed_path ?: ($_SERVER['PHP_SELF'] ?? ''));

// Permitir override si la página establece $pagina_actual_override
if (isset($pagina_actual_override) && is_string($pagina_actual_override) && $pagina_actual_override !== '') {
    $pagina_actual = $pagina_actual_override;
}
?>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <img src="/proyecto-refugio/public/images/logo.png" alt="Snow Soldier">
        <div class="logo-text">
            <h2>Snow Soldier</h2>
            <p>Panel de Usuario</p>
        </div>
    </div>
    
    <nav class="sidebar-nav">
        <a href="/proyecto-refugio/src/user/index.php" class="nav-item <?php echo ($pagina_actual == 'index.php') ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            <span class="nav-text">Gestion de usuario</span>
        </a>
        
        <a href="/proyecto-refugio/src/user/modules/mis_animales/mis_animales.php" class="nav-item">
            <i class="fas fa-dog"></i>
            <span class="nav-text">Mis Animales</span>
           
        </a>
        
        <!-- Chat: nuevo módulo
        <a href="/proyecto-refugio/src/user/modules/chat/chatbot.php" class="nav-item <?php echo ($pagina_actual == 'chatbot.php') ? 'active' : ''; ?>">
            <i class="fas fa-comments"></i>
            <span class="nav-text">Chat</span>
        </a>-->
      
         <!-- Chat: nuevo módulo 
        <a href="/proyecto-refugio/src/user/modules/seguimiento.php" class="nav-item">
            <i class="fas fa-chart-line"></i>
            <span class="nav-text">Seguimiento</span>
        </a>-->
       
        
        <a href="/proyecto-refugio/src/user/modules/calendario/calendario.php" class="nav-item <?php echo ($pagina_actual == 'calendario.php') ? 'active' : ''; ?>">
            <i class="fas fa-calendar-alt"></i>
            <span class="nav-text">Mi Calendario</span>
           
        </a>
        
        <a href="/proyecto-refugio/src/user/modules/denuncias/denuncias.php" class="nav-item <?php echo ($pagina_actual == 'denuncias.php') ? 'active' : ''; ?>">
            <i class="fas fa-exclamation-triangle"></i>
            <span class="nav-text">Reportar Denuncia</span>
        </a>

        <a href="/proyecto-refugio/src/user/modules/denuncias/mis_denuncias.php" class="nav-item <?php echo ($pagina_actual == 'mis_denuncias.php') ? 'active' : ''; ?>">
            <i class="fas fa-search"></i>
            <span class="nav-text">Mis Denuncias</span>
            
        </a>
        <a href="/proyecto-refugio/src/user/modules/perfil/perfil.php" class="nav-item <?php echo ($pagina_actual == 'perfil.php') ? 'active' : ''; ?>">
            <i class="fas fa-user"></i>
            <span class="nav-text">Mi Perfil</span>
        </a>
        
        <div style="margin-top: 30px; padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.1);">
            <form action="/proyecto-refugio/config/logout.php" method="POST" class="nav-item logout-form">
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