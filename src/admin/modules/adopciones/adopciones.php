<?php
// src/admin/modules/adopciones/adopciones.php
session_start();
if (!isset($_SESSION['usuario_id']) || (($_SESSION['usuario_rol'] ?? $_SESSION['rol'] ?? '') !== 'admin')) {
    header('Location: /proyecto-refugio/src/admin/index.php');
    exit;
}
$root = dirname(__DIR__, 4);
require_once $root . '/config/conexion.php';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Solicitudes de Adopción</title>
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/css/estilos.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/admin/modules/adopciones/css/estilos.css">
</head>
<body>

    <link rel="stylesheet" href="../../css/footer.css">
    <link rel="stylesheet" href="../../css/sidebar.css">
    <link rel="stylesheet" href="../../css/header.css">
    <link rel="stylesheet" href="../../css/estilos.css">
    <?php include dirname(__DIR__) . '/../includes/sidebar.php'; ?>
    <?php include dirname(__DIR__) . '/../includes/header.php'; ?>

<main class="main-content" style="padding:20px">
    <div class="adopciones-container">
    <div class="page-title"><h1>Solicitudes de adopción pendientes</h1></div>
    <div class="card">
    <div class="table-responsive">
    <table class="adopciones-table">
        <thead>
            <tr><th>ID</th><th>Animal</th><th>Solicitante</th><th>Fecha</th><th>Observaciones</th><th>Acciones</th></tr>
        </thead>
        <tbody>
    <?php
    try {
        $s = $pdo->prepare("SELECT a.*, u.nombre AS solicitante_nombre, u.apellido AS solicitante_apellido, an.nombre AS animal_nombre FROM adopciones a LEFT JOIN usuarios u ON a.id_adoptante = u.id_usuario LEFT JOIN animales an ON a.id_animal = an.id_animal WHERE a.estado IN ('solicitada','entrevista') ORDER BY a.fecha_solicitud DESC");
        $s->execute();
        $rows = $s->fetchAll();
    } catch (Exception $e) {
        $rows = [];
    }
    if (empty($rows)) {
        echo '<p>No hay solicitudes pendientes.</p>';
    } else {
        foreach($rows as $r) {
            $read = ($r['estado'] === 'aprobada' || $r['estado'] === 'rechazada') ? '1' : '0';
            $id = intval($r['id_adopcion']);
            $animal = htmlspecialchars($r['animal_nombre'] ?? $r['id_animal']);
            $solicitante = htmlspecialchars($r['solicitante_nombre'] . ' ' . ($r['solicitante_apellido'] ?? ''));
            $fecha = htmlspecialchars($r['fecha_solicitud']);
            $obs = htmlspecialchars($r['observaciones']);
            echo '<tr data-id="'.$id.'" data-animal="'.htmlspecialchars($r['animal_nombre'] ?? $r['id_animal']).'" data-solicitante="'.htmlspecialchars($r['solicitante_nombre'] . ' ' . ($r['solicitante_apellido'] ?? '')).'" data-fecha="'.$fecha.'" data-observaciones="'.rawurlencode($obs).'" data-read="'.$read.'">';
            echo '<td>'.$id.'</td>';
            echo '<td>'.$animal.'</td>';
            echo '<td>'.$solicitante.'</td>';
            echo '<td>'.$fecha.'</td>';
            echo '<td>'.nl2br(htmlspecialchars($r['observaciones'])).'</td>';
            echo '<td class="actions">';
            echo '<button class="btn-view" data-id="'.$id.'">Ver</button>';
            echo '<button class="btn-handle-adopcion" data-id="'.$id.'" data-accion="aprobar">Aprobar</button>';
            echo '<button class="btn-handle-adopcion" data-id="'.$id.'" data-accion="rechazar">Rechazar</button>';
            echo '</td>';
            echo '</tr>';
        }
    }
        ?>
        </tbody>
    </table>
    </div>
    </div>
    </div>
</main>

