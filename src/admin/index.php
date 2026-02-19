<?php
// Verificar sesión antes de enviar cualquier salida al navegador
require_once __DIR__ . '/includes/verificar_sesion.php';
?>

<!doctype html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión - Refugio Canino</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="stylesheet" href="css/footer.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/header.css">
    
    <!-- Chart.js para gráficas -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        /* Estilos profesionales para gráficas */
        .charts-section {
            margin-top: 30px;
            margin-bottom: 30px;
        }
        
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-top: 20px;
        }
        
        @media (max-width: 1400px) {
            .charts-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 25px;
            }
        }
        
        @media (max-width: 900px) {
            .charts-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
        }
        
        .chart-card {
            background: linear-gradient(145deg, #ffffff, #f8f9fa);
            border-radius: 16px;
            padding: 25px;
            box-shadow: 
                0 4px 20px rgba(0, 0, 0, 0.05),
                0 1px 3px rgba(0, 0, 0, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(243, 208, 197, 0.3);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }
        
        .chart-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #F3D0C5, #997D87);
            border-radius: 16px 16px 0 0;
        }
        
        .chart-card:hover {
            transform: translateY(-8px);
            box-shadow: 
                0 12px 40px rgba(153, 125, 135, 0.15),
                0 6px 20px rgba(0, 0, 0, 0.08),
                inset 0 1px 0 rgba(255, 255, 255, 0.8);
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(243, 208, 197, 0.3);
        }
        
        .chart-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #2d3748;
            display: flex;
            align-items: center;
            gap: 12px;
            letter-spacing: -0.3px;
        }
        
        .chart-title i {
            color: #997D87;
            font-size: 1.3rem;
            background: rgba(153, 125, 135, 0.1);
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .chart-container {
            position: relative;
            height: 250px;
            width: 100%;
            margin-bottom: 15px;
        }
        
        .chart-stat {
            background: linear-gradient(135deg, #F3D0C5, #997D87);
            color: white;
            padding: 8px 18px;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(153, 125, 135, 0.2);
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .chart-stat i {
            font-size: 0.9rem;
        }
        
        /* Leyenda profesional mejorada */
        .chart-legend {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 20px;
            padding: 15px;
            background: rgba(248, 249, 250, 0.7);
            border-radius: 12px;
            border: 1px solid rgba(226, 232, 240, 0.5);
        }
        
        .legend-title {
            font-size: 0.9rem;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .legend-title i {
            color: #997D87;
            font-size: 0.9rem;
        }
        
        .legend-items {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            background: white;
            border-radius: 8px;
            border: 1px solid rgba(226, 232, 240, 0.7);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
            transition: all 0.3s ease;
            flex: 1;
            min-width: 120px;
        }
        
        .legend-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            border-color: rgba(243, 208, 197, 0.5);
        }
        
        .legend-color {
            width: 20px;
            height: 20px;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            flex-shrink: 0;
        }
        
        .legend-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #4a5568;
            flex: 1;
        }
        
        .legend-value {
            font-size: 0.85rem;
            font-weight: 700;
            color: #2d3748;
            background: rgba(243, 208, 197, 0.2);
            padding: 3px 8px;
            border-radius: 6px;
            min-width: 40px;
            text-align: center;
        }
        
        /* Colores profesionales para las gráficas */
        .color-primary { background: linear-gradient(135deg, #F3D0C5, #e8c2b5); }
        .color-secondary { background: linear-gradient(135deg, #997D87, #8a6f79); }
        .color-success { background: linear-gradient(135deg, #48bb78, #38a169); }
        .color-info { background: linear-gradient(135deg, #4299e1, #3182ce); }
        .color-warning { background: linear-gradient(135deg, #ed8936, #dd6b20); }
        .color-danger { background: linear-gradient(135deg, #f56565, #e53e3e); }
        .color-purple { background: linear-gradient(135deg, #9f7aea, #805ad5); }
        .color-teal { background: linear-gradient(135deg, #38b2ac, #319795); }
        .color-indigo { background: linear-gradient(135deg, #667eea, #5a67d8); }
        .color-pink { background: linear-gradient(135deg, #ed64a6, #d53f8c); }
        .color-orange { background: linear-gradient(135deg, #ed8936, #dd6b20); }
        .color-cyan { background: linear-gradient(135deg, #0bc5ea, #00b5d8); }
        .color-lime { background: linear-gradient(135deg, #68d391, #48bb78); }
        
        /* Badge para datos vacíos */
        .no-data {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #a0aec0;
            text-align: center;
            padding: 40px 20px;
        }
        
        .no-data i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.4;
        }
        
        .no-data p {
            font-size: 0.95rem;
            max-width: 200px;
            line-height: 1.5;
        }
        
        /* Ajustes responsivos */
        @media (max-width: 768px) {
            .charts-grid {
                gap: 20px;
            }
            
            .chart-card {
                padding: 20px;
            }
            
            .chart-container {
                height: 220px;
            }
            
            .chart-title {
                font-size: 1.1rem;
            }
            
            .chart-title i {
                width: 35px;
                height: 35px;
                font-size: 1.1rem;
            }
            
            .legend-items {
                flex-direction: column;
                gap: 10px;
            }
            
            .legend-item {
                min-width: 100%;
            }
        }
        
        /* Animación sutil para las tarjetas */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .chart-card {
            animation: fadeInUp 0.6s ease-out;
        }
        
        .chart-card:nth-child(1) { animation-delay: 0.1s; }
        .chart-card:nth-child(2) { animation-delay: 0.2s; }
        .chart-card:nth-child(3) { animation-delay: 0.3s; }
    </style>
</head>

<body class="h-full">
    <?php
    // Cargar datos del dashboard desde la base de datos
    $root = dirname(__FILE__, 3);
    $conexion = $root . '/config/conexion.php';
    $totales = [
        'animales' => 0,
        'adopciones' => 0,
        'voluntarios' => 0,
       
        'jornadas' => 0
    ];
    
    // Datos para gráficas
    $chartData = [
        'adopciones_mensuales' => [],
        'especies_animales' => [],
        'estado_adopciones' => [],
        
    ];
    
    // Actividad reciente
    $activities = [];
    
    if (file_exists($conexion)) {
        require_once $conexion;
        try {
            if ($pdo) {
                // Datos básicos
                $r = $pdo->query("SELECT COUNT(*) AS c FROM animales"); 
                $totales['animales'] = (int) ($r->fetch()['c'] ?? 0);
                
                $r = $pdo->query("SELECT COUNT(*) AS c FROM adopciones"); 
                $totales['adopciones'] = (int) ($r->fetch()['c'] ?? 0);
                
                $r = $pdo->query("SELECT COUNT(*) AS c FROM voluntarios WHERE activo = 1"); 
                $totales['voluntarios'] = (int) ($r->fetch()['c'] ?? 0);
                
               
                
                $r = $pdo->query("SELECT COUNT(*) AS c FROM jornadas"); 
                $totales['jornadas'] = (int) ($r->fetch()['c'] ?? 0);
                
                // Datos para gráfica de adopciones por mes (últimos 6 meses)
                $query = "
                    SELECT 
                        DATE_FORMAT(fecha_solicitud, '%b') as mes,
                        COUNT(*) as cantidad
                    FROM adopciones 
                    WHERE fecha_solicitud >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                    GROUP BY DATE_FORMAT(fecha_solicitud, '%Y-%m'), DATE_FORMAT(fecha_solicitud, '%b')
                    ORDER BY DATE_FORMAT(fecha_solicitud, '%Y-%m')
                ";
                $result = $pdo->query($query);
                $chartData['adopciones_mensuales'] = $result->fetchAll();
                
                // Datos para gráfica de especies de animales
                $query = "
                    SELECT 
                        especie,
                        COUNT(*) as cantidad
                    FROM animales 
                    GROUP BY especie
                    ORDER BY COUNT(*) DESC
                    LIMIT 5
                ";
                $result = $pdo->query($query);
                $chartData['especies_animales'] = $result->fetchAll();
                
                // Datos para gráfica de estados de adopción
                $query = "
                    SELECT 
                        estado,
                        COUNT(*) as cantidad
                    FROM adopciones 
                    GROUP BY estado
                    ORDER BY COUNT(*) DESC
                ";
                $result = $pdo->query($query);
                $chartData['estado_adopciones'] = $result->fetchAll();
                
               
                
                // Actividad reciente: recopilar eventos de varias tablas
                try {
                    // Notificaciones
                    $q = $pdo->query("SELECT 'notificacion' AS tipo, mensaje AS detalle, fecha FROM notificaciones ORDER BY fecha DESC LIMIT 8");
                    foreach ($q->fetchAll() as $row) {
                        $activities[] = ['type'=>'notificacion','detail'=>$row['detalle'],'date'=>$row['fecha']];
                    }
                } catch (Exception $e) { /* tabla notificaciones puede no existir */ }

                try {
                    // Adopciones (últimas solicitudes/acciones)
                    $q = $pdo->query("SELECT 'adopcion' AS tipo, CONCAT('Solicitud ', COALESCE(id_adopcion,'-'), ' - Animal ID: ', COALESCE(id_animal,'-'), ' - Estado: ', COALESCE(estado,'')) AS detalle, fecha_solicitud AS fecha FROM adopciones ORDER BY fecha_solicitud DESC LIMIT 8");
                    foreach ($q->fetchAll() as $row) {
                        $activities[] = ['type'=>'adopcion','detail'=>$row['detalle'],'date'=>$row['fecha']];
                    }
                } catch (Exception $e) {}

                try {
                    // Nuevos animales
                    $q = $pdo->query("SELECT 'animal' AS tipo, CONCAT('Nuevo animal: ', COALESCE(nombre,'-'), ' (', COALESCE(especie,'-'), ')') AS detalle, fecha_creacion AS fecha FROM animales ORDER BY fecha_creacion DESC LIMIT 8");
                    foreach ($q->fetchAll() as $row) {
                        $activities[] = ['type'=>'animal','detail'=>$row['detalle'],'date'=>$row['fecha']];
                    }
                } catch (Exception $e) {}

            
                // Ordenar por fecha descendente y limitar
                usort($activities, function($a,$b){ 
                    return strtotime($b['date']) <=> strtotime($a['date']); 
                });
                $activities = array_slice($activities, 0, 8);
            }
        } catch (Exception $e) {
            error_log('Dashboard counts error: ' . $e->getMessage());
        }
    }

    include 'includes/sidebar.php';
    include 'includes/header.php';
    ?>
    
    <!-- CONTENIDO PRINCIPAL -->
    <main class="main-content">
        <!-- ESTADÍSTICAS -->
        <div class="stats-grid">
            <div class="stat-card slide-in">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo number_format($totales['animales']); ?></div>
                        <div class="stat-label">Animales Totales</div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-dog"></i>
                    </div>
                </div>
                <div class="stat-trend trend-up">
                    <i class="fas fa-arrow-up"></i>
                    <span>↑ 12% desde el mes pasado</span>
                </div>
            </div>
            
            <div class="stat-card slide-in" style="animation-delay: 0.1s">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo number_format($totales['adopciones']); ?></div>
                        <div class="stat-label">Adopciones</div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-home"></i>
                    </div>
                </div>
                <div class="stat-trend">
                    <span>Este mes</span>
                </div>
            </div>
            
            <div class="stat-card slide-in" style="animation-delay: 0.2s">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo number_format($totales['voluntarios']); ?></div>
                        <div class="stat-label">Voluntarios</div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-hands-helping"></i>
                    </div>
                </div>
                <div class="stat-trend">
                    <span>Activos</span>
                </div>
            </div>
            
        
        </div>
        
        <!-- GRÁFICAS PROFESIONALES -->
        <div class="charts-section">
            <h3 class="section-title">
                <i class="fas fa-chart-line"></i>
                Análisis Estadístico
            </h3>
            
            <div class="charts-grid">
                <!-- Gráfica 1: Adopciones mensuales (con gradiente) -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">
                            <i class="fas fa-home"></i>
                            Tendencias de Adopción
                        </h3>
                        <div class="chart-stat">
                            <i class="fas fa-trend-up"></i>
                            <?php echo number_format($totales['adopciones']); ?> total
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="adopcionesChart"></canvas>
                    </div>
                    <div class="chart-legend">
                        <div class="legend-title">
                            <i class="fas fa-info-circle"></i>
                            Estadísticas Mensuales
                        </div>
                        <div class="legend-items">
                            <?php 
                            $totalAdopciones = array_sum(array_column($chartData['adopciones_mensuales'], 'cantidad'));
                            $meses = array_slice($chartData['adopciones_mensuales'], -3); // Últimos 3 meses
                            ?>
                            <?php foreach ($meses as $mes): ?>
                            <div class="legend-item">
                                <div class="legend-color color-indigo"></div>
                                <span class="legend-label"><?php echo $mes['mes']; ?></span>
                                <span class="legend-value"><?php echo $mes['cantidad']; ?></span>
                            </div>
                            <?php endforeach; ?>
                            <?php if ($totalAdopciones > 0): ?>
                            <div class="legend-item">
                                <div class="legend-color color-purple"></div>
                                <span class="legend-label">Total 6M</span>
                                <span class="legend-value"><?php echo $totalAdopciones; ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Gráfica 2: Especies de animales (dona moderna) -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">
                            <i class="fas fa-paw"></i>
                            Distribución de Especies
                        </h3>
                        <div class="chart-stat">
                            <i class="fas fa-dog"></i>
                            <?php echo number_format($totales['animales']); ?> animales
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="especiesChart"></canvas>
                    </div>
                    <div class="chart-legend">
                        <div class="legend-title">
                            <i class="fas fa-list-ul"></i>
                            Porcentajes por Especie
                        </div>
                        <div class="legend-items">
                            <?php 
                            $totalEspecies = array_sum(array_column($chartData['especies_animales'], 'cantidad'));
                            ?>
                            <?php foreach ($chartData['especies_animales'] as $index => $especie): 
                                $percentage = $totalEspecies > 0 ? round(($especie['cantidad'] / $totalEspecies) * 100) : 0;
                                $colorClasses = ['color-primary', 'color-secondary', 'color-success', 'color-info', 'color-warning'];
                                $colorClass = $colorClasses[$index % count($colorClasses)];
                            ?>
                            <div class="legend-item">
                                <div class="legend-color <?php echo $colorClass; ?>"></div>
                                <span class="legend-label"><?php echo htmlspecialchars($especie['especie']); ?></span>
                                <span class="legend-value"><?php echo $percentage; ?>%</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Gráfica 3: Estados de adopción (barras horizontales) -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">
                            <i class="fas fa-clipboard-list"></i>
                            Progreso de Adopciones
                        </h3>
                        <div class="chart-stat">
                            <i class="fas fa-chart-bar"></i>
                            <?php echo number_format($totales['adopciones']); ?> solicitudes
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="estadosChart"></canvas>
                    </div>
                    <div class="chart-legend">
                        <div class="legend-title">
                            <i class="fas fa-tasks"></i>
                            Estados de Solicitudes
                        </div>
                        <div class="legend-items">
                            <?php 
                            $totalEstados = array_sum(array_column($chartData['estado_adopciones'], 'cantidad'));
                            $colorMap = [
                                'Completada' => 'color-success',
                                'Completado' => 'color-success',
                                'En revisión' => 'color-warning',
                                'Pendiente' => 'color-info',
                                'Rechazada' => 'color-danger',
                                'Aprobada' => 'color-teal',
                                'En proceso' => 'color-orange'
                            ];
                            ?>
                            <?php foreach ($chartData['estado_adopciones'] as $estado): 
                                $percentage = $totalEstados > 0 ? round(($estado['cantidad'] / $totalEstados) * 100) : 0;
                                $colorClass = isset($colorMap[$estado['estado']]) ? $colorMap[$estado['estado']] : 'color-indigo';
                            ?>
                            <div class="legend-item">
                                <div class="legend-color <?php echo $colorClass; ?>"></div>
                                <span class="legend-label"><?php echo htmlspecialchars($estado['estado']); ?></span>
                                <span class="legend-value"><?php echo $estado['cantidad']; ?></span>
                            </div>
                            <?php endforeach; ?>
                            <?php if ($totalEstados > 0): ?>
                            <div class="legend-item">
                                <div class="legend-color color-purple"></div>
                                <span class="legend-label">Total</span>
                                <span class="legend-value"><?php echo $totalEstados; ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- MÓDULOS -->
        <div class="mb-8">
            <h3 class="section-title">
                <i class="fas fa-th-large"></i>
                Módulos del Sistema
            </h3>
            
            <div class="modules-grid">
                <!-- Animales -->
                <div class="module-card">
                    <div class="module-header">
                        <div class="module-icon">
                            <i class="fas fa-dog"></i>
                        </div>
                        <span class="badge"><?php echo number_format($totales['animales']); ?></span>
                    </div>
                    <h4 class="module-title">Gestión de Animales</h4>
                    <p class="module-desc">Registrar, editar y buscar animales del refugio. Incluye fichas completas con fotos, historial y estado.</p>
                    <button class="module-btn">Acceder</button>
                </div>
                
                <!-- Adopciones -->
                <div class="module-card">
                    <div class="module-header">
                        <div class="module-icon">
                            <i class="fas fa-home"></i>
                        </div>
                        <span class="badge"><?php echo number_format($totales['adopciones']); ?></span>
                    </div>
                    <h4 class="module-title">Adopciones</h4>
                    <p class="module-desc">Gestionar solicitudes y procesos de adopción. Seguimiento de postulantes y aprobaciones.</p>
                    <button class="module-btn">Acceder</button>
                </div>
                
                <!-- Historial Médico -->
                <div class="module-card">
                    <div class="module-header">
                        <div class="module-icon">
                            <i class="fas fa-heartbeat"></i>
                        </div>
                    </div>
                    <h4 class="module-title">Historial Médico</h4>
                    <p class="module-desc">Consultas, vacunas, tratamientos y seguimiento médico de cada animal.</p>
                    <button class="module-btn">Acceder</button>
                </div>
                
                <!-- Jornadas -->
                <div class="module-card">
                    <div class="module-header">
                        <div class="module-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <span class="badge"><?php echo number_format($totales['jornadas'] ?? 0); ?></span>
                    </div>
                    <h4 class="module-title">Jornadas de Esterilización</h4>
                    <p class="module-desc">Organizar y gestionar jornadas de esterilización masiva en la comunidad.</p>
                    <a href="modules/jornadas/jornadas.php" class="module-btn">Acceder</a>
                </div>
                
                <!-- Denuncias -->
                <div class="module-card">
                    <div class="module-header">
                        <div class="module-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <span class="badge">2</span>
                    </div>
                    <h4 class="module-title">Denuncias</h4>
                    <p class="module-desc">Registrar y dar seguimiento a denuncias de maltrato animal. Gestión de casos.</p>
                    <button class="module-btn">Acceder</button>
                </div>
                
                <!-- Inventario -->
                <div class="module-card">
                    <div class="module-header">
                        <div class="module-icon">
                            <i class="fas fa-boxes"></i>
                        </div>
                    </div>
                    <h4 class="module-title">Inventario</h4>
                    <p class="module-desc">Control de medicamentos, alimentos y suministros. Alertas de stock bajo.</p>
                    <button class="module-btn">Acceder</button>
                </div>
            </div>
        </div>
        
        <!-- ACTIVIDAD RECIENTE -->
        <div class="activity-card">
            <h3 class="section-title">
                <i class="fas fa-history"></i>
                Actividad Reciente
            </h3>
            
            <div class="activity-list">
                <?php if (!empty($activities)): ?>
                    <?php foreach ($activities as $a):
                        $icon = 'fas fa-info-circle';
                        $cls = 'activity-icon';
                        switch ($a['type']) {
                            case 'adopcion': $icon='fas fa-home'; $cls .= ' adoption'; break;
                            case 'animal': $icon='fas fa-dog'; $cls .= ' animal'; break;
                            case 'donacion': $icon='fas fa-donate'; $cls .= ' donation'; break;
                            case 'notificacion': $icon='fas fa-bell'; $cls .= ' notif'; break;
                        }
                        $dateStr = $a['date'] ? date('d/m/Y H:i', strtotime($a['date'])) : '';
                    ?>
                    <div class="activity-item">
                        <div class="<?php echo $cls; ?>">
                            <i class="<?php echo $icon; ?>"></i>
                        </div>
                        <div class="activity-details">
                            <h4><?php echo htmlspecialchars(substr($a['detail'],0,80)); ?></h4>
                            <p><?php echo htmlspecialchars(substr($a['detail'],0,200)); ?></p>
                            <div class="activity-time"><?php echo $dateStr; ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-info-circle"></i>
                        </div>
                        <div class="activity-details">
                            <h4>No hay actividad reciente</h4>
                            <p>Por ahora no hay eventos registrados en la base de datos.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="js/script.js"></script>
    
    <script>
    // Configurar gráficas profesionales
    document.addEventListener('DOMContentLoaded', function() {
        // Colores profesionales
        const colors = {
            primary: 'rgba(243, 208, 197, 1)',
            secondary: 'rgba(153, 125, 135, 1)',
            success: 'rgba(72, 187, 120, 1)',
            info: 'rgba(66, 153, 225, 1)',
            warning: 'rgba(237, 137, 54, 1)',
            danger: 'rgba(245, 101, 101, 1)',
            purple: 'rgba(159, 122, 234, 1)',
            teal: 'rgba(56, 178, 172, 1)',
            indigo: 'rgba(102, 126, 234, 1)',
            pink: 'rgba(237, 100, 166, 1)',
            orange: 'rgba(237, 137, 54, 1)',
            cyan: 'rgba(11, 197, 234, 1)',
            lime: 'rgba(104, 211, 145, 1)'
        };
        
        // Gradientes para gráficas
        function createGradient(ctx, color1, color2) {
            const gradient = ctx.createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, color1.replace('1)', '0.8)'));
            gradient.addColorStop(1, color1.replace('1)', '0.1)'));
            return gradient;
        }
        
        // Preparar datos desde PHP
        const adopcionesMensuales = <?php echo json_encode($chartData['adopciones_mensuales']); ?>;
        const especiesAnimales = <?php echo json_encode($chartData['especies_animales']); ?>;
        const estadoAdopciones = <?php echo json_encode($chartData['estado_adopciones']); ?>;
        
        // Configuración común para Chart.js
        Chart.defaults.font.family = "'Inter', 'Segoe UI', 'Roboto', sans-serif";
        Chart.defaults.font.size = 12;
        Chart.defaults.color = '#4a5568';
        Chart.defaults.plugins.legend.display = false;
        
        // Gráfica 1: Adopciones mensuales (línea con gradiente)
        if (document.getElementById('adopcionesChart')) {
            const ctx = document.getElementById('adopcionesChart').getContext('2d');
            const gradient = createGradient(ctx, colors.indigo, colors.purple);
            
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: adopcionesMensuales.map(item => item.mes),
                    datasets: [{
                        label: 'Adopciones',
                        data: adopcionesMensuales.map(item => item.cantidad),
                        borderColor: colors.indigo,
                        backgroundColor: gradient,
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: colors.indigo,
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 6,
                        pointHoverRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.7)',
                            titleFont: { size: 13, weight: '600' },
                            bodyFont: { size: 13 },
                            padding: 12,
                            cornerRadius: 8,
                            displayColors: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.05)',
                                drawBorder: false
                            },
                            ticks: {
                                padding: 10,
                                stepSize: 1
                            },
                            border: { display: false }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { padding: 10 },
                            border: { display: false }
                        }
                    },
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    }
                }
            });
        }
        
        // Gráfica 2: Especies de animales (dona moderna)
        if (document.getElementById('especiesChart')) {
            const ctx = document.getElementById('especiesChart').getContext('2d');
            const speciesColors = [
                colors.primary, colors.secondary, colors.success, 
                colors.info, colors.warning, colors.teal
            ];
            
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: especiesAnimales.map(item => item.especie),
                    datasets: [{
                        data: especiesAnimales.map(item => item.cantidad),
                        backgroundColor: speciesColors,
                        borderWidth: 3,
                        borderColor: '#ffffff',
                        hoverOffset: 15
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.7)',
                            padding: 12,
                            cornerRadius: 8,
                            callbacks: {
                                label: function(context) {
                                    const value = context.raw;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = Math.round((value / total) * 100);
                                    return `${context.label}: ${value} (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }
        
        // Gráfica 3: Estados de adopción (barras horizontales)
        if (document.getElementById('estadosChart')) {
            const ctx = document.getElementById('estadosChart').getContext('2d');
            const statusColors = estadoAdopciones.map((item, index) => {
                const colorsArr = [colors.success, colors.warning, colors.info, colors.danger, colors.purple];
                return colorsArr[index % colorsArr.length];
            });
            
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: estadoAdopciones.map(item => item.estado || 'Sin estado'),
                    datasets: [{
                        label: 'Solicitudes',
                        data: estadoAdopciones.map(item => item.cantidad),
                        backgroundColor: statusColors,
                        borderWidth: 0,
                        borderRadius: 8,
                        borderSkipped: false
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.7)',
                            padding: 12,
                            cornerRadius: 8
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.05)',
                                drawBorder: false
                            },
                            ticks: { padding: 10 },
                            border: { display: false }
                        },
                        y: {
                            grid: { display: false },
                            ticks: { padding: 10 },
                            border: { display: false }
                        }
                    }
                }
            });
        }
        
        // Mensaje cuando no hay datos
        const noDataHTML = `
            <div class="no-data">
                <i class="fas fa-chart-bar"></i>
                <p>No hay suficientes datos para mostrar la gráfica</p>
            </div>
        `;
        
        // Verificar y mostrar mensajes si no hay datos
        const charts = [
            { id: 'adopcionesChart', data: adopcionesMensuales },
            { id: 'especiesChart', data: especiesAnimales },
            { id: 'estadosChart', data: estadoAdopciones }
        ];
        
        charts.forEach(chart => {
            if (chart.data.length === 0 && document.getElementById(chart.id)) {
                document.getElementById(chart.id).parentElement.innerHTML = noDataHTML;
            }
        });
    });
    </script>
</body>
</html>