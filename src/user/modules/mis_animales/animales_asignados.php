<?php
// src/user/modules/mis_animales/animales_asignados.php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado', 'animales' => []]);
    exit;
}

$root_path = dirname(__DIR__, 4); // C:\xampp\htdocs\proyecto-refugio
$conexion_path = $root_path . '/config/conexion.php';


$id_usuario = $_SESSION['usuario_id'];

// Incluir conexión
if (!file_exists($conexion_path)) {
    echo json_encode(['success' => false, 'message' => "Archivo de conexión no encontrado: $conexion_path", 'animales' => []]);
    exit;
}
require_once $conexion_path;

try {
    // Obtener animales asignados al usuario
    $sql = "SELECT 
                a.id_animal,
                a.nombre,
                a.especie,
                a.raza,
                a.edad_meses,
                a.peso,
                a.estado_salud,
                a.estado,
                af.foto_url as foto,
                ad.estado as estado_adopcion
            FROM adopciones ad
            INNER JOIN animales a ON ad.id_animal = a.id_animal
            LEFT JOIN animal_fotos af ON a.id_animal = af.id_animal AND af.es_principal = 1
            WHERE ad.id_adoptante = ?
            AND ad.estado IN ('aprobada', 'completada', 'solicitada', 'entrevista')
            ORDER BY ad.fecha_solicitud DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_usuario]);
    $animales = $stmt->fetchAll();
    
    // Formatear datos
    $animales_formateados = [];
    foreach ($animales as $animal) {
        $animales_formateados[] = [
            'id_animal' => $animal['id_animal'],
            'nombre' => $animal['nombre'],
            'especie' => $animal['especie'],
            'raza' => $animal['raza'] ?? 'Mestizo',
            'edad_meses' => $animal['edad_meses'],
            'peso' => $animal['peso'],
            'estado_salud' => $animal['estado_salud'],
            'estado' => $animal['estado_adopcion'] === 'completada' ? 'adoptado' : 'en_cuidado',
            // Resolver ruta pública de la foto (buscar en src/admin/uploads/animales)
            'foto' => $animal['foto'] && file_exists(__DIR__ . '/../../../admin/uploads/animales/' . $animal['foto'])
                    ? '/proyecto-refugio/src/admin/uploads/animales/' . $animal['foto']
                    : null
        ];
    }
    
    echo json_encode([
        'success' => true,
        'animales' => $animales_formateados,
        'total' => count($animales_formateados)
    ]);
    
} catch (PDOException $e) {
    error_log("Error en animales_asignados.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al cargar animales', 'animales' => []]);
}
?>