<!-- Modal -->
<div class="modal-overlay" id="modalOverlay">
    <div class="modal-card" role="dialog" aria-modal="true">
        <div class="modal-header">
            <div class="modal-title">Detalles de la solicitud</div>
            <button class="close-btn" id="modalClose">✕</button>
        </div>
        <div class="modal-body">
            <div class="modal-left">
                <p><strong>Animal:</strong> <span id="m-animal"></span></p>
                <p><strong>Solicitante:</strong> <span id="m-solicitante"></span></p>
                <p><strong>Fecha:</strong> <span id="m-fecha"></span></p>
                <p><strong>Observaciones:</strong></p>
                <p id="m-observaciones" style="white-space:pre-wrap;color:#111827"></p>
            </div>
            <div class="modal-right">
                <p style="font-weight:600">Acciones</p>
                <div style="margin-top:12px">
                    <button class="btn-handle-adopcion btn-approve" id="m-approve">Aprobar</button>
                    <button class="btn-handle-adopcion btn-reject" id="m-reject">Rechazar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Modal and row click handler
document.addEventListener('DOMContentLoaded', function(){
        const overlay = document.getElementById('modalOverlay');
        const closeBtn = document.getElementById('modalClose');
        const mAnimal = document.getElementById('m-animal');
        const mSolicitante = document.getElementById('m-solicitante');
        const mFecha = document.getElementById('m-fecha');
        const mObs = document.getElementById('m-observaciones');
        const mApprove = document.getElementById('m-approve');
        const mReject = document.getElementById('m-reject');
        let currentId = null;

        function openModal(data){
                currentId = data.id;
                mAnimal.textContent = data.animal;
                mSolicitante.textContent = data.solicitante;
                mFecha.textContent = data.fecha;
                mObs.textContent = data.observaciones || '';
                // set action attrs
                mApprove.setAttribute('data-id', data.id); mApprove.setAttribute('data-accion','aprobar');
                mReject.setAttribute('data-id', data.id); mReject.setAttribute('data-accion','rechazar');
                overlay.style.display = 'flex';
        }
        function closeModal(){ overlay.style.display = 'none'; }

        closeBtn.addEventListener('click', closeModal);
        overlay.addEventListener('click', function(e){ if (e.target === overlay) closeModal(); });

        // Row click (except when clicking buttons)
        document.querySelectorAll('table.adopciones-table tbody tr[data-id]').forEach(function(tr){
                tr.addEventListener('click', function(e){
                        if (e.target.closest('.btn-handle-adopcion') || e.target.closest('.btn-view')) return;
                        const data = {
                                id: tr.getAttribute('data-id'),
                                animal: tr.getAttribute('data-animal'),
                                solicitante: tr.getAttribute('data-solicitante'),
                                fecha: tr.getAttribute('data-fecha'),
                                observaciones: decodeURIComponent(tr.getAttribute('data-observaciones') || '')
                        };
                        openModal(data);
                });
        });

        // View button
        document.querySelectorAll('.btn-view').forEach(function(b){
                b.addEventListener('click', function(e){ e.preventDefault(); e.stopPropagation(); var id = b.getAttribute('data-id'); var tr = document.querySelector('tr[data-id="'+id+'"]'); if (!tr) return; const data = { id: id, animal: tr.getAttribute('data-animal'), solicitante: tr.getAttribute('data-solicitante'), fecha: tr.getAttribute('data-fecha'), observaciones: decodeURIComponent(tr.getAttribute('data-observaciones') || '') }; openModal(data); });
        });

        // Delegation for approve/reject in modal and table buttons (uses existing endpoint)
        document.addEventListener('click', function(e){
                var btn = e.target.closest && e.target.closest('.btn-handle-adopcion');
                if (!btn) return;
                e.preventDefault();
                var id = btn.getAttribute('data-id');
                var accion = btn.getAttribute('data-accion');
                if (!id || !accion) return;
                // Si la acción es rechazar, pedir motivo (permite cancelar)
                var razon = '';
                if (accion === 'rechazar') {
                    razon = prompt('Ingrese motivo de rechazo (opcional):');
                    if (razon === null) return; // usuario canceló
                } else {
                    if (!confirm('¿Confirmar ' + accion + ' adopción #' + id + '?')) return;
                }
                var form = new URLSearchParams(); form.append('id_adopcion', id); form.append('accion', accion); if (razon) form.append('razon', razon);
                fetch('/proyecto-refugio/src/admin/api/handle_adopcion.php', { method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body: form.toString() })
                .then(r=>r.json()).then(function(data){ if (data && data.success){ // remove row
                                var row = document.querySelector('tr[data-id="'+id+'"]'); if (row) row.remove(); closeModal(); alert('Acción realizada correctamente'); } else { alert('Error: ' + (data.message || 'no se pudo procesar')); } }).catch(function(err){ console.error(err); alert('Error en la petición'); });
        });
});
</script>
</body>
</html>
