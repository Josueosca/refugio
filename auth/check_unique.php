<?php
// check_unique.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/includes/funciones.php';

header('Content-Type: application/json; charset=utf-8');

$type = $_GET['type'] ?? '';
$value = $_GET['value'] ?? '';

if (!$type || !$value) {
    echo json_encode(['ok' => false, 'error' => 'Parámetros inválidos']);
    exit;
}

// Normalizar
$value = trim($value);

if ($type === 'email') {
    // opcional: validar formato mínimo
    if (strpos($value, '@') === false) {
        echo json_encode(['ok' => true, 'exists' => false]);
        exit;
    }

    $exists = emailExiste($value, $mysqli);
    echo json_encode(['ok' => true, 'exists' => $exists]);
    exit;
}

if ($type === 'id') {
    // solo números
    $val = preg_replace('/\D/', '', $value);
    if ($val === '') {
        echo json_encode(['ok' => false, 'error' => 'Documento inválido']);
        exit;
    }
    if (mb_strlen($val) < 7 || mb_strlen($val) > 9) {
        echo json_encode(['ok' => false, 'error' => 'La cédula debe tener entre 7 y 9 dígitos']);
        exit;
    }
    $exists = cedulaExiste($val, $mysqli);
    echo json_encode(['ok' => true, 'exists' => $exists]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Tipo no soportado']);
