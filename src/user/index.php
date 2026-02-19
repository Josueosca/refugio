<?php
//require_once '/proyecto-refugio/config/verificar_sesion.php';
?>

<!doctype html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Usuario - Refugio Canino</title>
    <!-- Tailwind CDN removed to comply with CSP (use compiled/local CSS instead) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/estilos.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/footer.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/sidebar.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/header.css">
</head>

<body class="h-full">
    <?php include 'includes/sidebar_user.php'; ?>
    <?php include 'includes/header_user.php'; ?>
    
    <!-- CONTENIDO PRINCIPAL -->
    <main class="main-content">
        <div class="welcome-banner mb-8">
            <br><br><h1 class="text-2xl font-bold text-gray-800 ">Bienvenido, <?php echo $_SESSION['usuario_nombre'] ?? 'Usuario'; ?></h1></br>
            
        </div>
        
        <!-- ESTADÍSTICAS PERSONALES -->
        <div class="stats-grid">
            <div class="stat-card slide-in">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo $_SESSION['animales_asignados'] ?? '0'; ?></div>
                        <div class="stat-label">Animales Asignados</div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-dog"></i>
                    </div>
                </div>
                <div class="stat-trend">
                    <span>A tu cuidado</span>
                </div>
            </div>
            
            <div class="stat-card slide-in" style="animation-delay: 0.1s">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo $_SESSION['horas_voluntariado'] ?? '0'; ?></div>
                        <div class="stat-label">Horas Voluntariado</div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                <div class="stat-trend">
                    <span>Este mes</span>
                </div>
            </div>
            
            <div class="stat-card slide-in" style="animation-delay: 0.2s">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo $_SESSION['adopciones_apoyadas'] ?? '0'; ?></div>
                        <div class="stat-label">Adopciones Apoyadas</div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-home"></i>
                    </div>
                </div>
                <div class="stat-trend trend-up">
                    <i class="fas fa-arrow-up"></i>
                    <span>¡Buen trabajo!</span>
                </div>
            </div>
            
            
        </div>
        
        <!-- MÓDULOS PARA USUARIO -->
        <div class="mb-8">
            <h3 class="section-title">
                <i class="fas fa-th-large"></i>
                Tus Funciones
            </h3>
            
            <div class="modules-grid">
                <!-- Animales Asignados -->
                <div class="module-card">
                    <div class="module-header">
                        <div class="module-icon">
                            <i class="fas fa-dog"></i>
                        </div>
                       
                    </div>
                    <h4 class="module-title">Mis Animales</h4>
                    <p class="module-desc">Ver y gestionar los animales que tienes asignados para cuidado y seguimiento.</p>
                    <button class="module-btn">Ver Animales</button>
                </div>
                
                <!-- Tareas Pendientes -->
                <div class="module-card">
                    <div class="module-header">
                        <div class="module-icon">
                            <i class="fas fa-tasks"></i>
                        </div>
                        
                    </div>
                    <h4 class="module-title">Tareas Pendientes</h4>
                    <p class="module-desc">Revisa tus tareas asignadas: alimentación, limpieza, paseos, etc.</p>
                    <button class="module-btn">Ver Tareas</button>
                </div>
                
               
                
                <!-- Calendario -->
                <div class="module-card">
                    <div class="module-header">
                        <div class="module-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        
                    </div>
                    <h4 class="module-title">Mi Calendario</h4>
                    <p class="module-desc">Consulta tus turnos, jornadas y eventos programados.</p>
                    <button class="module-btn">Ver Calendario</button>
                </div>
                
                <!-- Perfil -->
                <div class="module-card">
                    <div class="module-header">
                        <div class="module-icon">
                            <i class="fas fa-user"></i>
                        </div>
                    </div>
                    <h4 class="module-title">Mi Perfil</h4>
                    <p class="module-desc">Actualiza tu información personal, horarios y preferencias.</p>
                    <button class="module-btn">Editar Perfil</button>
                </div>
            </div>
        </div>
        
        <!-- TAREAS PENDIENTES -->
        <div class="activity-card">
            <h3 class="section-title">
                <i class="fas fa-tasks"></i>
                Tareas Pendientes para Hoy
            </h3>
            
            <div class="activity-list">
                <div class="activity-item">
                    <div class="activity-icon adoption">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <div class="activity-details">
                        <h4>Alimentación de Max y Luna</h4>
                        <p>Horario: 8:00 AM - Comida especial para Max (dieta)</p>
                        <div class="activity-time">Pendiente</div>
                    </div>
                </div>
                
                <div class="activity-item">
                    <div class="activity-icon animal">
                        <i class="fas fa-walking"></i>
                    </div>
                    <div class="activity-details">
                        <h4>Paseo de los cachorros</h4>
                        <p>Zona de paseo 3 - Duración: 30 minutos cada uno</p>
                        <div class="activity-time">10:00 AM</div>
                    </div>
                </div>
                
                <div class="activity-item">
                    <div class="activity-icon medical">
                        <i class="fas fa-bath"></i>
                    </div>
                    <div class="activity-details">
                        <h4>Limpieza de área asignada</h4>
                        <p>Jaulas 5-8 - Desinfección completa</p>
                        <div class="activity-time">2:00 PM</div>
                    </div>
                </div>
                
                <div class="activity-item">
                    <div class="activity-icon adoption">
                        <i class="fas fa-file-medical-alt"></i>
                    </div>
                    <div class="activity-details">
                        <h4>Reporte de salud de Rocky</h4>
                        <p>Registrar temperatura y comportamiento después de medicación</p>
                        <div class="activity-time">5:00 PM</div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <?php include 'includes/footer_user.php'; ?>

    <!-- Cargar scripts específicos de usuario (no el script de admin) -->
    <script src="/proyecto-refugio/src/user/js/script.js"></script>
</body>
</html>