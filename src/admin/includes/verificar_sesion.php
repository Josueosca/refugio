<?php
// validate_session_auto.php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Si NO está logueado → login
if (!isset($_SESSION['usuario_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'] ?? '/';
    header("Location: /proyecto-refugio/auth/login.php");
    exit();
}

// Si YA está logueado, redirigir según su rol
$rol = $_SESSION['usuario_rol'] ?? 'publico';

if ($rol === 'admin') {
    // Si ya está en área admin, dejarlo
    if (strpos($_SERVER['REQUEST_URI'], '/admin/') === false) {
        header("Location: /proyecto-refugio/src/admin");
        exit();
    }
} else {
    // Si es usuario normal y está tratando de entrar a admin, redirigir
    if (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) {
        header("Location: /proyecto-refugio/user/");
        exit();
    }
}

// Prevenir caching
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
?>