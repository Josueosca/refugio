<?php
// chatbot.php - Chatbot público para la página principal
session_start();
// Incluir conexión desde la carpeta raíz
require_once __DIR__ . '/../config/conexion.php';

// Verificar conexión PDO
if (!isset($pdo) || $pdo === null) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'respuesta' => '⚠️ Error de conexión con la base de datos. Por favor, contacta al administrador.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Función para limpiar texto
function cleanText($text) {
    $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
    $text = preg_replace('/\s+/', ' ', $text);
    return mb_strtolower($text, 'UTF-8');
}

// Función para buscar medicamentos
function buscarMedicamentos($pdo, $pregunta) {
    try {
        // Si la pregunta es una consulta general sobre "medicamentos" devolver la lista completa
        $esConsultaGeneral = preg_match('/\b(medicamentos|medicamento)\b/i', $pregunta) &&
                             preg_match('/\b(que|qué|tienen|hay|lista)\b/i', $pregunta);

        if ($esConsultaGeneral) {
            $sql = "SELECT * FROM inventario WHERE tipo = 'medicamento' AND estado = 'disponible' AND cantidad_actual > 0 ORDER BY nombre ASC";
            $stmt = $pdo->query($sql);
            $medicamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($medicamentos)) {
                return "💊 Actualmente no hay medicamentos disponibles.";
            }

            // Generar HTML con campo de búsqueda que filtra en tiempo real (cliente)
            $html = "💊 <strong>Medicamentos disponibles</strong><br><br>";
            $html .= "<input type='search' placeholder='Filtrar por nombre...' style='width:100%;padding:8px;margin-bottom:8px;border-radius:4px;border:1px solid #ccc;' oninput=\"(function(el){const q=el.value.toLowerCase();const items=el.parentElement.querySelectorAll('.med-item');items.forEach(function(it){const name=it.dataset.name.toLowerCase();it.style.display = name.indexOf(q) !== -1 ? 'block' : 'none';});})(this)\" />";
            $html .= "<div class='med-list' style='max-height:300px;overflow:auto;'>";

            foreach ($medicamentos as $med) {
                $nombre = htmlspecialchars($med['nombre']);
                $descripcion = htmlspecialchars($med['descripcion']);
                $cantidad = (int)$med['cantidad_actual'];
                $unidad = htmlspecialchars($med['unidad']);
                $vence = $med['fecha_vencimiento'] ? date('d/m/Y', strtotime($med['fecha_vencimiento'])) : '';

                $html .= "<div class='med-item' data-name='" . $nombre . "' style='padding:8px;border-bottom:1px solid #eee;'>";
                $html .= "<strong>" . $nombre . "</strong><br>";
                if (!empty($descripcion)) $html .= "• " . $descripcion . "<br>";
                $html .= "• Disponibles: " . $cantidad . " " . $unidad . "<br>";
                if ($vence) $html .= "• Vence: " . $vence . "<br>";
                $html .= "</div>";
            }

            $html .= "</div>";
            $html .= "<br><em>Escribe el nombre para filtrar en tiempo real.</em>";

            return $html;
        }

        // Si no es consulta general, buscar por palabras clave y nombres
        $keywords = [
            'antibiotico', 'antibiótico', 'amoxicilina', 'penicilina',
            'analgesico', 'analgésico', 'antiparasitario', 'desparasitante',
            'vacuna', 'antiviral', 'antiinflamatorio', 'vitamina',
            'suero', 'pomada', 'gotas', 'pastilla', 'tableta',
            'ivermectina', 'doxiciclina', 'cefalexina', 'enrofloxacina'
        ];

        $pregunta_limpia = cleanText($pregunta);
        $coincidencias = [];
        foreach ($keywords as $keyword) {
            if (stripos($pregunta_limpia, $keyword) !== false) {
                $coincidencias[] = $keyword;
            }
        }

        // Si hay coincidencias de palabras clave, buscar por ellas
        if (!empty($coincidencias)) {
            $respuesta = "💊 <strong>Medicamentos encontrados:</strong><br><br>";
            $encontrados = 0;
            $sql = "SELECT * FROM inventario WHERE tipo = 'medicamento' AND estado = 'disponible' AND cantidad_actual > 0 AND (nombre LIKE ? OR descripcion LIKE ?) LIMIT 10";
            $stmt = $pdo->prepare($sql);

            foreach ($coincidencias as $keyword) {
                $param = "%$keyword%";
                $stmt->execute([$param, $param]);
                $medicamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($medicamentos as $med) {
                    $encontrados++;
                    $respuesta .= "<strong>" . htmlspecialchars($med['nombre']) . "</strong><br>";
                    $respuesta .= "• Descripción: " . htmlspecialchars($med['descripcion']) . "<br>";
                    $respuesta .= "• Disponibles: " . $med['cantidad_actual'] . " " . $med['unidad'] . "<br>";
                    if ($med['fecha_vencimiento']) {
                        $respuesta .= "• Vence: " . date('d/m/Y', strtotime($med['fecha_vencimiento'])) . "<br>";
                    }
                    $respuesta .= "<br>";
                }
            }

            if ($encontrados > 0) {
                $respuesta .= "<em>¿Necesitas más información sobre algún medicamento en particular?</em>";
                return $respuesta;
            }
        }

        return null;

    } catch (Exception $e) {
        return null;
    }
}

