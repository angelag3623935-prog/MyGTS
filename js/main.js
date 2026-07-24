const map = L.map('map', { zoomControl: false }).setView([14.6349, -90.5069], 13);

L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
  attribution: '&copy; <a href="https://openstreetmap.org/copyright">OpenStreetMap</a>'
}).addTo(map);

// Controles de Zoom
const zoomInBtn = document.querySelector('.zoom-btn:first-child');
const zoomOutBtn = document.querySelector('.zoom-btn:last-child');

if (zoomInBtn) zoomInBtn.addEventListener('click', function () { map.zoomIn(); });
if (zoomOutBtn) zoomOutBtn.addEventListener('click', function () { map.zoomOut(); });

const paradasLayer = L.layerGroup().addTo(map);
const seguridadLayer = L.layerGroup().addTo(map);
const rutasLayer = L.layerGroup().addTo(map);

function makeIcon(iconClass, color) {
  return L.divIcon({
    html: `<i class="${iconClass}" style="font-size:18px;color:${color};display:flex;align-items:center;justify-content:center;width:32px;height:32px;background:white;border-radius:50%;box-shadow:0 2px 6px rgba(0,0,0,.3);"></i>`,
    className: '',
    iconSize: [32, 32],
    iconAnchor: [16, 16],
    popupAnchor: [0, -18],
  });
}

const busIcon = makeIcon('bi bi-bus-front', '#1a73e8');
const safeIcon = makeIcon('bi bi-shield-fill-check', '#34a853');
const moderateIcon = makeIcon('bi bi-shield-exclamation', '#f9a825');
const unsafeIcon = makeIcon('bi bi-exclamation-triangle-fill', '#ea4335');

// ─── Paradas ───
async function cargarParadas() {
  try {
    const res = await fetch('api/paradas.php');
    const json = await res.json();
    if (json.status !== 'ok') return;

    const panel = document.getElementById('busPanel');
    if (!panel) return;
    
    let html = '';

    json.data.forEach(p => {
      const marker = L.marker([p.latitud, p.longitud], { icon: busIcon })
        .bindPopup(`<b>${p.nombre}</b>${p.direccion ? '<br>' + p.direccion : ''}${p.codigo ? '<br><small>Código: ' + p.codigo + '</small>' : ''}`);
      paradasLayer.addLayer(marker);

      html += `<div class="route-card p-2 p-sm-3 rounded-3 mb-2" style="border-color:#e8eaf0;cursor:pointer;" data-lat="${p.latitud}" data-lng="${p.longitud}">
        <div class="d-flex justify-content-between align-items-start mb-1">
          <span class="fw-semibold small">${p.nombre}</span>
          ${p.codigo ? '<span class="badge bg-primary small">' + p.codigo + '</span>' : ''}
        </div>
        ${p.direccion ? '<div class="text-muted small"><i class="bi bi-geo-alt"></i> ' + p.direccion + '</div>' : ''}
      </div>`;
    });

    panel.innerHTML = html || '<div class="text-muted small p-3 text-center">No hay paradas registradas</div>';

    panel.querySelectorAll('.route-card').forEach(el => {
      el.addEventListener('click', function () {
        map.setView([parseFloat(this.dataset.lat), parseFloat(this.dataset.lng)], 16);
      });
    });
  } catch (e) {
    console.warn('Error al cargar paradas:', e);
  }
}

// ─── Rutas con polilíneas ───
async function cargarRutas() {
  try {
    const res = await fetch('api/rutas.php');
    const json = await res.json();
    if (json.status !== 'ok') return;

    const panel = document.getElementById('busPanel');
    if (!panel) return;

    let htmlRutas = '<hr><div class="small text-uppercase text-muted fw-semibold px-1 mb-2" style="letter-spacing:.07em;">Rutas disponibles</div>';

    for (const r of json.data) {
      const res2 = await fetch(`api/rutas.php?id=${r.id}`);
      const rutaJson = await res2.json();
      if (rutaJson.status !== 'ok') continue;

      const ruta = rutaJson.data;
      const coords = ruta.paradas.map(p => [p.latitud, p.longitud]);

      if (coords.length > 1) {
        const polyline = L.polyline(coords, {
          color: ruta.color_mapa || '#1a73e8',
          weight: 4,
          opacity: 0.7,
        });
        polyline.bindPopup(`<b>${ruta.nombre}</b><br>${ruta.tipo_transporte}`);
        polyline.on('click', () => map.fitBounds(polyline.getBounds().pad(0.1)));
        rutasLayer.addLayer(polyline);
      }

      htmlRutas += `<div class="route-card p-2 p-sm-3 rounded-3 mb-2" style="border-left:4px solid ${ruta.color_mapa || '#1a73e8'};cursor:pointer;" data-ruta-id="${ruta.id}">
        <div class="d-flex justify-content-between align-items-start mb-1">
          <span class="fw-semibold small">${ruta.nombre}</span>
          <span class="badge" style="background:${ruta.color_mapa || '#1a73e8'}">${ruta.tipo_transporte}</span>
        </div>
        <div class="small text-muted">${ruta.paradas.length} paradas ${ruta.descripcion ? ' &middot; ' + ruta.descripcion : ''}</div>
      </div>`;
    }

    const existingRutas = panel.querySelector('hr');
    if (existingRutas) {
      existingRutas.insertAdjacentHTML('afterend', htmlRutas);
    } else {
      panel.insertAdjacentHTML('beforeend', htmlRutas);
    }

    document.querySelectorAll('[data-ruta-id]').forEach(el => {
      el.addEventListener('click', async function () {
        const id = this.dataset.rutaId;
        const res = await fetch(`api/rutas.php?id=${id}`);
        const rutaJson = await res.json();
        if (rutaJson.status !== 'ok') return;
        const coords = rutaJson.data.paradas.map(p => [p.latitud, p.longitud]);
        if (coords.length > 0) map.fitBounds(coords.length > 1 ? L.latLngBounds(coords) : coords[0], { padding: [50, 50] });
      });
    });
  } catch (e) {
    console.warn('Error al cargar rutas:', e);
  }
}

