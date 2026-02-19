<?php
// config/config.php


// Incluir TU conexión
require_once 'conexion.php';

// Protecciones globales: evitar edición de footers desde la app
if (!defined('FOOTER_PROTECTED')) {
    define('FOOTER_PROTECTED', true);
}
require_once __DIR__ . '/proteger_archivos.php';

// Configuración de rutas
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . '/login/';

// Directorio para fotos de perfil
$upload_dir = __DIR__ . '/../assets/uploads/perfil/';

// Crear directorio si no existe
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}
?>