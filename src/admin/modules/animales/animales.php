<?php
// modules/animales/animales.php

$root_path = dirname(__DIR__, 4); // C:\xampp\htdocs\proyecto-refugio
$conexion_path = $root_path . '/config/conexion.php';
include_once __DIR__ . '/../../includes/verificar_sesion.php';
 

// Verificar sesión
// if (!isset($_SESSION['usuario_id'])) {
 //    header('Location: ../../index.php');
  //   exit();
// }

// Obtener animales de la base de datos
$animales = [];
$busqueda = $_GET['buscar'] ?? '';
$filtro_especie = $_GET['especie'] ?? '';
$filtro_estado = $_GET['estado'] ?? '';

// Incluir archivo de conexión
if (file_exists($conexion_path)) {
    require_once $conexion_path;
} else {
    $error = "Archivo de conexión no encontrado: $conexion_path";
}

// Comprobar que $mysqli está disponible antes de ejecutar consultas
if (empty($error)) {
    if (!isset($mysqli) || $mysqli === null) {
        $error = "No se pudo establecer conexión con la base de datos.";
    }
}

if (empty($error)) {
    try {
        $sql = "SELECT a.*, 
                       GROUP_CONCAT(af.foto_url SEPARATOR ',') as fotos,
                       (SELECT foto_url FROM animal_fotos WHERE id_animal = a.id_animal AND es_principal = 1 LIMIT 1) as foto_principal
                FROM animales a 
                LEFT JOIN animal_fotos af ON a.id_animal = af.id_animal
                WHERE 1=1";
        
        $params = [];
        $types = "";
        
        if (!empty($busqueda)) {
            $sql .= " AND (a.nombre LIKE ? OR a.raza LIKE ?)";
            $params[] = "%$busqueda%";
            $params[] = "%$busqueda%";
            $types .= "ss";
        }
        
        if (!empty($filtro_especie)) {
            $sql .= " AND a.especie = ?";
            $params[] = $filtro_especie;
            $types .= "s";
        }
        
        if (!empty($filtro_estado)) {
            $sql .= " AND a.estado = ?";
            $params[] = $filtro_estado;
            $types .= "s";
        }
        
        $sql .= " GROUP BY a.id_animal ORDER BY a.fecha_creacion DESC";
        
        $stmt = $mysqli->prepare($sql);
        if ($stmt === false) {
            throw new Exception('Error en la preparación de la consulta: ' . $mysqli->error);
        }
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($animal = $result->fetch_assoc()) {
            // Procesar fotos
            if (!empty($animal['fotos'])) {
                $animal['fotos_array'] = explode(',', $animal['fotos']);
            } else {
                $animal['fotos_array'] = [];
            }
            
            $animales[] = $animal;
        }
        
        $stmt->close();
    } catch (Exception $e) {
        $error = "Error al cargar animales: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Animales - Snow Soldier</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Estilos específicos para el módulo de animales */
        :root {
            --primary: #FF6B35;
            --secondary: #2A9D8F;
            --dark: #264653;
            --light: #F8F9FA;
        }
        
        .animales-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Asegurar que el contenedor del módulo quede por debajo del header fijo */
        main.main-content {
            padding-top: 0; /* Valor base, sin interferir en desktop donde el header no se superpone */
            box-sizing: border-box;
        }

        /* En tablet y móvil, dejar espacio suficiente para el header sticky */
        @media (max-width: 1024px) {
            main.main-content {
                padding-top: 80px; /* espacio para header de ~70px + margen */
            }
            .animales-container {
                margin-top: 20px !important; /* desplazar abajo el contenedor en tablets */
            }
        }

        @media (max-width: 768px) {
            main.main-content {
                padding-top: 75px;
            }
            .animales-container {
                margin-top: 30px !important; /* más separación en móviles */
            }
        }

        @media (max-width: 480px) {
            main.main-content {
                padding-top: 70px;
            }
            .animales-container {
                margin-top: 40px !important; /* separación extra para teléfonos pequeños */
            }
        }
        
        /* HEADER DEL MÓDULO */
        .modulo-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f1f1;
        }
        
        .modulo-header h1 {
            color: var(--dark);
            font-size: 1.8rem;
            margin: 0;
        }
        
        .modulo-header h1 i {
            color: var(--primary);
            margin-right: 10px;
        }
        
        /* BOTONES DE ACCIÓN */
        .acciones-header {
            display: flex;
            gap: 10px;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background: #e55a2b;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: var(--secondary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .btn-secondary:hover {
            background: #238a7d;
        }
        
        /* FILTROS */
        .filtros-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .filtros-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .filtro-grupo label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: var(--dark);
            font-size: 0.9rem;
        }
        
        .filtro-input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.9rem;
        }
        
        .filtro-input:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        /* GRILLA DE ANIMALES */
        .animales-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }
        
        /* TARJETA DE ANIMAL */
        .animal-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            position: relative;
        }
        
        .animal-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .animal-imagen {
            height: 200px;
            width: 100%;
            overflow: hidden;
            position: relative;
        }
        
        .animal-imagen img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }
        
        .animal-card:hover .animal-imagen img {
            transform: scale(1.05);
        }
        
        .animal-imagen-sin-foto {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }
        
        .animal-estado {
            position: absolute;
            top: 15px;
            right: 15px;
            background: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .estado-rescatado {
            background: #ffd700;
            color: #333;
        }
        
        .estado-tratamiento {
            background: #3498db;
            color: white;
        }
        
        .estado-adoptable {
            background: #2ecc71;
            color: white;
        }
        
        .estado-adoptado {
            background: #9b59b6;
            color: white;
        }
        
        .animal-info {
            padding: 20px;
        }
        
        .animal-nombre {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .animal-especie {
            font-size: 0.9rem;
            color: var(--secondary);
            font-weight: 600;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .animal-detalles {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin: 15px 0;
        }
        
        .animal-detalle {
            display: flex;
            flex-direction: column;
        }
        
        .detalle-label {
            font-size: 0.8rem;
            color: #666;
        }
        
        .detalle-valor {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--dark);
        }
        
        .animal-acciones {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn-accion {
            flex: 1;
            padding: 8px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            transition: all 0.2s;
        }
        
        .btn-ver {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .btn-ver:hover {
            background: #bbdefb;
        }
        
        .btn-editar {
            background: #fff3e0;
            color: #f57c00;
        }
        
        .btn-editar:hover {
            background: #ffe0b2;
        }
        
        .btn-eliminar {
            background: #ffebee;
            color: #d32f2f;
        }
        
        .btn-eliminar:hover {
            background: #ffcdd2;
        }
        
        /* MODAL - SOLO CORRECCIONES DE POSICIÓN (estilos originales preservados) */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center; /* Centrado vertical */
            justify-content: center; /* Centrado horizontal */
            padding: 20px; /* Espacio en bordes para móviles */
        }
        
        .modal.active {
            display: flex; /* Usamos flex para centrar */
        }
        
        .modal-contenido {
            background: white;
            border-radius: 12px;
            width: 90%; /* Ancho adaptable */
            max-width: 500px; /* Máximo ancho original */
            max-height: 85vh; /* Altura máxima */
            overflow-y: auto; /* Scroll interno si es necesario */
            margin: auto; /* Centrado automático */
            box-shadow: 0 5px 25px rgba(0,0,0,0.2); /* Sombra original */
        }
        
        /* RESPONSIVE PARA MÓVILES - MÍNIMOS CAMBIOS */
        /* Evitar desbordes horizontales y asegurar box-sizing correcto en móviles */
        html, body {
            max-width: 100%;
        }

        @media (max-width: 1024px) {
            /* En tablets, aseguramos que el modal quede por debajo del header fijo */
            .modal {
                padding-top: 90px; /* Dejar espacio suficiente para header sticky */
                padding-left: 16px;
                padding-right: 16px;
                align-items: flex-start;
                overflow-x: hidden;
            }

            .modal-contenido {
                width: 95%;
                max-height: 85vh;
                margin: 0 auto;
                overflow-x: hidden;
            }

            .animales-container {
                padding-left: 18px;
                padding-right: 18px;
                box-sizing: border-box;
            }

            .animales-grid, .filtros-grid {
                gap: 16px;
            }
        }

        @media (max-width: 768px) {
            .modal {
                padding: 10px;
                align-items: flex-start; /* Para que no se salga en móviles */
                padding-top: 80px; /* Espacio desde arriba (considera header de 60-70px) */
                overflow-x: hidden;
            }
            
            .modal-contenido {
                width: 95%; /* Más ancho en móviles */
                max-height: 90vh; /* Más altura disponible */
                margin: 0 auto; /* Centrado horizontal */
                overflow-x: hidden;
            }

            /* Asegurar que tarjetas e inputs no desborden */
            .animal-card, .filtros-container, .animales-grid, .filtro-input, .form-input, .form-select, .form-textarea {
                box-sizing: border-box;
                max-width: 100%;
                word-break: break-word;
            }

            .animal-imagen img {
                width: 100%;
                height: auto;
                max-height: 220px;
                object-fit: cover;
            }

            .animal-detalle {
                min-width: 0; /* Permitir que los elementos se encojan y evitar overflow */
            }
        }
        
        @media (max-width: 480px) {
            .modal {
                padding: 8px;
                padding-top: 70px; /* Ajuste para teléfonos con header reducido */
                overflow-x: hidden;
            }
            
            .modal-contenido {
                width: 100%; /* Ocupa todo el ancho disponible */
                border-radius: 8px; /* Bordes ligeramente más pequeños */
                overflow-x: hidden;
            }

            .animales-container {
                padding-left: 12px;
                padding-right: 12px;
            }

            /* Reducir padding interno de filtros para que quepan en pantallas muy pequeñas */
            .filtros-container {
                padding: 12px;
            }

            /* Ajustes para que las tarjetas no provoquen scroll horizontal */
            .animal-card {
                margin-left: 0;
                margin-right: 0;
            }
        }
        
        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #f1f1f1;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            margin: 0;
            color: var(--dark);
        }
        
        .modal-cerrar {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .form-grupo {
            margin-bottom: 20px;
        }
        
        .form-grupo label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .form-input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .form-select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
            background: white;
        }
        
        .form-textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
            min-height: 100px;
            resize: vertical;
        }
        
        .form-botones {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 30px;
        }
        
        .btn-cancelar {
            padding: 10px 20px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }
        
        .btn-guardar {
            padding: 10px 20px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }
        
        /* RESPONSIVE */
        @media (max-width: 768px) {
            .modulo-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .acciones-header {
                width: 100%;
                justify-content: space-between;
            }
            
            .animales-grid {
                grid-template-columns: 1fr;
            }
            
            .filtros-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* MENSAJES */
        .mensaje-exito {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        
        .mensaje-error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        
        .sin-resultados {
            text-align: center;
            padding: 50px 20px;
            color: #666;
            font-size: 1.1rem;
        }
        
        .sin-resultados i {
            font-size: 3rem;
            margin-bottom: 20px;
            color: #ddd;
        }
    </style>
</head>
<body>
    <?php // Incluir loader reutilizable ?>
    <?php include __DIR__ . '/../../../includes/loader.php'; ?>
   
    <link rel="stylesheet" href="../../css/footer.css">
    <link rel="stylesheet" href="../../css/sidebar.css">
    <link rel="stylesheet" href="../../css/header.css">
    <link rel="stylesheet" href="../../css/estilos.css">
    <?php include '../../includes/sidebar.php'; ?>
    <?php include '../../includes/header.php'; ?>
    
    <main class="main-content">
        <div class="animales-container">
            <!-- HEADER DEL MÓDULO -->
            <div class="modulo-header">
                <h1><i class="fas fa-dog"></i> Gestión de Animales</h1>
                <div class="acciones-header">
                    <button class="btn-secondary" onclick="generarReporte()">
                        <i class="fas fa-file-export"></i> Exportar
                    </button>
                    <button class="btn-primary" onclick="abrirModalNuevo()">
                        <i class="fas fa-plus"></i> Nuevo Animal
                    </button>
                </div>
            </div>
            
            <!-- FILTROS -->
            <div class="filtros-container">
                <form method="GET" action="">
                    <div class="filtros-grid">
                        <div class="filtro-grupo">
                            <label><i class="fas fa-search"></i> Buscar</label>
                            <input type="text" name="buscar" class="filtro-input" 
                                   placeholder="Nombre o raza..." value="<?php echo htmlspecialchars($busqueda); ?>">
                        </div>
                        
                        <div class="filtro-grupo">
                            <label><i class="fas fa-paw"></i> Especie</label>
                            <select name="especie" class="filtro-input">
                                <option value="">Todas las especies</option>
                                <option value="caninos" <?php echo $filtro_especie == 'caninos' ? 'selected' : ''; ?>>Caninos</option>
                                <option value="felinos" <?php echo $filtro_especie == 'felinos' ? 'selected' : ''; ?>>Felinos</option>
                                <option value="aves" <?php echo $filtro_especie == 'aves' ? 'selected' : ''; ?>>Aves</option>
                                <option value="ofidios" <?php echo $filtro_especie == 'ofidios' ? 'selected' : ''; ?>>Ofidios</option>
                                <option value="roedores" <?php echo $filtro_especie == 'roedores' ? 'selected' : ''; ?>>Roedores</option>
                                <option value="tortugas" <?php echo $filtro_especie == 'tortugas' ? 'selected' : ''; ?>>Tortugas</option>
                            </select>
                        </div>
                        
                        <div class="filtro-grupo">
                            <label><i class="fas fa-heartbeat"></i> Estado</label>
                            <select name="estado" class="filtro-input">
                                <option value="">Todos los estados</option>
                                <option value="rescatado" <?php echo $filtro_estado == 'rescatado' ? 'selected' : ''; ?>>Rescatado</option>
                                <option value="tratamiento" <?php echo $filtro_estado == 'tratamiento' ? 'selected' : ''; ?>>En Tratamiento</option>
                                <option value="adoptable" <?php echo $filtro_estado == 'adoptable' ? 'selected' : ''; ?>>Adoptable</option>
                                <option value="adoptado" <?php echo $filtro_estado == 'adoptado' ? 'selected' : ''; ?>>Adoptado</option>
                            </select>
                        </div>
                        
                        <div class="filtro-grupo" style="align-self: flex-end;">
                            <button type="submit" class="btn-primary" style="width: 100%;">
                                <i class="fas fa-filter"></i> Filtrar
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- MENSAJES -->
            <?php if (isset($_GET['mensaje'])): ?>
                <div class="mensaje-exito">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['mensaje']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="mensaje-error">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- GRILLA DE ANIMALES -->
            <div class="animales-grid">
                <?php if (empty($animales)): ?>
                    <div class="sin-resultados">
                        <i class="fas fa-dog"></i>
                        <h3>No se encontraron animales</h3>
                        <p>No hay animales registrados con los filtros actuales.</p>
                        <button class="btn-primary" onclick="abrirModalNuevo()" style="margin-top: 20px;">
                            <i class="fas fa-plus"></i> Registrar primer animal
                        </button>
                    </div>
                <?php else: ?>
                    <?php foreach ($animales as $animal): ?>
                    <div class="animal-card">
                        <!-- IMAGEN DEL ANIMAL -->
                        <div class="animal-imagen">
                            <?php if (!empty($animal['foto_principal'])): ?>
                                <img src="../../uploads/animales/<?php echo htmlspecialchars($animal['foto_principal']); ?>" 
                                     alt="<?php echo htmlspecialchars($animal['nombre']); ?>">
                            <?php else: ?>
                                <div class="animal-imagen-sin-foto">
                                    <i class="fas fa-paw"></i>
                                </div>
                            <?php endif; ?>
                            
                            <!-- ESTADO -->
                            <div class="animal-estado estado-<?php echo $animal['estado']; ?>">
                                <?php 
                                $estados = [
                                    'rescatado' => 'Rescatado',
                                    'tratamiento' => 'Tratamiento',
                                    'adoptable' => 'Adoptable',
                                    'adoptado' => 'Adoptado'
                                ];
                                echo $estados[$animal['estado']];
                                ?>
                            </div>
                        </div>
                        
                        <!-- INFORMACIÓN -->
                        <div class="animal-info">
                            <div class="animal-nombre">
                                <?php echo htmlspecialchars($animal['nombre'] ?: 'Sin nombre'); ?>
                            </div>
                            
                            <div class="animal-especie">
                                <i class="fas fa-<?php 
                                    $iconos = [
                                        'caninos' => 'dog',
                                        'felinos' => 'cat',
                                        'aves' => 'dove',
                                        'ofidios' => 'snake',
                                        'roedores' => 'mouse',
                                        'tortugas' => 'turtle'
                                    ];
                                    echo $iconos[$animal['especie']] ?? 'paw';
                                ?>"></i>
                                <?php echo ucfirst($animal['especie']); ?>
                                - <?php echo htmlspecialchars($animal['raza'] ?: 'Sin raza definida'); ?>
                            </div>
                            
                            <div class="animal-detalles">
                                <div class="animal-detalle">
                                    <span class="detalle-label">Edad</span>
                                    <span class="detalle-valor"><?php echo $animal['edad_meses'] ? $animal['edad_meses'] . ' meses' : 'Desconocida'; ?></span>
                                </div>
                                <div class="animal-detalle">
                                    <span class="detalle-label">Sexo</span>
                                    <span class="detalle-valor"><?php echo $animal['sexo'] == 'macho' ? 'Macho' : 'Hembra'; ?></span>
                                </div>
                                <div class="animal-detalle">
                                    <span class="detalle-label">Tamaño</span>
                                    <span class="detalle-valor"><?php echo ucfirst($animal['tamaño'] ?: 'No definido'); ?></span>
                                </div>
                                <div class="animal-detalle">
                                    <span class="detalle-label">Peso</span>
                                    <span class="detalle-valor"><?php echo $animal['peso'] ? $animal['peso'] . ' kg' : 'No registrado'; ?></span>
                                </div>
                            </div>
                            
                            <div class="animal-acciones">
                                <button class="btn-accion btn-ver" onclick="verAnimal(<?php echo $animal['id_animal']; ?>)">
                                    <i class="fas fa-eye"></i> Ver
                                </button>
                                <?php if ($animal['estado'] !== 'adoptado'): ?>
                                    <button class="btn-accion btn-editar" onclick="editarAnimal(<?php echo $animal['id_animal']; ?>)">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <button class="btn-accion btn-eliminar" onclick="eliminarAnimal(<?php echo $animal['id_animal']; ?>, '<?php echo htmlspecialchars($animal['nombre']); ?>')">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <!-- MODAL PARA NUEVO/EDITAR ANIMAL -->
    <div id="modalAnimal" class="modal">
        <div class="modal-contenido">
            <div class="modal-header">
                <h3 id="modalTitulo">Nuevo Animal</h3>
                <button class="modal-cerrar" onclick="cerrarModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formAnimal" action="guardar_animal.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id_animal" id="id_animal" value="">
                    
                    <div class="form-grupo">
                        <label for="nombre">Nombre *</label>
                        <input type="text" name="nombre" id="nombre" class="form-input" required>
                    </div>
                    
                    <div class="form-grupo">
                        <label for="especie">Especie *</label>
                        <select name="especie" id="especie" class="form-select" required>
                            <option value="">Seleccionar especie</option>
                            <option value="caninos">Caninos</option>
                            <option value="felinos">Felinos</option>
                            <option value="aves">Aves</option>
                            <option value="ofidios">Ofidios</option>
                            <option value="roedores">Roedores</option>
                            <option value="tortugas">Tortugas</option>
                        </select>
                    </div>
                    
                    <div class="form-grupo">
                        <label for="raza">Raza</label>
                        <input type="text" name="raza" id="raza" class="form-input">
                    </div>
                    
                    <div class="form-grupo">
                        <label for="edad_meses">Edad (meses)</label>
                        <input type="number" name="edad_meses" id="edad_meses" class="form-input" min="0" inputmode="numeric" pattern="\d*" data-maxlength="7">
                        <small id="edadHelp" style="color:#666;">Introduce la edad en meses. El máximo depende de la especie.</small>
                        <div id="edadError" style="color:#e02424; display:none; font-size:0.9em; margin-top:6px;"></div>
                    </div>
                    
                    <div class="form-grupo">
                        <label for="tamaño">Tamaño</label>
                        <select name="tamaño" id="tamaño" class="form-select">
                            <option value="">Seleccionar tamaño</option>
                            <option value="pequeño">Pequeño</option>
                            <option value="mediano">Mediano</option>
                            <option value="grande">Grande</option>
                        </select>
                    </div>
                    
                    <div class="form-grupo">
                        <label for="peso">Peso (kg)</label>
                        <input type="number" step="0.1" name="peso" id="peso" class="form-input" min="0">
                    </div>
                    
                    <div class="form-grupo">
                        <label for="color">Color</label>
                        <input type="text" name="color" id="color" class="form-input">
                    </div>
                    
                    <div class="form-grupo">
                        <label for="sexo">Sexo *</label>
                        <select name="sexo" id="sexo" class="form-select" required>
                            <option value="">Seleccionar sexo</option>
                            <option value="macho">Macho</option>
                            <option value="hembra">Hembra</option>
                        </select>
                    </div>
                    
                    <div class="form-grupo">
                        <label for="fecha_rescate">Fecha de Rescate</label>
                        <input type="date" name="fecha_rescate" id="fecha_rescate" class="form-input">
                    </div>
                    
                    <div class="form-grupo">
                        <label for="lugar_rescate">Lugar de Rescate</label>
                        <input type="text" name="lugar_rescate" id="lugar_rescate" class="form-input">
                    </div>
                    
                    <div class="form-grupo">
                        <label for="estado_salud">Estado de Salud</label>
                        <input type="text" name="estado_salud" id="estado_salud" class="form-input">
                    </div>
                    
                    <div class="form-grupo">
                        <label for="temperamento">Temperamento</label>
                        <textarea name="temperamento" id="temperamento" class="form-textarea"></textarea>
                    </div>
                    
                    <div class="form-grupo">
                        <label for="observaciones">Observaciones</label>
                        <textarea name="observaciones" id="observaciones" class="form-textarea"></textarea>
                    </div>
                    
                    <div class="form-grupo">
                        <label for="estado">Estado *</label>
                        <select name="estado" id="estado" class="form-select" required>
                            <option value="">Seleccionar estado</option>
                            <option value="rescatado">Rescatado</option>
                            <option value="tratamiento">En Tratamiento</option>
                            <option value="adoptable">Adoptable</option>
                            <option value="adoptado">Adoptado</option>
                        </select>
                    </div>
                    
                    <div class="form-grupo">
                        <label for="foto">Foto</label>
                        <input type="file" name="foto" id="foto" class="form-input" accept="image/*">
                        <small style="color: #666;">Solo se permite una imagen; al editar se reemplazará la anterior.</small>
                    </div>
                    
                    <div class="form-botones">
                        <button type="button" class="btn-cancelar" onclick="cerrarModal()">Cancelar</button>
                        <button type="submit" class="btn-guardar">Guardar Animal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Funciones para el modal
        function abrirModalNuevo() {
            document.getElementById('modalTitulo').textContent = 'Nuevo Animal';
            document.getElementById('formAnimal').reset();
            document.getElementById('id_animal').value = '';
            const modal = document.getElementById('modalAnimal');
            if (modal) {
                modal.classList.add('active');
                modal.scrollTop = 0;
                document.body.style.overflow = 'hidden'; // evitar scroll de fondo
            }
            const nombreInput = document.getElementById('nombre');
            if (nombreInput) nombreInput.focus();
            updateEdadMax();
        }
        
        function cerrarModal() {
            const modal = document.getElementById('modalAnimal');
            if (modal) modal.classList.remove('active');
            document.body.style.overflow = '';
        }
        
        function editarAnimal(id) {
            // Cargar datos del animal via AJAX
            fetch(`obtener_animal.php?id=${id}`)
                .then(response => response.json())
                    .then(animal => {
                        if (animal && animal.error) throw new Error(animal.error);
                    document.getElementById('modalTitulo').textContent = 'Editar Animal';
                    document.getElementById('id_animal').value = animal.id_animal;
                    document.getElementById('nombre').value = animal.nombre || '';
                    document.getElementById('especie').value = animal.especie || '';
                    document.getElementById('raza').value = animal.raza || '';
                    document.getElementById('edad_meses').value = animal.edad_meses || '';
                    document.getElementById('tamaño').value = animal.tamaño || '';
                    document.getElementById('peso').value = animal.peso || '';
                    document.getElementById('color').value = animal.color || '';
                    document.getElementById('sexo').value = animal.sexo || '';
                    document.getElementById('fecha_rescate').value = animal.fecha_rescate || '';
                    document.getElementById('lugar_rescate').value = animal.lugar_rescate || '';
                    document.getElementById('estado_salud').value = animal.estado_salud || '';
                    document.getElementById('temperamento').value = animal.temperamento || '';
                    document.getElementById('observaciones').value = animal.observaciones || '';
                    document.getElementById('estado').value = animal.estado || '';
                    // Actualizar límite de edad según especie cargada
                    updateEdadMax();
                    
                    const modal = document.getElementById('modalAnimal');
                    if (modal) {
                        modal.classList.add('active');
                        modal.scrollTop = 0;
                        document.body.style.overflow = 'hidden';
                    }
                    const nombreInput = document.getElementById('nombre');
                    if (nombreInput) nombreInput.focus();
                })
                .catch(error => {
                    alert('Error al cargar datos del animal');
                    console.error(error);
                    document.body.style.overflow = '';
                });
        }

        // Actualiza el máximo permitido para el campo edad según la especie seleccionada
        function updateEdadMax() {
            const especie = document.getElementById('especie').value;
            const edadInput = document.getElementById('edad_meses');
            const help = document.getElementById('edadHelp');
            const limits = {
                'caninos': 240,   // 20 años
                'felinos': 300,   // 25 años
                'aves': 600,      // 50 años (parrots, aves longevas)
                'ofidios': 240,   // 20 años
                'roedores': 60,   // 5 años
                'tortugas': 1200, // 100 años
                'otros': 840      // 70 años
            };

            const maxMonths = limits[especie] || 840;
            if (edadInput) {
                edadInput.max = maxMonths;
            }
            if (help) {
                help.textContent = `Introduce la edad en meses. Máximo para ${especie || 'esta especie'}: ${Math.floor(maxMonths/12)} años (${maxMonths} meses).`;
            }
            // Validar valor actual tras actualizar el límite
            validarEdad();
        }

        // Devuelve el máximo en meses para una especie
        function getMaxMonths(especie) {
            const limits = {
                'caninos': 240,
                'felinos': 300,
                'aves': 600,
                'ofidios': 240,
                'roedores': 60,
                'tortugas': 1200,
                'otros': 840
            };
            return limits[especie] || 840;
        }

        // Valida en tiempo real el campo edad_meses
        function validarEdad() {
            const edadInput = document.getElementById('edad_meses');
            const especie = document.getElementById('especie').value;
            const errorEl = document.getElementById('edadError');
            if (!edadInput) return;

            // Sanitizar: eliminar cualquier caracter que no sea dígito
            const maxDigits = parseInt(edadInput.dataset.maxlength, 10) || 7;
            let raw = (edadInput.value === null || typeof edadInput.value === 'undefined') ? '' : String(edadInput.value);
            let sanitized = raw.replace(/\D/g, '');
            if (sanitized.length > maxDigits) sanitized = sanitized.slice(0, maxDigits);
            if (sanitized !== raw) {
                edadInput.value = sanitized;
            }

            const val = sanitized === '' ? null : parseInt(sanitized, 10);
            const max = getMaxMonths(especie);

            if (val === null || isNaN(val)) {
                edadInput.style.borderColor = '';
                if (errorEl) { errorEl.style.display = 'none'; errorEl.textContent = ''; }
                window.edadValida = true;
                return;
            }

            if (val > max) {
                edadInput.style.borderColor = '#e02424';
                if (errorEl) {
                    errorEl.textContent = `Edad demasiado alta para la especie seleccionada. Máximo: ${max} meses (${Math.floor(max/12)} años).`;
                    errorEl.style.display = 'block';
                }
                window.edadValida = false;
            } else {
                edadInput.style.borderColor = '';
                if (errorEl) { errorEl.style.display = 'none'; errorEl.textContent = ''; }
                window.edadValida = true;
            }
        }

        // Escuchar cambios de especie para actualizar límite en tiempo real
        document.getElementById('especie').addEventListener('change', updateEdadMax);

        // Escuchar input en el campo de meses
        const _edadInputEl = document.getElementById('edad_meses');
        if (_edadInputEl) {
            _edadInputEl.addEventListener('input', validarEdad);
            // Controlar pegado para sanitizar contenido
            _edadInputEl.addEventListener('paste', function(e) {
                setTimeout(validarEdad, 10);
            });
            // Evitar teclas no numéricas (permitir backspace, arrows)
            _edadInputEl.addEventListener('keydown', function(e) {
                // Allow: backspace(8), tab(9), enter(13), delete(46), arrows(37-40)
                if ([8,9,13,46,37,38,39,40].indexOf(e.keyCode) !== -1) return;
                // Allow ctrl/cmd shortcuts
                if (e.ctrlKey || e.metaKey) return;
                // Allow digits
                if ((e.keyCode >= 48 && e.keyCode <= 57) || (e.keyCode >= 96 && e.keyCode <= 105)) return;
                e.preventDefault();
            });
        }

        // Evitar envío del formulario si la edad no es válida
        const formAnimal = document.getElementById('formAnimal');
        if (formAnimal) {
            formAnimal.addEventListener('submit', function(e) {
                if (window.edadValida === false) {
                    e.preventDefault();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Edad no válida', 'Revisa la edad: excede el máximo permitido para la especie.', 'error');
                    } else {
                        alert('Edad no válida: excede el máximo permitido para la especie.');
                    }
                    const edadEl = document.getElementById('edad_meses'); if (edadEl) edadEl.focus();
                }
            });
        }
        
        function verAnimal(id) {
            window.location.href = `ver_animal.php?id=${id}`;
        }
        
        function eliminarAnimal(id, nombre) {
            if (confirm(`¿Estás seguro de eliminar el animal "${nombre}"? Esta acción no se puede deshacer.`)) {
                window.location.href = `eliminar_animal.php?id=${id}`;
            }
        }
        
        function generarReporte() {
            // Generar reporte PDF
            window.location.href = `generar_reporte.php?buscar=<?php echo urlencode($busqueda); ?>&especie=<?php echo urlencode($filtro_especie); ?>&estado=<?php echo urlencode($filtro_estado); ?>`;
        }
        
        // Cerrar modal con ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                cerrarModal();
            }
        });
        
        // Cerrar modal haciendo clic fuera
        const __modalEl = document.getElementById('modalAnimal');
        if (__modalEl) {
            __modalEl.addEventListener('click', function(e) {
                if (e.target === this) {
                    cerrarModal();
                }
            });
        }
    </script>
</body>
</html>