// ─── Seguridad ───
async function cargarSeguridad() {
  try {
    const res = await fetch('api/puntos_seguridad.php');
    const json = await res.json();
    if (json.status !== 'ok') return;

    const tabContent = document.querySelector('.tab-content');
    const tabList = document.getElementById('transportTabs');
    if (!tabContent || !tabList) return;

    // Evitar duplicación del tab al actualizar
    let safetyTab = document.getElementById('safetyPanel');
    if (!safetyTab) {
      safetyTab = document.createElement('div');
      safetyTab.className = 'tab-pane fade';
      safetyTab.id = 'safetyPanel';
      safetyTab.setAttribute('role', 'tabpanel');
      tabContent.appendChild(safetyTab);

      const safetyTabBtn = document.createElement('li');
      safetyTabBtn.className = 'nav-item';
      safetyTabBtn.innerHTML = `<button class="nav-link fw-semibold small border-0 py-2 py-sm-3" id="safety-tab" data-bs-toggle="tab" data-bs-target="#safetyPanel" type="button" role="tab">
        <i class="bi bi-shield-fill-check me-1"></i><span>Seguridad</span>
      </button>`;
      tabList.appendChild(safetyTabBtn);
    }

    let html = '';

    const tipoMap = {
      seguro:   { icon: safeIcon,    badge: 'bg-success', label: 'Seguro' },
      moderado: { icon: moderateIcon,badge: 'bg-warning text-dark', label: 'Moderado' },
      inseguro: { icon: unsafeIcon,  badge: 'bg-danger',  label: 'Inseguro' },
    };

    json.data.forEach(p => {
      const cfg = tipoMap[p.tipo] || tipoMap.inseguro;
      const marker = L.marker([p.latitud, p.longitud], { icon: cfg.icon })
        .bindPopup(`<b>${cfg.label}</b><br>${p.descripcion}<br><small>Fuente: ${p.fuente}</small>`);
      seguridadLayer.addLayer(marker);

      html += `<div class="route-card p-2 p-sm-3 rounded-3 mb-2" style="border-color:#e8eaf0;cursor:pointer;" data-lat="${p.latitud}" data-lng="${p.longitud}">
        <div class="d-flex justify-content-between align-items-start mb-1">
          <span class="badge ${cfg.badge} small">${cfg.label}</span>
          <small class="text-muted">${p.fuente}</small>
        </div>
        <div class="small mb-1">${p.descripcion}</div>
        <div class="d-flex align-items-center gap-2 text-muted small">
          <i class="bi bi-geo-alt"></i><span>${p.latitud}, ${p.longitud}</span>
        </div>
      </div>`;
    });

    safetyTab.innerHTML = `<div class="px-2 px-sm-3 pt-3">${html || '<div class="text-muted small p-3 text-center">No hay puntos registrados</div>'}</div>`;

    document.querySelectorAll('#safetyPanel .route-card').forEach(el => {
      el.addEventListener('click', function () {
        map.setView([parseFloat(this.dataset.lat), parseFloat(this.dataset.lng)], 16);
      });
    });
  } catch (e) {
    console.warn('Error al cargar seguridad:', e);
  }
}

// ─── Buscador ───
const searchInput = document.querySelector('#topbar input[placeholder="Buscar destino..."]');
let searchTimeout;

if (searchInput) {
  searchInput.addEventListener('input', function () {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
      const q = this.value.trim();
      if (q.length < 3) return;
      fetch(`api/buscar_ruta.php?origen=Mi+ubicacion&destino=${encodeURIComponent(q)}&transporte=bus`)
        .then(r => r.json())
        .then(json => {
          if (json.status !== 'ok') return;
          const count = json.rutas && json.rutas.length;
          mostrarToast(count ? `${count} ruta(s) encontrada(s) para "${q}"` : 'Sin resultados. Intenta con otro destino.');
        })
        .catch(() => {});
    }, 400);
  });
}

cargarParadas().then(cargarRutas);
cargarSeguridad();

// ==========================================================================
// ─── GEOLOCALIZACIÓN Y CONTROLES FLOTANTES ───
// ==========================================================================

