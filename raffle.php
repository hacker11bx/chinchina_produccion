<?php
// ==================================================================
// TU CÓDIGO PHP ORIGINAL - INTACTO
// ==================================================================
require_once 'config/database.php';

$raffle_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$raffle_id) {
    $raffle_id = 1; // ID por defecto si no se especifica
}

$stmt = $pdo->prepare("SELECT * FROM raffles WHERE id = ? AND status = 'active'");
$stmt->execute([$raffle_id]);
$raffle = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$raffle) {
    die("Esta rifa no se encuentra disponible.");
}

$raffle_name = $raffle['name'];
$raffle_description = $raffle['description'];
$min_purchase_text = $raffle['min_purchase'] > 1 ? 'Mínimo de compra: ' . $raffle['min_purchase'] . ' boletos.' : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>chinchina - <?= htmlspecialchars($raffle_name) ?></title>

    <!-- Assets de tu aplicación funcional (Bootstrap, Fonts, FontAwesome) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>

    <!-- ================================================================== -->
    <!-- ESTILO PROPIO DE TU APLICACIÓN DE RIFA (RESPETADO)               -->
    <!-- Esta línea carga los estilos para la cuadrícula, botones, etc.     -->
    <!-- ================================================================== -->
    <link rel="stylesheet" href="assets/css/style.css">

    <!-- ================================================================== -->
    <!-- ESTILOS ÚNICAMENTE PARA EL DISEÑO EXTERNO (Header, Hero, Footer)  -->
    <!-- ================================================================== -->
    <style>
        /* Estilos específicos para el marco de la página */
        body {
          /* Se mantiene el Poppins de tu app, pero se puede añadir Arial como fallback */
          font-family: 'Poppins', 'Arial', sans-serif;
        }
        header.page-header { /* Clase específica para evitar conflictos */
          background: #111827;
        }
        header.page-header .navbar-brand,
        header.page-header .nav-link {
          color: #fff;
          font-weight: 500;
        }
        header.page-header .navbar-brand {
            font-weight: bold;
        }
        .hero {
          background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://http2.mlstatic.com/D_NQ_NP_612255-MLV74239215714_012024-O.jpg') center/cover no-repeat;
          color: #fff;
          text-align: center;
          padding: 100px 20px;
        }
        .hero h1 { font-size: 3rem; font-weight: 700; }
        .hero p { font-size: 1.2rem; }
        .btn-cta { background: #ffc107; color: #111827; font-weight: bold; padding: 12px 24px; border-radius: 8px; }
        .premios h2, .verificador h2 { font-weight: bold; margin-bottom: 20px; }
        footer.page-footer { /* Clase específica para evitar conflictos */
          background: #111827;
          color: #fff;
          padding: 20px 0;
        }
        footer.page-footer a { color: #ffc107; text-decoration: none; }
    </style>
</head>
<body>

    <!-- ================================================================== -->
    <!-- INICIO DEL DISEÑO EXTERNO: HEADER, HERO Y PREMIOS                 -->
    <!-- ================================================================== -->
    <header class="page-header">
      <nav class="navbar navbar-expand-lg navbar-dark container">
        <a class="navbar-brand" href="#">chinchina</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
          <ul class="navbar-nav ms-auto">
            <li class="nav-item"><a class="nav-link" href="#premios">Premios</a></li>
            <li class="nav-item"><a class="nav-link" href="#boletos">Boletos</a></li>
            <li class="nav-item"><a class="nav-link" href="#verificador">Verificador</a></li>
          </ul>
        </div>
      </nav>
    </header>
<section class="hero">
  <div class="container">
    <div class="hero-content">
      <div class="hero-image">
        <img src="https://servimotosyamaha.com/wp-content/uploads/2023/06/Foto-07-De-Motocicleta-NMAX-CONNECTED-En-Servimotos-Yamaha.jpg" alt="Rifa de Moto Nmax y Toyota Land Cruiser">
      </div>

      <div class="hero-text">
        <h1>¡Juega y Gana un <?= htmlspecialchars($raffle_name) ?>!</h1>
        <p><?= htmlspecialchars($raffle_description) ?></p>
        <a href="#boletos" class="btn btn-cta">Comprar Boletos</a>
      </div>
    </div>
  </div>
</section>



    <!-- ================================================================== -->
    <!-- INICIO DE TU APLICACIÓN FUNCIONAL DE RIFA - HTML INTACTO         -->
    <!-- ================================================================== -->
    <div id="boletos" class="main-container container my-4">
        <header class="text-center py-4">
            <h1 class="main-title"><?= htmlspecialchars($raffle_name) ?></h1>
            <p class="lead text-muted"><?= htmlspecialchars($raffle_description) ?></p>
            <p id="min-purchase-info" class="fw-bold text-primary"><?= htmlspecialchars($min_purchase_text) ?></p>
        </header>

        <div class="controls-container bg-light p-3 rounded-pill shadow-sm mb-4">
            <div class="progress-container me-3">
                <div class="progress" style="height: 10px;"><div id="progress-bar" class="progress-bar bg-success" role="progressbar" style="width: 0%;"></div></div>
                <small id="progress-text" class="text-muted">0% vendido</small>
            </div>
            <div class="control-buttons">
                <button class="btn btn-outline-secondary btn-circle" data-bs-toggle="modal" data-bs-target="#checkTicketsModal" title="Busca tus boletos"><i class="fa-solid fa-ticket-simple"></i></button>
                <button class="btn btn-outline-secondary btn-circle" data-bs-toggle="modal" data-bs-target="#luckModal" title="Número al azar"><i class="fa-solid fa-wand-magic-sparkles"></i></button>
                <button class="btn btn-outline-secondary btn-circle" data-bs-toggle="modal" data-bs-target="#searchModal" title="Buscar número"><i class="fa-solid fa-search"></i></button>
            </div>
        </div>

        <nav class="mb-4">
            <div class="range-pagination-container">
                <button id="scroll-left-btn" class="scroll-btn left"><i class="fa-solid fa-chevron-left"></i></button>
                <div id="range-pagination" class="range-pagination"></div>
                <button id="scroll-right-btn" class="scroll-btn right"><i class="fa-solid fa-chevron-right"></i></button>
            </div>
        </nav>

        <main id="number-grid" class="number-grid"></main>
        
        <nav class="mt-4"><ul id="pagination" class="pagination justify-content-center flex-wrap"></ul></nav>
    </div>
    <!-- ================================================================== -->
    <!-- FIN DE TU APLICACIÓN FUNCIONAL DE RIFA                           -->
    <!-- ================================================================== -->


    <!-- ================================================================== -->
    <!-- INICIO DEL DISEÑO EXTERNO: VERIFICADOR Y FOOTER                   -->
    <!-- ================================================================== -->
     <section id="verificador">
        <div class="container">
            <h2 class="text-center section-title">Verifica Tus Tickets</h2>
            <p class="text-center lead text-muted mb-4">Ingresa tu número de teléfono para buscar los boletos que compraste.</p>
            <form id="check-tickets-form" class="row justify-content-center g-3">
                <div class="col-lg-5 col-md-6">
                    <input type="text" id="search_term" name="search_term" class="form-control form-control-lg" placeholder="Tu teléfono" required>
                </div>
                <div class="col-lg-2 col-md-3">
                    <button type="submit" class="btn btn-success btn-lg w-100">
                        <i class="fas fa-check-circle me-2"></i>Verificar
                    </button>
                </div>
            </form>
 
            <main id="results-container" class="mt-5"></main>
        </div>
    </section>

  
    <footer class="page-footer">
        <div class="container text-center">
            <p class="mb-1">© <?= date('Y') ?> comercializadora rifas chinchina— Todos los derechos reservados.</p>
            <p class="mb-0">Sistema desarrollado por <a href="https://nekelabmarketing.com/sistema-de-rifas-y-sorteos/" target="_blank" rel="noopener noreferrer">Nekelab Marketing</a></p>
        </div>
    </footer>

    <!-- ================================================================== -->
    <!-- FIN DEL DISEÑO EXTERNO                                           -->
    <!-- ================================================================== -->


    <!-- ================================================================== -->
    <!-- TODOS TUS ELEMENTOS FLOTANTES Y MODALES - INTACTOS               -->
    <!-- ================================================================== -->
    <div id="floating-action-button" class="floating-action-button-container">
        <button id="fab-button" class="btn btn-primary btn-lg rounded-pill shadow-lg" data-bs-toggle="modal" data-bs-target="#participationModal">
            <i class="fa-solid fa-ticket me-2"></i>
            <span id="selected-count">TOMAR 0 NÚMEROS</span>
        </button>
    </div>
    <!-- TU CÓDIGO HTML DE LOS MODALES VA AQUÍ (EXACTAMENTE COMO LO TENÍAS) -->
    <div class="modal fade" id="luckModal" tabindex="-1" aria-labelledby="luckModalLabel" aria-hidden="true">
       <div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header border-0"><h5 class="modal-title" id="luckModalLabel"><i class="fa-solid fa-clover me-2 text-success"></i>Panel de la Suerte</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body text-center py-4"><p>Selecciona números al azar. ¡Mucha suerte!</p><button id="random-button" class="btn btn-primary btn-lg mb-3"><i class="fa-solid fa-dice-d6 me-2"></i>Elegir 1 número aleatorio</button><div id="luck-modal-selected-numbers" class="d-flex flex-wrap gap-2 justify-content-center my-3"></div><button id="luck-modal-take-numbers" class="btn btn-success mt-2"><i class="fa-solid fa-ticket me-2"></i>Tomar Números</button></div></div></div>
    </div>
    <div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header border-0"><h5 class="modal-title" id="searchModalLabel"><i class="fa-solid fa-search me-2 text-primary"></i>Buscar Número</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body py-4"><input type="number" id="search-input" class="form-control form-control-lg text-center" placeholder="Escribe un número..."><div id="search-result" class="mt-3"></div></div></div></div>
    </div>
    <div class="modal fade" id="checkTicketsModal" tabindex="-1" aria-labelledby="checkTicketsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content"><div class="modal-header border-0"><h5 class="modal-title" id="checkTicketsModalLabel"><i class="fa-solid fa-ticket-simple me-2 text-primary"></i>Busca tus Boletos</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><p class="text-center text-muted">Ingresa el dato con el que realizaste la compra para ver tus números.</p><form id="check-tickets-form" class="mb-4"><div class="input-group"><input type="text" class="form-control" id="search_term_modal" name="search_term" placeholder="Número de Teléfono o Email" required><button type="submit" class="btn btn-primary">Buscar</button></div></form><div id="results-container-modal"></div></div></div></div>
    </div>
    <div class="modal fade" id="participationModal" tabindex="-1" aria-labelledby="participationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="participationModalLabel">Confirmar Participación</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><h6>Números Seleccionados:</h6><div id="modal-selected-numbers" class="mb-3 d-flex flex-wrap gap-2"></div><div id="currency-switcher-wrapper" class="mb-3 d-none"><label for="currency-switcher" class="form-label">Pagar con:</label><select id="currency-switcher" class="form-select"></select></div><div id="payment-instructions" class="mb-3"><div id="payment-instructions-USD" class="payment-method-instructions d-none"><div class="alert alert-info"><strong>Instrucciones para Zelle (USD):</strong><br>- Correo: tu_correo@zelle.com<br>- Nombre: Nombre de tu Empresa</div></div><div id="payment-instructions-VES" class="payment-method-instructions d-none"><div class="alert alert-info"><strong>Instrucciones para Pago Móvil (VES):</strong><br>- Banco: Nombre del Banco<br>- Teléfono: 04XX-XXXXXXX<br>- Cédula: V-XXXXXXXX</div></div></div><h6 class="mb-3">Valor Total: <span id="modal-total-value" class="fw-bold"></span></h6><form id="participation-form"><div class="mb-3"><input type="text" class="form-control" name="name" placeholder="Nombre Completo" required></div><div class="mb-3"><label for="phone" class="form-label">Teléfono</label><div id="phone-input-container"><input type="tel" class="form-control" name="phone" placeholder="Teléfono" required></div></div><div class="mb-3"><input type="email" class="form-control" name="email" placeholder="Email" required></div><div id="custom-fields-container" class="mb-3"></div><div class="mb-3"><label for="payment_proof" class="form-label">Comprobante de Pago (Opcional)</label><input class="form-control" type="file" name="payment_proof" id="payment_proof" accept="image/*"></div><div class="form-check mb-3"><input class="form-check-input" type="checkbox" value="on" name="terms" id="terms" required><label class="form-check-label" for="terms">Acepto los términos y condiciones.</label></div><button type="submit" class="btn btn-success w-100">Aceptar y Continuar</button></form></div></div></div>
    </div>
    <div class="toast-container position-fixed top-0 start-50 translate-middle-x p-3">
        <div id="liveToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true"><div class="toast-header"><strong class="me-auto" id="toast-title">Notificación</strong><button type="button" class="btn-close" data-bs-dismiss="toast"></button></div><div class="toast-body" id="toast-body"></div></div>
    </div>
    
    <!-- ================================================================== -->
    <!-- TUS SCRIPTS ORIGINALES - INTACTOS                                -->
    <!-- ================================================================== -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>