// Función para buscar animales en adopción
function buscarAnimalesAdopcion($pdo) {
    try {
        $sql = "SELECT a.*, af.foto_url 
                FROM animales a 
                LEFT JOIN animal_fotos af ON a.id_animal = af.id_animal AND af.es_principal = 1
                WHERE a.estado = 'adoptable' 
                ORDER BY a.fecha_creacion DESC 
                LIMIT 5";
        
        $stmt = $pdo->query($sql);
        $animales = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($animales)) {
            return "🐾 Actualmente no tenemos animales disponibles para adopción. ¡Pronto llegaran más!";
        }
        
        $respuesta = "🐕 <strong>¡Tenemos estos amigos esperando por un hogar!</strong><br><br>";
        
        foreach ($animales as $animal) {
            $respuesta .= "<strong>" . htmlspecialchars($animal['nombre'] ?: 'Sin nombre') . "</strong><br>";
            $respuesta .= "• Especie: " . ucfirst($animal['especie']) . "<br>";
            $respuesta .= "• Raza: " . htmlspecialchars($animal['raza'] ?: 'Sin raza definida') . "<br>";
            $respuesta .= "• Edad: " . $animal['edad_meses'] . " meses<br>";
            $respuesta .= "• Tamaño: " . ucfirst($animal['tamaño']) . "<br>";
            $respuesta .= "• Sexo: " . ($animal['sexo'] == 'macho' ? 'Macho' : 'Hembra') . "<br>";
            
            if (!empty($animal['foto_url'])) {
                $foto_url = "uploads/animales/" . $animal['foto_url'];
                if (file_exists($foto_url)) {
                    $respuesta .= "• <a href='$foto_url' target='_blank'>Ver foto</a><br>";
                }
            }
            
            $respuesta .= "<br>";
        }
        
        $respuesta .= "❤️ <em>¿Te gustaría visitarnos para conocerlos personalmente?</em>";
        return $respuesta;
        
    } catch (Exception $e) {
        return "🐾 Actualmente tenemos varios animales esperando adopción. ¡Ven a conocerlos!";
    }
}

