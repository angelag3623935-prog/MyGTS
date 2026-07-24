<?php
/*  Pequeña comprobación de dependencias al arranque. */
$errores = [];
if (!class_exists('PDO')) {
    $errores[] = 'Falta la extensión PHP PDO.';
}
if (!in_array('mysql', PDO::getAvailableDrivers())) {
    $errores[] = 'Falta el driver PDO MySQL.';
}
$envPath = __DIR__ . '/.env';
if (!file_exists($envPath)) {
    $errores[] = 'No se encontró el archivo .env. Copia .env.example como .env.';
}
if (!is_dir(__DIR__ . '/config') || !is_dir(__DIR__ . '/api')) {
    $errores[] = 'La estructura del proyecto está incompleta (faltan config/ o api/).';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>MyGTS</title>
  <?php if (!empty($errores)): ?>
  <style>
    #php-errors { position:fixed; top:0;left:0;right:0;z-index:9999;background:#d32f2f;color:#fff;padding:12px 16px;font-family:monospace;font-size:13px; }
    #php-errors strong { display:block; margin-bottom:4px; }
    #php-errors ul { margin:0;padding-left:20px; }
  </style>
  <?php endif; ?>
  <!-- Bootstrap 5.3.3 CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Leaflet CSS -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
  <!-- CSS personalizado -->
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php if (!empty($errores)): ?>
<div id="php-errors">
  <strong><i class="bi bi-exclamation-triangle-fill"></i> Errores de configuración PHP:</strong>
  <ul><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<!-- ═══════════════════════════ MAPA ═══════════════════════════ -->
<div id="map"></div>

<!-- ═══════════════════════════ TOP BAR ═══════════════════════════ -->
<div id="topbar" class="position-fixed top-0 start-0 end-0 d-flex align-items-center gap-2 px-2 px-sm-3 py-2 bg-white bg-opacity-95 shadow-sm">
  <!-- Hamburguesa -->
  <button class="btn btn-link p-1 p-sm-2 text-secondary border-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#leftOffcanvas">
    <i class="bi bi-list fs-3 fs-sm-4"></i>
  </button>

  <!-- Search -->
  <div class="flex-grow-1 position-relative">
    <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="z-index:3;"></i>
    <input type="text" class="form-control rounded-pill ps-5 bg-light border-0" placeholder="Buscar destino..." style="font-size:13px;font-size:clamp(13px, 1.2vw, 16px);">
  </div>

  <!-- Transport menu -->
  <button class="btn btn-link p-1 p-sm-2 text-secondary border-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#rightOffcanvas">
    <i class="bi bi-three-dots-vertical fs-3 fs-sm-4"></i>
  </button>
</div>

<!-- ═══════════════════════════ GPS INDICATOR (debajo del buscador) ═══════════════════════════ -->
<div id="gps-indicator" class="position-fixed start-50 translate-middle-x d-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-white bg-opacity-95 shadow-sm">
  <span class="d-flex align-items-center gap-1" style="height:14px;">
    <span class="bar" style="height:5px;"></span>
    <span class="bar" style="height:8px;"></span>
    <span class="bar" style="height:11px;"></span>
    <span class="bar" style="height:14px;"></span>
  </span>
  <span class="d-none d-sm-inline">GPS activo - Guatemala</span>
  <span class="d-inline d-sm-none">GPS</span>
</div>

<!-- ═══════════════════════════ COMPASS ═══════════════════════════ -->
<button id="compass" class="btn btn-light rounded-circle shadow-sm position-fixed border-0 p-0 d-flex align-items-center justify-content-center">
  <svg width="20" height="20" viewBox="0 0 24 24" class="w-75 h-75">
    <circle cx="12" cy="12" r="11" fill="none" stroke="#e0e0e0" stroke-width="1.5"/>
    <polygon points="12,4 14,12 12,11 10,12" fill="#ea4335"/>
    <polygon points="12,20 14,12 12,13 10,12" fill="#9e9e9e"/>
    <text x="12" y="3.5" text-anchor="middle" font-size="3" font-weight="bold" fill="#ea4335">N</text>
  </svg>
</button>

<!-- ═══════════════════════════ ZOOM CONTROLS ═══════════════════════════ -->
<div id="zoom-controls" class="position-fixed d-flex flex-column gap-1">
  <button class="zoom-btn btn btn-light bg-white bg-opacity-95 rounded-3 border-0 shadow-sm d-flex align-items-center justify-content-center fw-light">+</button>
  <button class="zoom-btn btn btn-light bg-white bg-opacity-95 rounded-3 border-0 shadow-sm d-flex align-items-center justify-content-center fw-light">−</button>
</div>

<!-- ═══════════════════════════ SCALE BAR ═══════════════════════════ -->
<div id="scale-bar" class="position-fixed d-flex align-items-center gap-2">
  <div class="bar-line"></div>
  <span>200 m</span>
</div>

<!-- ═══════════════════════════ LEFT OFFCANVAS ═══════════════════════════ -->
<div class="offcanvas offcanvas-start border-0" tabindex="-1" id="leftOffcanvas" style="width:280px;max-width:85vw;z-index:400;">
  <div class="offcanvas-header bg-primary bg-gradient text-white pb-4">
    <div class="d-flex align-items-center gap-3 w-100">
      <div class="avatar-circle d-flex align-items-center justify-content-center rounded-circle bg-white bg-opacity-25 border border-white border-opacity-50" style="width:44px;height:44px;font-size:18px;">U</div>
      <div>
        <div class="fw-bold fs-6">Usuario</div>
        <div class="small opacity-75">usuario@email.com</div>
      </div>
    </div>
    <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="offcanvas"></button>
  </div>

  <div class="offcanvas-body p-0">
    <div class="mx-3 mb-3 p-3 rounded-3 border border-primary bg-primary bg-opacity-10">
      <div class="d-flex align-items-center gap-2 mb-1">
        <i class="bi bi-geo-alt-fill text-primary"></i>
        <span class="small fw-semibold">Confirmar ubicación</span>
      </div>
      <div class="small text-muted">14.6349°N, 90.5069°W - Guatemala</div>
    </div>

    <div class="px-3 pb-1 small text-uppercase text-muted fw-semibold" style="letter-spacing:.07em;">Navegación</div>
    <ul class="list-unstyled px-2 mb-2">
      <li>
        <a href="#" class="d-flex align-items-center gap-3 px-2 py-2 rounded-3 text-decoration-none text-dark">
          <div class="menu-icon d-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary" style="width:32px;height:32px;font-size:14px;"><i class="bi bi-house-fill"></i></div>
          <span class="small fw-medium">Inicio</span>
          <i class="bi bi-chevron-right ms-auto text-muted small"></i>
        </a>
      </li>
      <li>
        <a href="#" class="d-flex align-items-center gap-3 px-2 py-2 rounded-3 text-decoration-none text-dark">
          <div class="menu-icon d-flex align-items-center justify-content-center rounded-circle bg-success bg-opacity-10 text-success" style="width:32px;height:32px;font-size:14px;"><i class="bi bi-map-fill"></i></div>
          <span class="small fw-medium">Mis rutas</span>
          <i class="bi bi-chevron-right ms-auto text-muted small"></i>
        </a>
      </li>
      <li>
        <a href="#" class="d-flex align-items-center gap-3 px-2 py-2 rounded-3 text-decoration-none text-dark">
          <div class="menu-icon d-flex align-items-center justify-content-center rounded-circle bg-danger bg-opacity-10 text-danger" style="width:32px;height:32px;font-size:14px;"><i class="bi bi-clock-history"></i></div>
          <span class="small fw-medium">Historial</span>
          <i class="bi bi-chevron-right ms-auto text-muted small"></i>
        </a>
      </li>
    </ul>

    <hr class="my-2">

    <div class="px-3 pb-1 small text-uppercase text-muted fw-semibold" style="letter-spacing:.07em;">Ubicación</div>
    <ul class="list-unstyled px-2 mb-2">
      <li>
        <a href="#" id="menu-gps-btn" class="d-flex align-items-center gap-3 px-2 py-2 rounded-3 text-decoration-none text-dark" data-bs-dismiss="offcanvas">
          <div class="menu-icon d-flex align-items-center justify-content-center rounded-circle bg-warning bg-opacity-10 text-warning" style="width:32px;height:32px;font-size:14px;"><i class="bi bi-crosshair2"></i></div>
          <span class="small fw-medium">Obtener ubicación GPS</span>
          <i class="bi bi-chevron-right ms-auto text-muted small"></i>
        </a>
      </li>
      <li>
        <a href="#" id="menu-share-btn" class="d-flex align-items-center gap-3 px-2 py-2 rounded-3 text-decoration-none text-dark" data-bs-dismiss="offcanvas">
          <div class="menu-icon d-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary" style="width:32px;height:32px;font-size:14px;"><i class="bi bi-share-fill"></i></div>
          <span class="small fw-medium">Compartir ubicación</span>
          <i class="bi bi-chevron-right ms-auto text-muted small"></i>
        </a>
      </li>
    </ul>

    <hr class="my-2">

    <div class="px-3 pb-1 small text-uppercase text-muted fw-semibold" style="letter-spacing:.07em;">App</div>
    <ul class="list-unstyled px-2 mb-2">
      <li>
        <a href="#" class="d-flex align-items-center gap-3 px-2 py-2 rounded-3 text-decoration-none text-dark">
          <div class="menu-icon d-flex align-items-center justify-content-center rounded-circle bg-purple bg-opacity-10 text-purple" style="width:32px;height:32px;font-size:14px;"><i class="bi bi-gear-fill"></i></div>
          <span class="small fw-medium">Configuración</span>
          <i class="bi bi-chevron-right ms-auto text-muted small"></i>
        </a>
      </li>
    </ul>
  </div>
</div>

<!-- ═══════════════════════════ RIGHT OFFCANVAS ═══════════════════════════ -->
<div class="offcanvas offcanvas-end border-0" tabindex="-1" id="rightOffcanvas" style="width:300px;max-width:90vw;z-index:400;">
  <div class="offcanvas-header border-bottom">
    <div>
      <h6 class="mb-0 fw-bold">Cómo llegar</h6>
      <small class="text-muted">Zona 10 &middot; 2.3 km</small>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>

  <div class="offcanvas-body p-0">
    <ul class="nav nav-tabs nav-fill border-0 px-2 px-sm-3 pt-3" id="transportTabs" role="tablist">
      <li class="nav-item" role="presentation">
        <button class="nav-link active fw-semibold small border-0 py-2 py-sm-3" id="bus-tab" data-bs-toggle="tab" data-bs-target="#busPanel" type="button" role="tab">
          <i class="bi bi-bus-front me-1"></i><span>Bus</span>
        </button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link fw-semibold small border-0 py-2 py-sm-3" id="walk-tab" data-bs-toggle="tab" data-bs-target="#walkPanel" type="button" role="tab">
          <i class="bi bi-person-walking me-1"></i><span class="d-none d-sm-inline">A pie</span><span class="d-inline d-sm-none">Pie</span>
        </button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link fw-semibold small border-0 py-2 py-sm-3" id="bike-tab" data-bs-toggle="tab" data-bs-target="#bikePanel" type="button" role="tab">
          <i class="bi bi-bicycle me-1"></i><span>Bici</span>
        </button>
      </li>
    </ul>

    <div class="tab-content px-2 px-sm-3 pt-3">
      <div class="tab-pane fade show active" id="busPanel" role="tabpanel">
        <div class="route-card best p-2 p-sm-3 rounded-3 mb-2" style="border-color:#1a73e8 !important;background:#f0f7ff;">
          <div class="d-flex justify-content-between align-items-start mb-1">
            <span class="badge bg-primary small">Mejor opción</span>
            <span class="fw-bold fs-6 fs-sm-5 text-primary">20 min</span>
          </div>
          <div class="d-flex align-items-center gap-2 text-muted small mb-1"><i class="bi bi-bus-front"></i><span>Ruta 3 &rarr; 7 &middot; 2 transbordos</span></div>
          <div class="d-flex align-items-center gap-1 small text-muted"><i class="bi bi-clock"></i><span>Cada 10 min</span><span class="mx-1">&middot;</span><i class="bi bi-currency-dollar"></i><span>Q5.00</span></div>
        </div>
        <div class="route-card p-2 p-sm-3 rounded-3 mb-2" style="border-color:#e8eaf0;">
          <div class="d-flex justify-content-between align-items-start mb-1">
            <span class="badge bg-secondary small">Sin transbordo</span>
            <span class="fw-bold fs-6 fs-sm-5 text-dark">28 min</span>
          </div>
          <div class="d-flex align-items-center gap-2 text-muted small mb-1"><i class="bi bi-bus-front"></i><span>Ruta 5 directo</span></div>
          <div class="d-flex align-items-center gap-1 small text-muted"><i class="bi bi-clock"></i><span>Cada 15 min</span><span class="mx-1">&middot;</span><i class="bi bi-currency-dollar"></i><span>Q5.00</span></div>
        </div>
        <div class="route-card p-2 p-sm-3 rounded-3 mb-2" style="border-color:#e8eaf0;">
          <div class="d-flex justify-content-between align-items-start mb-1">
            <span class="badge bg-success small">Económica</span>
            <span class="fw-bold fs-6 fs-sm-5 text-dark">35 min</span>
          </div>
          <div class="d-flex align-items-center gap-2 text-muted small mb-1"><i class="bi bi-bus-front"></i><span>Ruta 2 &rarr; 9 &middot; 3 paradas</span></div>
          <div class="d-flex align-items-center gap-1 small text-muted"><i class="bi bi-clock"></i><span>Cada 8 min</span><span class="mx-1">&middot;</span><i class="bi bi-currency-dollar"></i><span>Q3.50</span></div>
        </div>
      </div>

      <div class="tab-pane fade" id="walkPanel" role="tabpanel">
        <div class="route-card best p-2 p-sm-3 rounded-3 mb-2" style="border-color:#1a73e8 !important;background:#f0f7ff;">
          <div class="d-flex justify-content-between align-items-start mb-1">
            <span class="badge bg-primary small">Más rápido</span>
            <span class="fw-bold fs-6 fs-sm-5 text-primary">25 min</span>
          </div>
          <div class="d-flex align-items-center gap-2 text-muted small"><i class="bi bi-person-walking"></i><span>Ruta directa por Av. Reforma</span></div>
        </div>
        <div class="route-card p-2 p-sm-3 rounded-3 mb-2" style="border-color:#e8eaf0;">
          <div class="d-flex justify-content-between align-items-start mb-1">
            <span class="badge bg-secondary small">Alternativa</span>
            <span class="fw-bold fs-6 fs-sm-5 text-dark">32 min</span>
          </div>
          <div class="d-flex align-items-center gap-2 text-muted small"><i class="bi bi-person-walking"></i><span>Por Blvd. Central y Calle Norte</span></div>
        </div>
      </div>

      <div class="tab-pane fade" id="bikePanel" role="tabpanel">
        <div class="route-card best p-2 p-sm-3 rounded-3 mb-2" style="border-color:#34a853 !important;background:#f0f7ff;">
          <div class="d-flex justify-content-between align-items-start mb-1">
            <span class="badge bg-success small">Recomendada</span>
            <span class="fw-bold fs-6 fs-sm-5 text-success">12 min</span>
          </div>
          <div class="d-flex align-items-center gap-2 text-muted small mb-1"><i class="bi bi-bicycle"></i><span>Ciclovía Reforma &middot; 2.3 km</span></div>
          <div class="d-flex align-items-center gap-1 small text-muted"><i class="bi bi-shield-check"></i><span>Ruta segura</span></div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════════════════ BOTTOM SHEET ═══════════════════════════ -->
<div id="bottom-sheet" class="position-fixed bottom-0 start-0 end-0 bg-white rounded-top-4 shadow-lg">
  <div class="d-flex justify-content-center pt-2">
    <div class="bs-handle rounded-2 bg-secondary bg-opacity-25"></div>
  </div>

  <div class="px-2 px-sm-3 pb-1">
    <div class="d-flex align-items-center justify-content-between mb-2">
      <div>
        <div class="fw-bold" style="font-size:clamp(14px, 2vw, 18px);">Mi ubicación actual</div>
        <div class="small text-muted">Ciudad de Guatemala, Guatemala</div>
      </div>
      <span class="badge rounded-pill bg-success bg-opacity-10 text-success">
        <i class="bi bi-check-circle-fill me-1"></i>Alta
      </span>
    </div>

    <div class="row g-1 g-sm-2 mb-3">
      <div class="col-4">
        <div class="coord-card bg-light rounded-3 p-1 p-sm-2 text-center">
          <div class="coord-label small text-muted" style="font-size:clamp(8px, 1vw, 10px);">Latitud</div>
          <div class="coord-val fw-bold" data-coord="lat" style="font-size:clamp(11px, 1.2vw, 13px);">14.6349</div>
        </div>
      </div>
      <div class="col-4">
        <div class="coord-card bg-light rounded-3 p-1 p-sm-2 text-center">
          <div class="coord-label small text-muted" style="font-size:clamp(8px, 1vw, 10px);">Longitud</div>
          <div class="coord-val fw-bold" data-coord="lng" style="font-size:clamp(11px, 1.2vw, 13px);">-90.5069</div>
        </div>
      </div>
      <div class="col-4">
        <div class="coord-card bg-light rounded-3 p-1 p-sm-2 text-center">
          <div class="coord-label small text-muted" style="font-size:clamp(8px, 1vw, 10px);">Precisión</div>
          <div class="coord-val fw-bold" data-coord="acc" style="font-size:clamp(11px, 1.2vw, 13px);">±5 m</div>
        </div>
      </div>
    </div>

    <div class="row g-1 g-sm-2 pb-3">
      <div class="col-4">
        <button class="btn btn-primary w-100 fw-semibold small rounded-3 py-1 py-sm-2" style="font-size:clamp(10px, 1vw, 13px);">
          <i class="bi bi-crosshair2 d-block fs-6 fs-sm-5 mb-1"></i>Localizar
        </button>
      </div>
      <div class="col-4">
        <button class="btn btn-light w-100 fw-semibold small rounded-3 border py-1 py-sm-2" style="font-size:clamp(10px, 1vw, 13px);">
          <i class="bi bi-arrow-clockwise d-block fs-6 fs-sm-5 mb-1"></i>Actualizar
        </button>
      </div>
      <div class="col-4">
        <button class="btn btn-success w-100 fw-semibold small rounded-3 py-1 py-sm-2" style="font-size:clamp(10px, 1vw, 13px);">
          <i class="bi bi-bookmark-fill d-block fs-6 fs-sm-5 mb-1"></i>Guardar
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════════════════ TOAST UNIFICADO ═══════════════════════════ -->
<div class="toast-container position-fixed top-0 start-50 translate-middle-x p-3" style="z-index: 1100;">
  <div id="appToast" class="toast align-items-center text-bg-dark border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body small fw-medium" id="toast-msg">
        Bienvenido a Guatemala
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
  </div>
</div>


<!-- Bootstrap 5.3.3 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<!-- App JS -->
<script src="js/main.js"></script>

</body>
</html>