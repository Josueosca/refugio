<?php
// test_jornadas.php
session_start();

$root_path = dirname(__DIR__, 4);
$conexion_path = $root_path . '/config/conexion.php';

echo "<h1>Prueba de Jornadas</h1>";

// 1. Verificar archivo de conexión
echo "<h3>1. Verificando conexión...</h3>";
if (file_exists($conexion_path)) {
    echo "✓ Archivo encontrado<br>";
    require_once $conexion_path;
    
    if ($mysqli && !$mysqli->connect_error) {
        echo "✓ Conexión MySQLi establecida<br>";
        
        // 2. Verificar tabla jornadas
        echo "<h3>2. Verificando tabla jornadas...</h3>";
        $result = $mysqli->query("SELECT COUNT(*) as total FROM jornadas");
        if ($result) {
            $row = $result->fetch_assoc();
            echo "✓ Tabla existe. Total registros: " . $row['total'] . "<br>";
            
            // 3. Mostrar estructura
            echo "<h3>3. Estructura de la tabla:</h3>";
            $result = $mysqli->query("DESCRIBE jornadas");
            echo "<table border='1'>";
            echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th></tr>";
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['Field'] . "</td>";
                echo "<td>" . $row['Type'] . "</td>";
                echo "<td>" . $row['Null'] . "</td>";
                echo "<td>" . $row['Key'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // 4. Probar inserción
            echo "<h3>4. Probando inserción...</h3>";
            $sql = "INSERT INTO jornadas (tipo, titulo, fecha, hora_inicio, hora_fin, ubicacion) 
                    VALUES ('esterilizacion', 'Prueba', CURDATE(), '09:00:00', '17:00:00', 'Test')";
            
            if ($mysqli->query($sql)) {
                echo "✓ Inserción exitosa. ID: " . $mysqli->insert_id . "<br>";
                
                // Eliminar registro de prueba
                $mysqli->query("DELETE FROM jornadas WHERE id_jornada = " . $mysqli->insert_id);
            } else {
                echo "✗ Error en inserción: " . $mysqli->error . "<br>";
            }
        }
    } else {
        echo "✗ Error MySQLi: " . ($mysqli->connect_error ?? 'Desconocido') . "<br>";
    }
} else {
    echo "✗ Archivo no encontrado: $conexion_path<br>";
}

// 5. Verificar rutas
echo "<h3>5. Verificando rutas...</h3>";
echo "Root path: " . $root_path . "<br>";
echo "Conexion path: " . $conexion_path . "<br>";

// 6. Verificar POST
echo "<h3>6. Método POST funcionando:</h3>";
echo '<form method="POST" action="">
        <input type="text" name="test" value="test">
        <button type="submit">Probar POST</button>
      </form>';
      
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "✓ POST funcionando. Datos: " . print_r($_POST, true);
}
?>