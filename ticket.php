<?php
/**
 * File: ticket.php (Versión Definitiva con la funcionalidad de subida de comprobantes)
 * Muestra un ticket virtual único para una compra específica.
 */

// 1. Cargar dependencias de Composer y la configuración de la base de datos.
require 'vendor/autoload.php';
require_once 'config/database.php';

// Cargar las clases necesarias para la v4 de la biblioteca de QR.
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh;
use Endroid\QrCode\RoundBlockSizeMode\RoundBlockSizeModeMargin;
use Endroid\QrCode\Writer\PngWriter;

// 2. Obtener y validar el token de la URL.
$token = $_GET['token'] ?? '';
if (empty($token)) {
    die("Error: El enlace del ticket no es válido o está incompleto.");
}

// 3. Consultar la base de datos para obtener los detalles de la venta y la rifa.
try {
    // Se obtienen los nuevos campos de la tabla `raffles`.
    $sql = "SELECT 
                s.id as sale_id, s.client_name, s.status, s.payment_proof_path as initial_proof,
                r.name as raffle_name, r.allow_extra_proofs, r.max_extra_proofs
            FROM sales s
            JOIN raffles r ON s.raffle_id = r.id
            WHERE s.ticket_token = ?";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$token]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sale) {
        die("Lo sentimos, el ticket que buscas no existe o ha sido eliminado.");
    }

    // Obtener los números asociados a la venta.
    $stmt_numbers = $pdo->prepare("SELECT GROUP_CONCAT(number_value ORDER BY number_value ASC) FROM numbers WHERE sale_id = ?");
    $stmt_numbers->execute([$sale['sale_id']]);
    $numbers_str = $stmt_numbers->fetchColumn();
    $ticket_numbers = $numbers_str ? explode(',', $numbers_str) : [];
    
    // --- NUEVO: Obtener la lista de comprobantes adicionales y determinar el tipo ---
    $all_proofs = [];
    $image_extensions = ['jpg', 'jpeg', 'png', 'gif'];

    // Lógica para el comprobante inicial.
    if (!empty($sale['initial_proof'])) {
        $ext = strtolower(pathinfo($sale['initial_proof'], PATHINFO_EXTENSION));
        $all_proofs[] = [
            'file_path' => $sale['initial_proof'], 
            'label' => 'Comprobante Inicial',
            'type' => in_array($ext, $image_extensions) ? 'image' : 'pdf'
        ];
    }
    
    // Lógica para los comprobantes adicionales.
    $stmt_extra_proofs = $pdo->prepare("SELECT file_path, uploaded_at FROM payment_proofs WHERE sale_id = ? ORDER BY uploaded_at DESC");
    $stmt_extra_proofs->execute([$sale['sale_id']]);
    $extra_proofs = $stmt_extra_proofs->fetchAll(PDO::FETCH_ASSOC);

    foreach ($extra_proofs as $proof) {
        $ext = strtolower(pathinfo($proof['file_path'], PATHINFO_EXTENSION));
        $all_proofs[] = [
            'file_path' => $proof['file_path'], 
            'label' => 'Comprobante Adicional (' . date('d/m/Y H:i', strtotime($proof['uploaded_at'])) . ')',
            'type' => in_array($ext, $image_extensions) ? 'image' : 'pdf'
        ];
    }

    // Contar el total de comprobantes subidos para el control de límite.
    $total_proofs_count = count($all_proofs);

} catch (Exception $e) {
    die("Error al consultar la información del ticket. Por favor, intenta más tarde.");
}

// 4. Generar el Código QR.
$page_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

$result = Builder::create()
    ->writer(new PngWriter())
    ->data($page_url)
    ->encoding(new Encoding('UTF-8'))
    ->errorCorrectionLevel(new ErrorCorrectionLevelHigh())
    ->size(300)
    ->margin(10)
    ->roundBlockSizeMode(new RoundBlockSizeModeMargin())
    ->build();

$qr_code_data_uri = $result->getDataUri();