let userMarker = null;
let currentCoords = { lat: 14.6349, lng: -90.5069 };

const userLocationIcon = L.divIcon({
  html: `<div style="position:relative;width:20px;height:20px;background:#059669;border:3px solid white;border-radius:50%;box-shadow:0 0 12px rgba(5,150,105,0.6);">
            <div style="position:absolute;top:-6px;left:-6px;width:32px;height:32px;border-radius:50%;background:rgba(5,150,105,0.25);animation:ping 2s infinite;"></div>
         </div>`,
  className: '',
  iconSize: [20, 20],
  iconAnchor: [10, 10]
});

function actualizarPanelCoords(lat, lng, precision = 5) {
  currentCoords = { lat, lng };
  
  const latEl = document.querySelector('[data-coord="lat"]');
  const lngEl = document.querySelector('[data-coord="lng"]');
  const accEl = document.querySelector('[data-coord="acc"]');

  if (latEl) latEl.textContent = lat.toFixed(4);
  if (lngEl) lngEl.textContent = lng.toFixed(4);
  if (accEl) accEl.textContent = `±${Math.round(precision)} m`;
}

function mostrarToast(mensaje) {
  const toastEl = document.getElementById('appToast');
  const toastMsg = document.getElementById('toast-msg');
  if (toastEl && toastMsg) {
    toastMsg.textContent = mensaje;
    const toast = bootstrap.Toast.getOrCreateInstance(toastEl);
    toast.show();
  }
}

// ─── Evento: Botón LOCALIZAR ───
const btnLocalizar = document.querySelector('#bottom-sheet .btn-primary');
const menuGpsBtn = document.getElementById('menu-gps-btn');

function obtenerUbicacionGPS() {
  if (!navigator.geolocation) {
    mostrarToast('La geolocalización no es compatible con tu navegador');
    return;
  }

  if (btnLocalizar) {
    btnLocalizar.disabled = true;
    btnLocalizar.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Ubicando...`;
  }

  navigator.geolocation.getCurrentPosition(
    (pos) => {
      const { latitude: lat, longitude: lng, accuracy } = pos.coords;
      
      map.flyTo([lat, lng], 16, { animate: true, duration: 1.5 });

      if (userMarker) {
        userMarker.setLatLng([lat, lng]);
      } else {
        userMarker = L.marker([lat, lng], { icon: userLocationIcon }).addTo(map);
        userMarker.bindPopup('<b>Tu ubicación actual</b>').openPopup();
      }

      actualizarPanelCoords(lat, lng, accuracy);
      mostrarToast('Ubicación actualizada con precisión GPS');

      if (btnLocalizar) {
        btnLocalizar.disabled = false;
        btnLocalizar.innerHTML = `<i class="bi bi-crosshair2 d-block fs-6 fs-sm-5 mb-1"></i>Localizar`;
      }
    },
    (err) => {
      console.warn('Error GPS:', err);
      mostrarToast('No se pudo acceder a tu ubicación actual');
      if (btnLocalizar) {
        btnLocalizar.disabled = false;
        btnLocalizar.innerHTML = `<i class="bi bi-crosshair2 d-block fs-6 fs-sm-5 mb-1"></i>Localizar`;
      }
    },
    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
  );
}

if (btnLocalizar) btnLocalizar.addEventListener('click', obtenerUbicacionGPS);
if (menuGpsBtn) menuGpsBtn.addEventListener('click', obtenerUbicacionGPS);

// ─── Evento: Botón ACTUALIZAR ───
const btnActualizar = document.querySelector('#bottom-sheet .btn-light');
if (btnActualizar) {
  btnActualizar.addEventListener('click', function () {
    const center = map.getCenter();
    actualizarPanelCoords(center.lat, center.lng);
    
    paradasLayer.clearLayers();
    seguridadLayer.clearLayers();
    rutasLayer.clearLayers();

    cargarParadas().then(cargarRutas);
    cargarSeguridad();
    mostrarToast('Datos del mapa actualizados');
  });
}

// ─── Evento: Botón GUARDAR / COMPARTIR ───
const btnGuardar = document.querySelector('#bottom-sheet .btn-success');
const menuShareBtn = document.getElementById('menu-share-btn');

function guardarOCompartir() {
  const textoCoords = `${currentCoords.lat.toFixed(6)}, ${currentCoords.lng.toFixed(6)}`;
  navigator.clipboard.writeText(textoCoords)
    .then(() => mostrarToast(`Coordenadas copiadas: ${textoCoords}`))
    .catch(() => mostrarToast(`Punto guardado en [${textoCoords}]`));
}

if (btnGuardar) btnGuardar.addEventListener('click', guardarOCompartir);
if (menuShareBtn) menuShareBtn.addEventListener('click', guardarOCompartir);

// ─── Evento: BRÚJULA ───
const btnCompass = document.getElementById('compass');
if (btnCompass) {
  btnCompass.addEventListener('click', function () {
    map.setView(map.getCenter(), map.getZoom());
    mostrarToast('Orientación hacia el Norte reajustada');
  });
}