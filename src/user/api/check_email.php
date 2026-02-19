<?php
// API para verificar si un email ya existe (exceptuando al usuario actual) - usuario
header('Content-Type: application/json; charset=utf-8');
session_start();

// Conexión
require_once __DIR__ . '/../../../config/conexion.php';

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

$email = trim($data['email'] ?? '');
$userId = $data['user_id'] ?? null;

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['exists' => false, 'error' => 'Email inválido']);
    exit;
}

try {
    if (!$pdo) {
        throw new Exception('No hay conexión a la base de datos');
    }

    $sql = 'SELECT id_usuario FROM usuarios WHERE email = ?';
    $params = [$email];

    if (!empty($userId)) {
        $sql .= ' AND id_usuario != ?';
        $params[] = $userId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $exists = (bool) $stmt->fetchColumn();

    echo json_encode(['exists' => $exists]);
    exit;
} catch (Exception $e) {
    echo json_encode(['exists' => false, 'error' => $e->getMessage()]);
    exit;
}

?>
