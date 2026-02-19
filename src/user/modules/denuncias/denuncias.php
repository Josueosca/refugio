<?php
// src/user/modules/denuncias/denuncias.php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /proyecto-refugio/src/user/index.php?mensaje=Debes iniciar sesión');
    exit;
}

$root = dirname(__DIR__, 4);
require_once $root . '/config/conexion.php';

$error = '';
$mensaje_exito = '';
$codigo_seguimiento = '';

// Obtener tipos de denuncia
$tipos_denuncia = [];
try {
    $stmt = $pdo->query("SELECT * FROM tipo_denuncia ORDER BY nombre");
    $tipos_denuncia = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = 'Error al cargar tipos de denuncia: ' . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_usuario = $_SESSION['usuario_id'];
    $id_tipo = intval($_POST['tipo_denuncia'] ?? 0);
    $ubicacion = trim($_POST['ubicacion'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $urgencia = $_POST['urgencia'] ?? '';
    $especie = trim($_POST['especie_animal'] ?? '');
    $cantidad = intval($_POST['cantidad_animales'] ?? 1);
    $estado_animal = trim($_POST['estado_animal'] ?? '');
    $testigos = isset($_POST['testigos']) ? 1 : 0;
    $desc_testigos = trim($_POST['descripcion_testigos'] ?? '');
    $anonimo = isset($_POST['anonimo']) ? 1 : 0;

    $codigo_seguimiento = 'DEN-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

    // Validación de archivos en el servidor
    $allowed_ext = ['jpg','jpeg','png','gif','mp4','mov','webm'];
    $max_files = 5;
    $max_size = 5 * 1024 * 1024; // 5MB

    if (!empty($_FILES['fotos']['name'][0])) {
        // Filtrar nombres válidos
        $names = array_filter($_FILES['fotos']['name']);
        if (count($names) > $max_files) {
            $error = 'Máximo ' . $max_files . ' archivos permitidos.';
        } else {
            for ($i = 0; $i < count($_FILES['fotos']['name']); $i++) {
                if (empty($_FILES['fotos']['name'][$i])) continue;
                if ($_FILES['fotos']['error'][$i] !== UPLOAD_ERR_OK) {
                    $error = 'Error subiendo el archivo: ' . $_FILES['fotos']['name'][$i];
                    break;
                }
                if ($_FILES['fotos']['size'][$i] > $max_size) {
                    $error = 'El archivo "' . $_FILES['fotos']['name'][$i] . '" excede 5MB.';
                    break;
                }
                $ext = strtolower(pathinfo($_FILES['fotos']['name'][$i], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed_ext)) {
                    $error = 'Formato no permitido: ' . $ext . '. Extensiones permitidas: ' . implode(',', $allowed_ext);
                    break;
                }
            }
        }
    }

    if (empty($error)) {
        try {
            $pdo->beginTransaction();

            $sql = "INSERT INTO denuncias (
                id_reportante, id_tipo_denuncia, ubicacion, direccion,
                descripcion, urgencia, especie_animal, cantidad_animales,
                estado_animal, testigos, descripcion_testigos, anonimo,
                estado, codigo_seguimiento, fecha_reporte
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente', ?, NOW())";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $id_usuario, $id_tipo, $ubicacion, $direccion,
                $descripcion, $urgencia, $especie, $cantidad,
                $estado_animal, $testigos, $desc_testigos, $anonimo,
                $codigo_seguimiento
            ]);

            $id_denuncia = $pdo->lastInsertId();

            // Procesar archivos
            if (!empty($_FILES['fotos']['name'][0])) {
                $upload_dir = $root . '/public/uploads/denuncias/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

                for ($i = 0; $i < count($_FILES['fotos']['name']); $i++) {
                    if ($_FILES['fotos']['error'][$i] === UPLOAD_ERR_OK) {
                        $tmp = $_FILES['fotos']['tmp_name'][$i];
                        $original_name = $_FILES['fotos']['name'][$i];
                        $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

                        // Sanitizar nombre base
                        $base = pathinfo($original_name, PATHINFO_FILENAME);
                        $safe_base = preg_replace('/[^A-Za-z0-9_-]/', '_', $base);
                        $nombre_archivo = $codigo_seguimiento . '_' . $safe_base . '_' . uniqid() . '.' . $extension;
                        $destino = $upload_dir . $nombre_archivo;

                        if (move_uploaded_file($tmp, $destino)) {
                            // Insertar registro
                            $stmtf = $pdo->prepare("INSERT INTO denuncia_fotos (id_denuncia, foto_url) VALUES (?, ?)");
                            $stmtf->execute([$id_denuncia, $nombre_archivo]);

                            // Si es imagen, generar miniatura
                            $img_exts = ['jpg','jpeg','png','gif'];
                            if (in_array($extension, $img_exts)) {
                                $thumb_dir = $upload_dir . 'thumbs/';
                                if (!is_dir($thumb_dir)) @mkdir($thumb_dir, 0755, true);
                                $src = $destino;
                                $thumb_path = $thumb_dir . $nombre_archivo;

                                // Crear miniatura (mantener proporción, max 320x240)
                                try {
                                    $size = getimagesize($src);
                                    if ($size !== false) {
                                        list($w, $h) = $size;
                                        $max_w = 320; $max_h = 240;
                                        $ratio = min($max_w / $w, $max_h / $h, 1);
                                        $tw = (int)($w * $ratio);
                                        $th = (int)($h * $ratio);

                                        switch ($extension) {
                                            case 'jpg': case 'jpeg':
                                                $img = imagecreatefromjpeg($src);
                                                break;
                                            case 'png':
                                                $img = imagecreatefrompng($src);
                                                break;
                                            case 'gif':
                                                $img = imagecreatefromgif($src);
                                                break;
                                            default:
                                                $img = null;
                                        }

                                        if ($img) {
                                            $thumb = imagecreatetruecolor($tw, $th);
                                            // conservar transparencia para png/gif
                                            if (in_array($extension, ['png','gif'])) {
                                                imagecolortransparent($thumb, imagecolorallocatealpha($thumb, 0, 0, 0, 127));
                                                imagealphablending($thumb, false);
                                                imagesavealpha($thumb, true);
                                            }
                                            imagecopyresampled($thumb, $img, 0,0,0,0, $tw, $th, $w, $h);
                                            switch ($extension) {
                                                case 'jpg': case 'jpeg': imagejpeg($thumb, $thumb_path, 85); break;
                                                case 'png': imagepng($thumb, $thumb_path); break;
                                                case 'gif': imagegif($thumb, $thumb_path); break;
                                            }
                                            imagedestroy($img);
                                            imagedestroy($thumb);
                                        }
                                    }
                                } catch (Exception $e) {
                                    // no bloquear el flujo si falla la miniatura
                                }
                            }
                        }
                    }
                }
            }

            $pdo->commit();
            // Actualizar contador de denuncias en sesión
            if (isset($_SESSION['mis_denuncias'])) {
                $_SESSION['mis_denuncias'] = intval($_SESSION['mis_denuncias']) + 1;
            } else {
                $_SESSION['mis_denuncias'] = 1;
            }

            // Insertar notificación para admin (respetando anonimato)
            try {
                // Obtener datos del usuario si no es anónimo
                $reportante_info = '';
                if (empty($anonimo)) {
                    $suser = $pdo->prepare("SELECT nombre, apellido FROM usuarios WHERE id_usuario = ? LIMIT 1");
                    $suser->execute([$id_usuario]);
                    $urow = $suser->fetch(PDO::FETCH_ASSOC);
                    if ($urow) {
                        $reportante_info = "Reportada por: " . ($urow['nombre'] ?? '') . ' ' . ($urow['apellido'] ?? '') . " (ID: $id_usuario). ";
                    } else {
                        $reportante_info = "Reportante ID: $id_usuario. ";
                    }
                } else {
                    $reportante_info = "Reportada como anónima. ";
                }

                $mensaje_admin = "Nueva denuncia: $codigo_seguimiento. Urgencia: $urgencia. " . $reportante_info . "Ubicación: $ubicacion";
                // Intentar insertar con tipo 'denuncia' (si la tabla lo permite)
                $ins = $pdo->prepare("INSERT INTO notificaciones (tipo, tipo_id, mensaje, destino_usuario, leido) VALUES ('denuncia', ?, ?, 'admin', 0)");
                $ins->execute([$id_denuncia, $mensaje_admin]);
            } catch (Exception $e) {
                error_log('Error creando notificación admin denuncia (intento principal): ' . $e->getMessage());
                // Fallback: si la tabla no permite el tipo 'denuncia' (enum restricto), insertar como 'sistema' incluyendo el id en el mensaje
                try {
                    $fallback_msg = "DENUNCIA_ID:$id_denuncia | " . $mensaje_admin;
                    $ins2 = $pdo->prepare("INSERT INTO notificaciones (tipo, tipo_id, mensaje, destino_usuario, leido) VALUES ('sistema', NULL, ?, 'admin', 0)");
                    $ins2->execute([$fallback_msg]);
                } catch (Exception $e2) {
                    error_log('Error fallback notificación admin denuncia: ' . $e2->getMessage());
                }
            }

            // Guardar mensaje en sesión y redirigir al listado
            $_SESSION['mensaje_denuncia'] = "Denuncia registrada exitosamente. Tu código de seguimiento es: <strong>$codigo_seguimiento</strong>";
            header('Location: mis_denuncias.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Error al registrar denuncia: ' . $e->getMessage();
        }
    }
}
?>

<!doctype html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Reportar Denuncia - Usuario</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/estilos.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/sidebar.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/header.css">
   <link rel="stylesheet" href="/proyecto-refugio/src/user/modules/denuncias/css/denuncias.css">
</head>
<body class="h-full">
    <?php $sidebarPath = __DIR__ . '/../../includes/sidebar_user.php'; if (file_exists($sidebarPath)) include $sidebarPath; ?>
    <?php $headerPath = __DIR__ . '/../../includes/header_user.php'; if (file_exists($headerPath)) include $headerPath; ?>

    <main class="main-content">
        <div class="denuncias-container">
            
            <?php if (!empty($error)): ?>
                <div class="mensaje-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="denuncia-header">
                <h1><i class="fas fa-exclamation-triangle"></i> Reportar Denuncia</h1>
                <p>Completa el formulario para reportar un caso de maltrato animal. Los campos marcados con * son obligatorios.</p>
            </div>

            <div class="form-container">
                <form method="POST" enctype="multipart/form-data">
                    
                    <!-- Información básica de la denuncia -->
                    <div class="form-grupo">
                        <h3><i class="fas fa-info-circle"></i> Información básica</h3>
                        
                        <div class="form-grid">
                            <div>
                                <label class="required">Tipo de denuncia</label>
                                <select class="form-select" name="tipo_denuncia" required>
                                    <option value="">Selecciona...</option>
                                    <?php foreach ($tipos_denuncia as $t): ?>
                                        <option value="<?php echo $t['id_tipo']; ?>"><?php echo htmlspecialchars($t['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label class="required">Urgencia</label>
                                <div class="urgencia-options">
                                    <div class="urgencia-option urgencia-baja">
                                        <input type="radio" name="urgencia" value="baja" id="baja" checked>
                                        <label class="urgencia-label" for="baja">
                                            <i class="fas fa-check-circle"></i> Baja
                                        </label>
                                    </div>
                                    <div class="urgencia-option urgencia-media">
                                        <input type="radio" name="urgencia" value="media" id="media">
                                        <label class="urgencia-label" for="media">
                                            <i class="fas fa-exclamation-circle"></i> Media
                                        </label>
                                    </div>
                                    <div class="urgencia-option urgencia-alta">
                                        <input type="radio" name="urgencia" value="alta" id="alta">
                                        <label class="urgencia-label" for="alta">
                                            <i class="fas fa-exclamation-triangle"></i> Alta
                                        </label>
                                    </div>
                                    <div class="urgencia-option urgencia-emergencia">
                                        <input type="radio" name="urgencia" value="emergencia" id="emergencia">
                                        <label class="urgencia-label" for="emergencia">
                                            <i class="fas fa-skull-crossbones"></i> Emergencia
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Ubicación y dirección -->
                    <div class="form-grupo">
                        <h3><i class="fas fa-map-marker-alt"></i> Ubicación</h3>
                        
                        <div class="form-grid">
                            <div>
                                <label class="required">Ubicación (zona, barrio, referencia)</label>
                                <input type="text" class="form-input" name="ubicacion" required placeholder="Ej: Parque Central, Zona Norte">
                            </div>
                            
                            <div>
                                <label class="required">Dirección exacta</label>
                                <textarea class="form-textarea" name="direccion" required rows="3" placeholder="Calle, número, entre calles..."></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Información del animal -->
                    <div class="form-grupo">
                        <h3><i class="fas fa-paw"></i> Información del animal</h3>
                        
                        <div class="form-grid">
                            <div>
                                <label>Especie del animal</label>
                                <input type="text" class="form-input" name="especie_animal" placeholder="Ej: Perro, Gato, Caballo">
                            </div>
                            
                            <div>
                                <label>Cantidad de animales</label>
                                <input type="number" class="form-input" name="cantidad_animales" min="1" value="1">
                            </div>
                            
                            <div>
                                <label>Estado del animal</label>
                                <input type="text" class="form-input" name="estado_animal" placeholder="Ej: Herido, Desnutrido, Encerrado">
                            </div>
                        </div>
                    </div>

                    <!-- Descripción detallada -->
                    <div class="form-grupo">
                        <h3><i class="fas fa-align-left"></i> Descripción detallada</h3>
                        <label class="required">Describe lo que sucede</label>
                        <textarea class="form-textarea" name="descripcion" required rows="5" placeholder="Describe con detalle la situación, cómo es el animal, qué tipo de maltrato está sufriendo, etc."></textarea>
                    </div>

                    <!-- Testigos -->
                    <div class="form-grupo">
                        <h3><i class="fas fa-users"></i> Testigos</h3>
                        
                        <div class="checkbox-grupo">
                            <input type="checkbox" name="testigos" id="testigos">
                            <label for="testigos">¿Hay testigos del hecho?</label>
                        </div>
                        
                        <label>Descripción de testigos (opcional)</label>
                        <textarea class="form-textarea" name="descripcion_testigos" rows="3" placeholder="Describe los testigos si los hay (apariencia, edad, etc.)"></textarea>
                    </div>

                    <!-- Evidencia fotográfica/video -->
                    <div class="form-grupo">
                        <h3><i class="fas fa-camera"></i> Evidencia</h3>
                        <label class="required">Fotos / evidencia (máx 5 archivos, 5MB cada uno)</label>
                        
                        <div class="file-upload" onclick="document.getElementById('fileInput').click()">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <h4>Arrastra o haz clic para subir archivos</h4>
                            <p>Sube fotos o videos como evidencia. Formatos permitidos: JPG, PNG, GIF, MP4, MOV, WEBM</p>
                        </div>
                        
                        <input type="file" id="fileInput" name="fotos[]" multiple accept="image/*,video/*" style="display: none;" onchange="mostrarPrevisualizacion()">
                        
                        <div id="filePreview" class="file-preview">
                            <!-- Aquí se mostrarán las previsualizaciones -->
                        </div>
                    </div>

                    <!-- Privacidad -->
                    <div class="form-grupo">
                        <h3><i class="fas fa-user-secret"></i> Privacidad</h3>
                        <div class="checkbox-grupo">
                            <input type="checkbox" name="anonimo" id="anonimo">
                            <label for="anonimo">Reportar como anónimo (tu nombre no aparecerá en la denuncia)</label>
                        </div>
                    </div>

                    <!-- Botones del formulario -->
                    <div class="form-botones">
                        <button type="reset" class="btn-denuncia btn-denuncia-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="submit" class="btn-denuncia btn-denuncia-primary">
                            <i class="fas fa-paper-plane"></i> Enviar Denuncia
                        </button>
                    </div>

                </form>
            </div>

            <div class="denuncia-footer">
                <p><i class="fas fa-shield-alt"></i> Tu denuncia será revisada por nuestro equipo de protección animal.</p>
                <p><i class="fas fa-lock"></i> Toda la información que proporciones es confidencial y será utilizada únicamente para atender el caso.</p>
            </div>

        </div>
    </main>

    <script>
        function mostrarPrevisualizacion() {
            const input = document.getElementById('fileInput');
            const preview = document.getElementById('filePreview');
            preview.innerHTML = '';
            
            if (input.files.length > 5) {
                alert('Máximo 5 archivos permitidos');
                input.value = '';
                return;
            }
            
            for (let i = 0; i < input.files.length; i++) {
                const file = input.files[i];
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const previewItem = document.createElement('div');
                    previewItem.className = 'file-preview-item';
                    
                    if (file.type.startsWith('image/')) {
                        previewItem.innerHTML = `
                            <img src="${e.target.result}" alt="${file.name}">
                            <button type="button" class="remove-file" onclick="eliminarArchivo(${i})">
                                <i class="fas fa-times"></i>
                            </button>
                        `;
                    } else if (file.type.startsWith('video/')) {
                        previewItem.innerHTML = `
                            <div style="background:#333;color:white;height:100%;display:flex;align-items:center;justify-content:center;">
                                <i class="fas fa-video" style="font-size:2rem;"></i>
                            </div>
                            <button type="button" class="remove-file" onclick="eliminarArchivo(${i})">
                                <i class="fas fa-times"></i>
                            </button>
                            <div style="position:absolute;bottom:5px;left:5px;right:5px;background:rgba(0,0,0,0.7);color:white;padding:2px 5px;font-size:0.7rem;border-radius:3px;">
                                ${file.name}
                            </div>
                        `;
                    }
                    
                    preview.appendChild(previewItem);
                };
                
                reader.readAsDataURL(file);
            }
        }
        
        function eliminarArchivo(index) {
            const input = document.getElementById('fileInput');
            const dt = new DataTransfer();
            
            for (let i = 0; i < input.files.length; i++) {
                if (i !== index) {
                    dt.items.add(input.files[i]);
                }
            }
            
            input.files = dt.files;
            mostrarPrevisualizacion();
        }
    </script>
</body>
</html>