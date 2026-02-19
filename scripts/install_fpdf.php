<?php
// Script sencillo para descargar y extraer FPDF en lib/fpdf
set_time_limit(0);
$destDir = __DIR__ . '/../lib/fpdf';
if (is_dir($destDir) && file_exists($destDir . '/fpdf.php')) {
    echo "FPDF ya está instalado en: $destDir\n";
    exit;
}

$zipUrl = 'http://www.fpdf.org/en/dl.php?v=183';
$tmpZip = sys_get_temp_dir() . '/fpdf.zip';

echo "Intentando descargar FPDF desde: $zipUrl\n";

$ctx = stream_context_create(['http' => ['follow_location' => 1, 'timeout' => 30]]);
$data = @file_get_contents($zipUrl, false, $ctx);
if ($data === false) {
    echo "Error: no se pudo descargar FPDF automáticamente.\n";
    echo "Por favor descarga manualmente desde https://www.fpdf.org/ y coloca el contenido en lib/fpdf/\n";
    exit(1);
}

file_put_contents($tmpZip, $data);

if (!class_exists('ZipArchive')) {
    echo "ZipArchive no disponible. Extrae manualmente el ZIP en lib/fpdf/.\n";
    exit(1);
}

$zip = new ZipArchive();
if ($zip->open($tmpZip) === TRUE) {
    // Extraer solo los archivos necesarios dentro de lib/fpdf
    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
    $zip->extractTo($destDir);
    $zip->close();
    echo "FPDF descargado y extraído en: $destDir\n";
    @unlink($tmpZip);
    exit(0);
} else {
    echo "No se pudo abrir el ZIP descargado. Extrae manualmente en lib/fpdf/.\n";
    exit(1);
}

?>
