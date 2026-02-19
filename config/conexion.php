<?php
// config/conexion.php - Versión CORREGIDA

// Tus datos (con puerto 3307)
$host = 'localhost';
$usuario = 'root';
$contrasena = '1234';
$nombre_db = 'mision';
$puerto = 3307;

// ========== CONEXIÓN MYSQLI (MÁS ROBUSTA) ==========
$mysqli = @new mysqli($host, $usuario, $contrasena, $nombre_db, $puerto);

// Verificar si hay error
if ($mysqli->connect_error) {
    // Solo mostrar error en logs, no al usuario
    error_log("Error MySQLi: " . $mysqli->connect_error);
    
    // Crear un objeto vacío para evitar errores
    $mysqli = null;
    // Mantener compatibilidad con scripts que usan $conn
    $conn = null;
} else {
    // Configurar español y UTF-8
    $mysqli->set_charset("utf8mb4");
    
    // DEBUG (opcional)
    error_log("✓ Conexión MySQLi establecida en puerto $puerto");
}

// Alias `$conn` para compatibilidad con código existente que espera esa variable
$conn = $mysqli;

// ========== CONEXIÓN PDO ==========
try {
    $pdo = new PDO(
        "mysql:host=$host;port=$puerto;dbname=$nombre_db;charset=utf8mb4",
        $usuario,
        $contrasena,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    // DEBUG (opcional)
    error_log("✓ Conexión PDO establecida en puerto $puerto");
    
} catch (PDOException $e) {
    error_log("Error PDO: " . $e->getMessage());
    $pdo = null;
}
?>