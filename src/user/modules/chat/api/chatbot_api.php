<?php
// src/user/modules/chatbot/chatbot_api.php
session_start();
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__DIR__, 5) . '/config/conexion.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Configurar límites
set_time_limit(30);
ini_set('memory_limit', '128M');

$response = ['success' => false, 'respuesta' => 'Error desconocido'];

try {
    // Verificar que la conexión PDO esté disponible
    if (!isset($pdo) || $pdo === null) {
        http_response_code(500);
        echo json_encode(['success' => false, 'respuesta' => '⚠️ Error de conexión con la base de datos. Por favor, contacta al administrador.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    // Verificar método
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }

    // Obtener datos del POST
    $input = json_decode(file_get_contents('php://input'), true);
    $pregunta = trim($input['pregunta'] ?? '');
    $usuario_id = $input['usuario_id'] ?? $_SESSION['usuario_id'] ?? null;
    
    if (empty($pregunta)) {
        throw new Exception('No se recibió ninguna pregunta');
    }

    // Limitar longitud
    if (strlen($pregunta) > 500) {
        $pregunta = substr($pregunta, 0, 497) . '...';
    }

    // ID de sesión
    $sesion_id = $_COOKIE['PHPSESSID'] ?? session_id();

    // Limpiar pregunta
    $pregunta_limpia = cleanText($pregunta);

    // 1. Buscar respuesta exacta
    $respuesta = buscarRespuestaExacta($pdo, $pregunta_limpia, $pregunta);
    
    // 2. Si no se encontró, buscar por palabras clave
    if (!$respuesta['encontrada']) {
        $respuesta = buscarPorPalabrasClave($pdo, $pregunta_limpia);
    }
    
    // 3. Si aún no, buscar información general de BD
    if (!$respuesta['encontrada']) {
        $respuesta = buscarInformacionGeneral($pdo, $pregunta_limpia);
    }
    
    // 4. Si aún no se encontró, respuesta por defecto
    if (!$respuesta['encontrada']) {
        $respuesta = [
            'texto' => '🤔 No estoy seguro de entender completamente tu pregunta. ¿Podrías reformularla? También puedes preguntarme sobre:<br><br>'
                      . '• 🐶 <strong>Adopciones:</strong> "¿Cómo adoptar un perro?"<br>'
                      . '• 🏥 <strong>Jornadas:</strong> "¿Cuándo es la próxima esterilización?"<br>'
                      . '• 💰 <strong>Donaciones:</strong> "¿Qué tipo de donaciones aceptan?"<br>'
                      . '• ℹ️ <strong>Información:</strong> "¿Cuáles son sus horarios?
                      
                      
                      estamos trabajando para mejorar nuestros servicios 
                      att:les desea un feliz dia 
                      "',
            'encontrada' => false,
            'confianza' => 0
        ];
        
        // Guardar pregunta no entendida
        guardarPreguntaNoEntendida($pdo, $sesion_id, $usuario_id, $pregunta, $pregunta_limpia);
    }

    // Guardar conversación
    guardarConversacion($pdo, $sesion_id, $usuario_id, $pregunta, $respuesta['texto'], $respuesta['encontrada']);

    $response = [
        'success' => true,
        'respuesta' => $respuesta['texto'],
        'confianza' => $respuesta['confianza'] ?? 100,
        'categoria' => $respuesta['categoria'] ?? null
    ];

} catch (Throwable $e) {
    $response = [
        'success' => false,
        'respuesta' => '⚠️ Lo siento, hubo un error técnico. Por favor, intenta nuevamente.'
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);

// ============================================================================
// FUNCIONES AUXILIARES
// ============================================================================

function cleanText($text) {
    $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
    $text = preg_replace('/\s+/', ' ', $text);
    return mb_strtolower($text, 'UTF-8');
}

function buscarRespuestaExacta($pdo, $pregunta_limpia, $pregunta_original) {
    $sql = "SELECT * FROM chatbot_preguntas WHERE activo = 1 ORDER BY prioridad DESC, veces_preguntada DESC";
    $stmt = $pdo->query($sql);
    $preguntasDB = $stmt->fetchAll();

    $mejorMatch = ['texto' => '', 'encontrada' => false, 'confianza' => 0, 'categoria' => null];
    
    foreach ($preguntasDB as $item) {
        // Comparar similitud
        similar_text($pregunta_limpia, mb_strtolower($item['pregunta'], 'UTF-8'), $porcentaje);
        
        // Si la pregunta es muy similar (> 85%)
        if ($porcentaje > 85) {
            // Incrementar contador
            $update = $pdo->prepare("UPDATE chatbot_preguntas SET veces_preguntada = veces_preguntada + 1 WHERE id_pregunta = ?");
            $update->execute([$item['id_pregunta']]);
            
            return [
                'texto' => formatResponse($item['respuesta'], $item['categoria']),
                'encontrada' => true,
                'confianza' => $porcentaje,
                'categoria' => $item['categoria']
            ];
        }
    }
    
    return $mejorMatch;
}

function buscarPorPalabrasClave($pdo, $pregunta) {
    $sql = "SELECT * FROM chatbot_preguntas WHERE activo = 1 ORDER BY prioridad DESC";
    $stmt = $pdo->query($sql);
    $preguntasDB = $stmt->fetchAll();

    $mejorMatch = ['texto' => '', 'encontrada' => false, 'confianza' => 0];
    
    foreach ($preguntasDB as $item) {
        // Verificar palabras clave
        if (!empty($item['palabras_clave'])) {
            $keywords = explode(',', $item['palabras_clave']);
            $coincidencias = 0;
            
            foreach ($keywords as $keyword) {
                $keyword = trim($keyword);
                if (!empty($keyword) && stripos($pregunta, $keyword) !== false) {
                    $coincidencias++;
                }
            }
            
            // Si hay al menos 2 coincidencias
            if ($coincidencias >= 2) {
                // Incrementar contador
                $update = $pdo->prepare("UPDATE chatbot_preguntas SET veces_preguntada = veces_preguntada + 1 WHERE id_pregunta = ?");
                $update->execute([$item['id_pregunta']]);
                
                return [
                    'texto' => formatResponse($item['respuesta'], $item['categoria']),
                    'encontrada' => true,
                    'confianza' => ($coincidencias / count($keywords)) * 100,
                    'categoria' => $item['categoria']
                ];
            }
        }
    }
    
    return $mejorMatch;
}

function buscarInformacionGeneral($pdo, $pregunta) {
    $respuesta = ['texto' => '', 'encontrada' => false, 'confianza' => 0];
    
    // Detectar categoría
    if (preg_match('/(perro|gato|animal|mascota|adoptar)/i', $pregunta)) {
        return buscarAnimales($pdo);
    }
    elseif (preg_match('/(jornada|esterilizacion|vacuna|cita|desparasitacion)/i', $pregunta)) {
        return buscarJornadas($pdo);
    }
    elseif (preg_match('/(donar|ayuda|colaborar|apoyar)/i', $pregunta)) {
        return buscarDonaciones();
    }
    elseif (preg_match('/(medicamento|tratamiento|droga|pastilla)/i', $pregunta)) {
        return buscarMedicamentos($pdo);
    }
    elseif (preg_match('/(horario|atencion|abierto|cerrado)/i', $pregunta)) {
        return getHorarios();
    }
    elseif (preg_match('/(ubicacion|direccion|donde|mapa)/i', $pregunta)) {
        return getUbicacion();
    }
    
    return $respuesta;
}

function buscarAnimales($pdo) {
    try {
        $sql = "SELECT COUNT(*) as total FROM animales WHERE estado IN ('adoptable', 'en_proceso')";
        $stmt = $pdo->query($sql);
        $data = $stmt->fetch();
        
        if ($data['total'] > 0) {
            return [
                'texto' => "🐾 ¡Excelente noticia! Actualmente tenemos <strong>{$data['total']} animales</strong> esperando por un hogar amoroso.<br><br>"
                          . "• 🐶 Tenemos perros de diferentes edades y tamaños<br>"
                          . "• 🐱 También tenemos gatos y otros animales<br>"
                          . "• 🏥 Todos están esterilizados, vacunados y desparasitados<br><br>"
                          . "💖 <em>¿Te gustaría visitarnos para conocerlos?</em>",
                'encontrada' => true,
                'confianza' => 90,
                'categoria' => 'animales'
            ];
        }
    } catch (Exception $e) {
        // Silenciar error
    }
    
    return ['texto' => '', 'encontrada' => false, 'confianza' => 0];
}

function buscarJornadas($pdo) {
    try {
        $sql = "SELECT tipo, fecha, ubicacion FROM jornadas 
                WHERE estado = 'programada' AND fecha >= CURDATE() 
                ORDER BY fecha ASC LIMIT 3";
        $stmt = $pdo->query($sql);
        $jornadas = $stmt->fetchAll();
        
        if (!empty($jornadas)) {
            $texto = "📅 <strong>Próximas jornadas programadas:</strong><br><br>";
            foreach ($jornadas as $j) {
                $tipo = ucfirst($j['tipo']);
                $fecha = date('d/m/Y', strtotime($j['fecha']));
                $ubicacion = $j['ubicacion'] ? "en {$j['ubicacion']}" : "";
                $texto .= "• {$tipo} el {$fecha} {$ubicacion}<br>";
            }
            $texto .= "<br>📝 <em>Las inscripciones son gratuitas. ¡Te esperamos!</em>";
            
            return [
                'texto' => $texto,
                'encontrada' => true,
                'confianza' => 85,
                'categoria' => 'jornadas'
            ];
        }
    } catch (Exception $e) {
        // Silenciar error
    }
    
    return [
        'texto' => "📅 Actualmente no tenemos jornadas programadas, pero pronto anunciaremos nuevas fechas.<br><br>"
                  . "📱 <em>Sigue nuestras redes sociales para estar informado.</em>",
        'encontrada' => true,
        'confianza' => 80,
        'categoria' => 'jornadas'
    ];
}

function buscarMedicamentos($pdo) {
    try {
        $sql = "SELECT tipo, COUNT(*) as total FROM inventario 
                WHERE estado = 'disponible' AND cantidad_actual > 0 
                GROUP BY tipo";
        $stmt = $pdo->query($sql);
        $inventario = $stmt->fetchAll();
        
        if (!empty($inventario)) {
            $texto = "💊 <strong>En nuestro inventario tenemos:</strong><br><br>";
            foreach ($inventario as $item) {
                $texto .= "• " . ucfirst($item['tipo']) . " ({$item['total']} tipos)<br>";
            }
            $texto .= "<br>❤️ <em>Agradecemos donaciones de medicamentos para seguir ayudando a más animales.</em>";
            
            return [
                'texto' => $texto,
                'encontrada' => true,
                'confianza' => 85,
                'categoria' => 'medicamentos'
            ];
        }
    } catch (Exception $e) {
        // Silenciar error
    }
    
    return [
        'texto' => "💊 Siempre necesitamos medicamentos como:<br>"
                  . "• Antiparasitarios<br>"
                  . "• Antibióticos<br>"
                  . "• Vitaminas<br>"
                  . "• Productos de higiene<br><br>"
                  . "❤️ <em>Cualquier donación es bienvenida.</em>",
        'encontrada' => true,
        'confianza' => 80,
        'categoria' => 'medicamentos'
    ];
}

function buscarDonaciones() {
    return [
        'texto' => "💰 <strong>¡Tu ayuda hace la diferencia!</strong><br><br>"
                  . "Aceptamos diferentes tipos de donaciones:<br><br>"
                  . "• 💵 <strong>Efectivo:</strong> Para gastos veterinarios<br>"
                  . "• 🍖 <strong>Alimentos:</strong> Balanceado para perros y gatos<br>"
                  . "• 💊 <strong>Medicamentos:</strong> Veterinarios<br>"
                  . "• 🧹 <strong>Materiales:</strong> Productos de limpieza<br>"
                  . "• 🧸 <strong>Otros:</strong> Mantas, juguetes, casas<br><br>"
                  . "👨‍💼 <em>Puedes traer tus donaciones en horario de atención.</em>",
        'encontrada' => true,
        'confianza' => 95,
        'categoria' => 'donaciones'
    ];
}

function getHorarios() {
    return [
        'texto' => "🕒 <strong>Horarios de atención:</strong><br><br>"
                  . "• Lunes a Viernes: 9:00 AM - 6:00 PM<br>"
                  . "• Sábados: 9:00 AM - 2:00 PM<br>"
                  . "• Domingos: Cerrado<br><br>"
                  . "📞 <em>Puedes contactarnos por teléfono durante estos horarios.</em>",
        'encontrada' => true,
        'confianza' => 100,
        'categoria' => 'informacion'
    ];
}

function getUbicacion() {
    return [
        'texto' => "📍 <strong>Estamos ubicados en:</strong><br><br>"
                  . "🏠 Calle Animal Feliz #123<br>"
                  . "🌆 Ciudad, Estado<br>"
                  . "🗺️ Cerca del Parque Central<br><br>"
                  . "🚗 <em>Tenemos estacionamiento disponible para visitantes.</em>",
        'encontrada' => true,
        'confianza' => 100,
        'categoria' => 'informacion'
    ];
}

function formatResponse($text, $categoria) {
    $icon = match($categoria) {
        'adopciones' => '🐶',
        'jornadas' => '🏥',
        'donaciones' => '💰',
        'animales' => '🐾',
        'medicamentos' => '💊',
        'salud' => '❤️',
        default => 'ℹ️'
    };
    
    return "{$icon} <strong>" . ucfirst($categoria) . ":</strong><br><br>{$text}";
}

function guardarPreguntaNoEntendida($pdo, $sesion_id, $usuario_id, $pregunta, $pregunta_limpia) {
    try {
        $sql = "INSERT INTO chatbot_preguntas_pendientes 
                (sesion_id, id_usuario, pregunta, categoria_sugerida) 
                VALUES (?, ?, ?, ?)";
        
        $categoria = detectarCategoria($pregunta_limpia);
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$sesion_id, $usuario_id, $pregunta, $categoria]);
    } catch (Exception $e) {
        // Silenciar error
    }
}

function guardarConversacion($pdo, $sesion_id, $usuario_id, $pregunta, $respuesta, $entendida) {
    try {
        // Limpiar respuesta para almacenar
        $respuesta_limpia = strip_tags($respuesta);
        $respuesta_limpia = str_replace(['🐶', '🏥', '💰', '🐾', '💊', '❤️', 'ℹ️', '📅', '📝', '📱', '💖', '🐱', '📍', '🗺️', '🚗', '🕒', '📞', '🏠', '🌆', '🍖', '🧹', '🧸', '👨‍💼', '👨‍⚕️', '🐰'], '', $respuesta_limpia);
        
        $sql = "INSERT INTO chatbot_conversaciones 
                (sesion_id, id_usuario, pregunta_usuario, respuesta_bot, entendida) 
                VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$sesion_id, $usuario_id, $pregunta, $respuesta_limpia, $entendida ? 1 : 0]);
    } catch (Exception $e) {
        // Silenciar error
    }
}

function detectarCategoria($pregunta) {
    $patterns = [
        'jornadas' => '/jornada|esterilizacion|vacuna|cita|desparasitacion/',
        'adopciones' => '/adoptar|perro|gato|animal|mascota/',
        'donaciones' => '/donar|ayuda|colaborar|apoyar/',
        'medicamentos' => '/medicamento|tratamiento|droga|pastilla/',
        'informacion' => '/horario|direccion|telefono|ubicacion/'
    ];
    
    foreach ($patterns as $categoria => $pattern) {
        if (preg_match($pattern, $pregunta)) {
            return $categoria;
        }
    }
    
    return 'general';
}
?>