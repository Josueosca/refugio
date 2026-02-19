<?php
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();

$root = dirname(__DIR__, 3);
$images_dir = $root . '/src/admin/uploads/calendarios';
$web_base = '/proyecto-refugio/src/admin/uploads/calendarios';

$out = [];
if (is_dir($images_dir)) {
    $files = scandir($images_dir);
    foreach ($files as $f) {
        if ($f === '.' || $f === '..') continue;
        $path = $images_dir . DIRECTORY_SEPARATOR . $f;
        if (is_file($path)) {
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
                $out[] = [
                    'file' => $f,
                    'url' => $web_base . '/' . rawurlencode($f)
                ];
            }
        }
    }
}

echo json_encode($out);

?>