// Función para buscar información general
function buscarInformacionGeneral($pregunta) {
    $pregunta_limpia = cleanText($pregunta);
    
    // Respuestas predefinidas
    $respuestas = [
        'horario' => [
            'keywords' => ['horario', 'hora', 'abierto', 'cerrado', 'atencion', 'atención', 'cuando abren'],
            'respuesta' => "🕒 <strong>Horarios de atención:</strong><br><br>
                          • Lunes a Viernes: 9:00 AM - 6:00 PM<br>
                          • Sábados: 9:00 AM - 2:00 PM<br>
                          • Domingos: Cerrado (solo emergencias)<br><br>
                          📞 <em>¿Necesitas información específica?</em>"
        ],
        'ubicacion' => [
            'keywords' => ['ubicacion', 'ubicación', 'direccion', 'dirección', 'donde', 'mapa', 'lugar'],
            'respuesta' => "📍 <strong>Nos encontramos en:</strong><br><br>
                          🏠 Calle Animal Feliz #123<br>
                          🌆 Ciudad, Estado<br>
                          🗺️ Cerca del Parque Central<br><br>
                          🚗 <em>¡Tenemos estacionamiento para visitantes!</em>"
        ],
        'donaciones' => [
            'keywords' => ['donar', 'donacion', 'donación', 'ayuda economica', 'colaborar', 'apoyar'],
            'respuesta' => "💰 <strong>¡Tu ayuda hace la diferencia!</strong><br><br>
                          Aceptamos:<br>
                          • 💵 <strong>Efectivo</strong> para gastos veterinarios<br>
                          • 🍖 <strong>Alimento</strong> para perros y gatos<br>
                          • 💊 <strong>Medicamentos</strong> veterinarios<br>
                          • 🧹 <strong>Productos de limpieza</strong><br>
                          • 🧸 <strong>Mantas y juguetes</strong><br><br>
                          👨‍💼 <em>Puedes traer donaciones en horario de atención</em>"
        ],
        'adopcion' => [
            'keywords' => ['adoptar', 'adopcion', 'adopción', 'como adoptar', 'requisitos', 'proceso'],
            'respuesta' => "🐶 <strong>Proceso de adopción:</strong><br><br>
                          1. Visita nuestro refugio<br>
                          2. Conoce a los animales<br>
                          3. Llena solicitud de adopción<br>
                          4. Entrevista y verificación<br>
                          5. Firma de contrato<br>
                          6. ¡Lleva a tu nuevo amigo a casa!<br><br>
                          📝 <em>Todos los animales están esterilizados y vacunados</em>"
        ]
    ];
    
    foreach ($respuestas as $categoria => $info) {
        foreach ($info['keywords'] as $keyword) {
            if (stripos($pregunta_limpia, $keyword) !== false) {
                return $info['respuesta'];
            }
        }
    }
    
    return null;
}

// Procesar pregunta si se recibió por POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $pregunta = trim($input['pregunta'] ?? '');
        
        if (empty($pregunta)) {
            throw new Exception('No se recibió ninguna pregunta');
        }
        
        // Limpiar pregunta
        $pregunta_limpia = cleanText($pregunta);
        
        // 1. Buscar medicamentos
        $respuesta = buscarMedicamentos($pdo, $pregunta);
        
        // 2. Buscar animales en adopción
        if (!$respuesta && preg_match('/(perro|gato|animal|mascota|adoptar|adopcion)/i', $pregunta)) {
            $respuesta = buscarAnimalesAdopcion($pdo);
        }
        
        // 3. Buscar información general
        if (!$respuesta) {
            $respuesta = buscarInformacionGeneral($pregunta);
        }
        
        // 4. Respuesta por defecto
        if (!$respuesta) {
            $respuesta = "🤔 <strong>Zorrito:</strong> No estoy seguro de entender completamente tu pregunta. <br><br>
                         Puedo ayudarte con información sobre:<br>
                         • 🐶 Animales en adopción<br>
                         • 💊 Medicamentos disponibles<br>
                         • 🏥 Jornadas de salud<br>
                         • 💰 Donaciones<br>
                         • 🕒 Horarios y ubicación<br><br>
                         <em>¿Podrías reformular tu pregunta?</em>";
        }
        
        echo json_encode([
            'success' => true,
            'respuesta' => $respuesta
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'respuesta' => '⚠️ Lo siento, hubo un error técnico. Por favor, intenta nuevamente.'
        ]);
    }
    
    exit();
}
?>