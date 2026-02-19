<?php
// config/proteger_archivos.php
// Helper ligero para proteger archivos sensibles (ej. footers) en runtime.

$PROTECTED_FILES = [
    'src/admin/includes/footer.php',
    'src/user/includes/footer_user.php',
    'public/footer.html',
];

function normalize_path($p) {
    $p = str_replace('\\', '/', $p);
    return rtrim($p, '/');
}

function is_protected_file($path) {
    global $PROTECTED_FILES;
    $root = dirname(__DIR__); // proyecto root
    $real = realpath($path) ?: normalize_path($path);
    $real = normalize_path($real);
    foreach ($PROTECTED_FILES as $pf) {
        $candidate = realpath($root . '/' . $pf) ?: normalize_path($root . '/' . $pf);
        $candidate = normalize_path($candidate);
        if ($candidate === $real) return true;
    }
    return false;
}

function ensure_not_protected_or_die($path) {
    if (defined('FOOTER_PROTECTED') && FOOTER_PROTECTED) {
        if (is_protected_file($path)) {
            http_response_code(403);
            echo 'Acción prohibida: archivo protegido.';
            exit;
        }
    }
}

// Wrapper recomendado para escribir archivos desde la app.
function safe_file_put_contents($path, $data, $flags = 0) {
    ensure_not_protected_or_die($path);
    return file_put_contents($path, $data, $flags);
}

// Uso: antes de cualquier write directo, llamar a ensure_not_protected_or_die($ruta);

?>