// 5. Determinar el texto y el color para el estado de la compra.
$status_text = '';
$status_class = '';
switch ($sale['status']) {
    case 'approved':
        $status_text = 'Aprobado';
        $status_class = 'bg-success';
        break;
    case 'rejected':
        $status_text = 'Rechazado';
        $status_class = 'bg-danger';
        break;
    default: // 'pending'
        $status_text = 'Pendiente de Aprobación';
        $status_class = 'bg-warning text-dark';
        break;
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Virtual - <?= htmlspecialchars($sale['raffle_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Estilos específicos para la página de ticket -->
    <style>
        body { background-color: #f0f2f5; }
        .ticket-card { max-width: 600px; margin: 2rem auto; border: none; border-radius: 0.75rem; }
        .ticket-header { background-color: #0d95fdff; color: white; border-top-left-radius: 0.75rem; border-top-right-radius: 0.75rem;}
        .qr-code-container { text-align: center; padding: 20px; }
        
        .ticket-number {
            background-color: #ffc107;
            color: #000;
            border: 1px solid #ff9800;
            cursor: default;
        }
        
        /* Anula la altura mínima del contenedor de números en el ticket */
        .ticket-card .number-grid {
            min-height: unset;
        }
        
        /* --- NUEVOS ESTILOS PARA LAS MINIATURAS --- */
        .proof-thumbnail {
            width: 50px;
            height: 50px;
            object-fit: cover; /* Asegura que la imagen cubra el espacio sin deformarse */
            border-radius: 0.25rem;
            border: 1px solid #dee2e6;
        }
    </style>
</head>
<body>
    <div class="container my-5">
        <div class="card shadow-lg ticket-card">
            <div class="card-header text-center ticket-header">
                <h4 class="my-2">Ticket Virtual</h4>
            </div>
            <div class="card-body p-4 p-md-5">
                <h3 class="card-title text-center">¡Gracias, <?= htmlspecialchars($sale['client_name']) ?>!</h3>
                <p class="text-center text-muted">Este es el resumen de tu participación en la rifa "<?= htmlspecialchars($sale['raffle_name']) ?>".</p>
                <hr>
                <div class="text-center my-4">
                    <h5>Estado de tu compra</h5>
                    <span class="badge rounded-pill fs-6 px-3 py-2 <?= $status_class ?>"><?= $status_text ?></span>
                </div>
                <div class="text-center my-4">
    <a href="image_generator.php?token=<?= htmlspecialchars($token) ?>" class="btn btn-lg btn-success">
        <i class="fa-solid fa-download me-2"></i>Descargar Ticket Visual
    </a>
</div>
                <h5 class="text-center">Tus Números</h5>
                
                <div class="number-grid p-3 bg-light rounded">
                    <?php if (empty($ticket_numbers)): ?>
                        <p class="text-muted text-center m-0">No hay números asociados a esta compra.</p>
                    <?php else: ?>
                        <?php foreach ($ticket_numbers as $number): ?>
                            <div class="number-box ticket-number"><?= htmlspecialchars($number) ?></div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <hr class="my-4">

                <!-- ========================================================== -->
                <!-- NUEVA SECCIÓN DE COMPROBANTES DE PAGO -->
                <!-- ========================================================== -->
                <div id="proofs-section">
                    <h5 class="text-center">Comprobantes de Pago</h5>
                    <ul id="proofs-list" class="list-group list-group-flush mb-3">
                        <!-- --- CAMBIO: Lógica para mostrar miniatura o ícono --- -->
                        <?php foreach ($all_proofs as $proof): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <?php if ($proof['type'] == 'image'): ?>
                                        <a href="<?= htmlspecialchars($proof['file_path']) ?>" target="_blank" class="me-3">
                                            <img src="<?= htmlspecialchars($proof['file_path']) ?>" class="proof-thumbnail" alt="Miniatura">
                                        </a>
                                    <?php else: ?>
                                        <div class="me-3"><i class="fa-solid fa-file-pdf fa-2x"></i></div>
                                    <?php endif; ?>
                                    <span><?= htmlspecialchars($proof['label']) ?></span>
                                </div>
                                <?php if ($proof['type'] == 'pdf'): ?>
                                    <a href="<?= htmlspecialchars($proof['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-danger">Ver PDF</a>
                                <?php else: ?>
                                    <a href="<?= htmlspecialchars($proof['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">Ver</a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <?php if ($sale['allow_extra_proofs'] == 1 && $total_proofs_count < $sale['max_extra_proofs']): ?>
                        <form id="upload-proof-form">
                            <div class="mb-3">
                                <label for="proof_file" class="form-label">Subir nuevo comprobante</label>
                                <input class="form-control" type="file" id="proof_file" name="proof_file" required>
                                <div class="form-text">Archivos permitidos: jpg, png, pdf. Máximo 5MB.</div>
                            </div>
                            <button type="submit" class="btn btn-success w-100">Subir Archivo</button>
                        </form>
                        <div id="upload-status" class="mt-3"></div>
                    <?php endif; ?>
                </div>
                <!-- ========================================================== -->
                <!-- FIN DE LA SECCIÓN DE COMPROBANTES -->
                <!-- ========================================================== -->

                <hr class="my-4">
                
                <div class="qr-code-container">
                    <h5 class="mb-3">Escanea para volver a ver tu ticket</h5>
                    <img src="<?= $qr_code_data_uri ?>" alt="Código QR de tu ticket">
                </div>
            </div>
            <div class="card-footer text-center text-muted">
                <small>Puedes guardar esta página o escanear el QR para consultarla cuando quieras.</small>
            </div>
        </div>
    </div>

    <!-- ========================================================== -->
    <!-- NUEVO SCRIPT PARA LA SUBIDA DE ARCHIVOS -->
    <!-- ========================================================== -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const uploadForm = document.getElementById('upload-proof-form');
        const uploadStatus = document.getElementById('upload-status');
        const token = '<?= htmlspecialchars($token) ?>';

        if (uploadForm) {
            uploadForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fileInput = document.getElementById('proof_file');
                if (fileInput.files.length === 0) {
                    uploadStatus.innerHTML = `<div class="alert alert-warning">Por favor, selecciona un archivo.</div>`;
                    return;
                }

                const formData = new FormData();
                formData.append('action', 'upload_extra_proof');
                formData.append('token', token);
                formData.append('proof_file', fileInput.files[0]);

                // Muestra un indicador de carga
                uploadStatus.innerHTML = `<div class="progress"><div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 100%"></div></div>`;

                try {
                    const response = await fetch('ajax.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        uploadStatus.innerHTML = `<div class="alert alert-success">¡Comprobante subido! Ha sido añadido a tu lista y está pendiente de revisión.</div>`;
                        // Recargar la página para ver el nuevo archivo en la lista
                        setTimeout(() => window.location.reload(), 2500);
                    } else {
                        uploadStatus.innerHTML = `<div class="alert alert-danger">${result.message}</div>`;
                    }
                } catch (error) {
                    uploadStatus.innerHTML = `<div class="alert alert-danger">Error de conexión.</div>`;
                }
            });
        }
    });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://kit.fontawesome.com/v_tu_fa_kit_code.js" crossorigin="anonymous"></script>
</body>
</html>
