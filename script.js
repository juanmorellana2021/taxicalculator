const authView = document.getElementById('authView');
const appView = document.getElementById('appView');
const loginForm = document.getElementById('loginForm');
const verificationBox = document.getElementById('verificationBox');
const phoneField = document.getElementById('phoneField');
const emailField = document.getElementById('emailField');
const authMessage = document.getElementById('authMessage');
const sendCodeBtn = document.getElementById('sendCodeBtn');
const authChannelToggle = document.getElementById('authChannelToggle');
const showLoginBtn = document.getElementById('showLoginBtn');
const hideLoginBtn = document.getElementById('hideLoginBtn');
const verifyBtn = document.getElementById('verifyBtn');
const codeInput = document.getElementById('codeInput');
const pricingSettingsForm = document.getElementById('pricingSettingsForm');
const saveRatesBtn = document.getElementById('saveRatesBtn');
const recalculateFareBtn = document.getElementById('recalculateFareBtn');
const routeForm = document.getElementById('routeForm');
const originInput = document.getElementById('originInput');
const destinationInput = document.getElementById('destinationInput');
const destinationSuggestions = document.getElementById('destinationSuggestions');
const destinationVoiceBtn = document.getElementById('destinationVoiceBtn');
const destinationVoiceStatus = document.getElementById('destinationVoiceStatus');
const destinationAttribution = document.getElementById('destinationAttribution');
const destinationSelectedDetail = document.getElementById('destinationSelectedDetail');
const useLocationBtn = document.getElementById('useLocationBtn');
const routeButton = document.getElementById('routeButton');
const routeStatus = document.getElementById('routeStatus');
const routeSummary = document.getElementById('routeSummary');
const tripPlanner = document.getElementById('tripPlanner');
const tripMapStage = document.getElementById('tripMapStage');
const tripDetailsToggleBtn = document.getElementById('tripDetailsToggleBtn');
const locationBadge = document.getElementById('locationBadge');
const centerLocationBtn = document.getElementById('centerLocationBtn');
const fareReview = document.getElementById('fareReview');
const tripNavOverlay = document.getElementById('tripNavOverlay');
const activeTripDestination = document.getElementById('activeTripDestination');
const startTripBtn = document.getElementById('startTripBtn');
const endTripBtn = document.getElementById('endTripBtn');
const editTripBtn = document.getElementById('editTripBtn');
let authChannel = 'whatsapp';
let originCoordinates = null;
let lastKnownLocation = null;
let originMode = 'gps';
let locationWatchId = null;
let originMarker = null;
let destinationMarker = null;
let currentLocationMarker = null;
let activeRoute = null;
let tripIsActive = false;
let tripDetailsDrag = null;
let tripDetailsClickSuppressed = false;
let lastGeocodeRequest = 0;
let selectedDestination = null;
let suggestionTimer = null;
let suggestionController = null;
let suggestionItems = [];
let activeSuggestionIndex = -1;
let destinationRecorder = null;
let destinationAudioStream = null;
let destinationAudioChunks = [];
let destinationRecordingTimer = null;
const geocodeCache = new Map();
const suggestionCache = new Map();

const routeMap = L.map('routeMap').setView([-13.53195, -71.96746], 13);
const pickupMapIcon = L.divIcon({
  className: 'pickup-map-icon',
  html: '<span></span>',
  iconSize: [22, 22],
  iconAnchor: [11, 11],
});
const destinationMapIcon = L.divIcon({
  className: 'destination-map-icon',
  html: '<i class="bi bi-geo-alt-fill" aria-hidden="true"></i>',
  iconSize: [34, 40],
  iconAnchor: [17, 38],
});
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 19,
  attribution: '&copy; OpenStreetMap contributors',
}).addTo(routeMap);

const defaultRates = {
  baseFare: 8,
  perKmRate: 3.5,
  waitingRate: 0.8,
  airportFee: 10,
  terrainFactor: 1.5,
  tripType: 'standard',
  fuelFactor: 1.15,
  nightMultiplier: 1.2,
  waitingMinutes: 0,
};

function getStoredRates() {
  const saved = localStorage.getItem('taxiRates');
  return saved ? { ...defaultRates, ...JSON.parse(saved) } : defaultRates;
}

function saveRates() {
  const rates = {
    baseFare: Number(document.getElementById('baseFare').value) || 0,
    perKmRate: Number(document.getElementById('perKmRate').value) || 0,
    waitingRate: Number(document.getElementById('waitingRate').value) || 0,
    airportFee: Number(document.getElementById('airportFee').value) || 0,
    terrainFactor: Number(document.getElementById('terrain').value) || 1,
    tripType: document.getElementById('tripType').value,
    fuelFactor: Number(document.getElementById('fuelFactor').value) || 1,
    nightMultiplier: Number(document.getElementById('nightMultiplier').value) || 1,
    waitingMinutes: Number(document.getElementById('waitingMinutes').value) || 0,
  };

  localStorage.setItem('taxiRates', JSON.stringify(rates));
  updateSettingSummaries(rates);
  document.querySelectorAll('.setting-editor').forEach((editor) => editor.classList.add('d-none'));
  document.querySelectorAll('.setting-edit-btn').forEach((button) => {
    button.setAttribute('aria-expanded', 'false');
    button.setAttribute('aria-label', `Editar ${button.dataset.settingLabel}`);
    button.querySelector('span').textContent = 'Editar';
  });
  if (activeRoute) {
    calculateFare();
  }
  setRouteStatus('Ajustes guardados.');
}

function populateRates() {
  const rates = getStoredRates();
  const fieldIds = {
    terrainFactor: 'terrain',
    fuelFactor: 'fuelFactor',
    nightMultiplier: 'nightMultiplier',
    tripType: 'tripType',
    waitingMinutes: 'waitingMinutes',
    baseFare: 'baseFare',
    perKmRate: 'perKmRate',
    waitingRate: 'waitingRate',
    airportFee: 'airportFee',
  };

  Object.entries(rates).forEach(([key, value]) => {
    const field = document.getElementById(fieldIds[key]);
    if (field) {
      field.value = value;
    }
  });
  updateSettingSummaries(rates);
}

function updateSettingSummaries(rates) {
  const formatters = {
    baseFare: (value) => `S/ ${Number(value).toFixed(2)}`,
    perKmRate: (value) => `S/ ${Number(value).toFixed(2)}`,
    waitingRate: (value) => `S/ ${Number(value).toFixed(2)}`,
    airportFee: (value) => `S/ ${Number(value).toFixed(2)}`,
    terrainFactor: () => document.querySelector('#terrain option:checked').textContent,
    tripType: () => document.querySelector('#tripType option:checked').textContent,
    fuelFactor: (value) => `${Number(value).toFixed(2)}x`,
    nightMultiplier: (value) => `${Number(value).toFixed(2)}x`,
    waitingMinutes: (value) => `${Math.round(Number(value))} min`,
  };

  Object.entries(rates).forEach(([key, value]) => {
    const summary = document.querySelector(`[data-setting-value="${key}"]`);
    if (summary && formatters[key]) {
      summary.textContent = formatters[key](value);
    }
  });
}

function toggleSettingEditor(button) {
  const item = button.closest('.setting-item');
  const editor = item.querySelector('.setting-editor');
  const shouldOpen = editor.classList.contains('d-none');

  document.querySelectorAll('.setting-editor').forEach((element) => element.classList.add('d-none'));
  document.querySelectorAll('.setting-edit-btn').forEach((element) => {
    element.setAttribute('aria-expanded', 'false');
    element.setAttribute('aria-label', `Editar ${element.dataset.settingLabel}`);
    element.querySelector('span').textContent = 'Editar';
  });

  if (shouldOpen) {
    editor.classList.remove('d-none');
    button.setAttribute('aria-expanded', 'true');
    button.setAttribute('aria-label', `Cerrar editor de ${button.dataset.settingLabel}`);
    button.querySelector('span').textContent = 'Cerrar';
    editor.querySelector('input, select')?.focus();
  }
}

function showApp() {
  authView.classList.add('d-none');
  appView.classList.remove('d-none');
  window.setTimeout(() => routeMap.invalidateSize(), 0);
}

function showLogin() {
  appView.classList.add('d-none');
  authView.classList.remove('d-none');
}

function returnToTrip() {
  authView.classList.add('d-none');
  appView.classList.remove('d-none');
  window.setTimeout(() => routeMap.invalidateSize(), 0);
}

function resizeTripMap() {
  window.setTimeout(() => {
    routeMap.invalidateSize();
    if (activeRoute) {
      routeMap.fitBounds(activeRoute.getBounds(), { padding: [32, 32] });
    }
  }, 150);
}

async function handleLogin(event) {
  event.preventDefault();
  const destination = authChannel === 'email'
    ? document.getElementById('emailInput').value.trim()
    : document.getElementById('phoneInput').value.trim();

  try {
    const response = await fetch('api.php?action=send-code', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ channel: authChannel, destination }),
    });
    const result = await response.json();
    if (!response.ok || !result.success) {
      throw new Error(result.message || 'No se pudo enviar el código.');
    }

    verificationBox.classList.remove('d-none');
    alert(authChannel === 'email' ? 'Código enviado por correo.' : 'Código enviado por WhatsApp.');
  } catch (error) {
    alert(error.message || 'No se pudo conectar con el servidor.');
  }
}

async function handleVerification() {
  const code = codeInput.value.trim();
  if (code.length !== 6) {
    alert('Please enter a valid 6-digit code.');
    return;
  }

  try {
    const response = await fetch('api.php?action=verify-code', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        channel: authChannel,
        destination: authChannel === 'email'
          ? document.getElementById('emailInput').value.trim()
          : document.getElementById('phoneInput').value.trim(),
        code,
      }),
    });
    const result = await response.json();
    if (!response.ok || !result.success) {
      throw new Error(result.message || 'El código no es válido.');
    }

    localStorage.setItem('taxiSession', 'active');
    showApp();
  } catch (error) {
    alert(error.message || 'No se pudo conectar con el servidor.');
  }
}

function toggleAuthChannel() {
  authChannel = authChannel === 'whatsapp' ? 'email' : 'whatsapp';
  const usingEmail = authChannel === 'email';

  phoneField.classList.toggle('d-none', usingEmail);
  emailField.classList.toggle('d-none', !usingEmail);
  document.getElementById('phoneInput').required = !usingEmail;
  document.getElementById('emailInput').required = usingEmail;
  authMessage.textContent = usingEmail
    ? 'Enviaremos el código a tu correo electrónico.'
    : 'Enviaremos el código al número de WhatsApp indicado.';
  sendCodeBtn.textContent = usingEmail ? 'Enviar código por correo' : 'Enviar código por WhatsApp';
  authChannelToggle.textContent = usingEmail ? 'Volver a WhatsApp' : 'Ingresar con correo';
  verificationBox.classList.add('d-none');
  codeInput.value = '';
}

function setRouteStatus(message, isError = false) {
  routeStatus.textContent = message;
  routeStatus.classList.toggle('text-danger', isError);
  routeStatus.classList.toggle('text-muted', !isError);
}

async function geocodeAddress(address) {
  const cacheKey = address.trim().toLowerCase();
  if (geocodeCache.has(cacheKey)) {
    return geocodeCache.get(cacheKey);
  }

  const simplifiedAddress = address
    .replace(/\b(international|internacional)\b/gi, '')
    .replace(/\s+/g, ' ')
    .trim();
  const queries = [...new Set([address, simplifiedAddress])];
  let results = [];

  for (const queryText of queries) {
    const wait = Math.max(0, 1100 - (Date.now() - lastGeocodeRequest));
    if (wait > 0) {
      await new Promise((resolve) => window.setTimeout(resolve, wait));
    }
    lastGeocodeRequest = Date.now();

    const query = new URLSearchParams({
      q: `${queryText}, Cusco, Peru`,
      format: 'jsonv2',
      limit: '1',
      countrycodes: 'pe',
    });
    const response = await fetch(`https://nominatim.openstreetmap.org/search?${query}`);
    if (!response.ok) {
      throw new Error('No se pudo buscar el lugar. Intenta nuevamente.');
    }

    results = await response.json();
    if (results.length) {
      break;
    }
  }

  if (!results.length) {
    throw new Error(`No encontramos “${address}”. Prueba con otra dirección.`);
  }

  const location = {
    lat: Number(results[0].lat),
    lon: Number(results[0].lon),
  };
  geocodeCache.set(cacheKey, location);
  return location;
}

function closeDestinationSuggestions() {
  destinationSuggestions.classList.add('d-none');
  destinationAttribution.classList.add('d-none');
  destinationInput.setAttribute('aria-expanded', 'false');
  destinationInput.removeAttribute('aria-activedescendant');
  activeSuggestionIndex = -1;
}

function distanceBetweenCoordinates(first, second) {
  const radians = (degrees) => (degrees * Math.PI) / 180;
  const latitudeDelta = radians(second.lat - first.lat);
  const longitudeDelta = radians(second.lon - first.lon);
  const haversine = Math.sin(latitudeDelta / 2) ** 2
    + Math.cos(radians(first.lat)) * Math.cos(radians(second.lat)) * Math.sin(longitudeDelta / 2) ** 2;
  return 6371 * 2 * Math.atan2(Math.sqrt(haversine), Math.sqrt(1 - haversine));
}

function chooseDestination(item) {
  selectedDestination = item;
  destinationInput.value = item.title;
  destinationSelectedDetail.textContent = item.detail;
  destinationSelectedDetail.classList.remove('d-none');
  closeDestinationSuggestions();
  if (activeRoute && !tripIsActive) {
    clearCalculatedRoute();
  }
  destinationInput.focus();
}

function renderDestinationAttribution(provider) {
  destinationAttribution.replaceChildren();
  const addLink = (label, href) => {
    const link = document.createElement('a');
    link.href = href;
    link.target = '_blank';
    link.rel = 'noreferrer';
    link.textContent = label;
    destinationAttribution.append(link);
  };

  if (provider === 'geoapify') {
    destinationAttribution.append('Search by ');
    addLink('Geoapify', 'https://www.geoapify.com/');
    destinationAttribution.append(' · © OpenStreetMap contributors');
  } else {
    destinationAttribution.append('Search by ');
    addLink('Photon', 'https://photon.komoot.io/');
    destinationAttribution.append(' · © OpenStreetMap contributors');
  }
  destinationAttribution.classList.remove('d-none');
}

function renderDestinationSuggestions(suggestions, provider = 'photon') {
  destinationSuggestions.replaceChildren();
  renderDestinationAttribution(provider);
  const nearbyTo = originCoordinates || lastKnownLocation || { lat: -13.53195, lon: -71.96746 };
  suggestionItems = suggestions
    .map((item) => ({ ...item, lat: Number(item.lat), lon: Number(item.lon) }))
    .filter((item) => item.title && Number.isFinite(item.lat) && Number.isFinite(item.lon))
    .map((item) => ({ ...item, distanceKm: distanceBetweenCoordinates(nearbyTo, item) }))
    .filter((item) => item.distanceKm <= 35)
    .sort((first, second) => first.distanceKm - second.distanceKm)
    .slice(0, 4);
  activeSuggestionIndex = -1;

  if (!suggestionItems.length) {
    const emptyState = document.createElement('div');
    emptyState.className = 'suggestions-empty';
    emptyState.textContent = 'No encontramos coincidencias cercanas.';
    destinationSuggestions.append(emptyState);
    destinationSuggestions.classList.remove('d-none');
    destinationInput.setAttribute('aria-expanded', 'true');
    return;
  }

  suggestionItems.forEach((item, index) => {
    const option = document.createElement('button');
    option.type = 'button';
    option.id = `destinationSuggestion-${index}`;
    option.className = 'destination-suggestion';
    option.setAttribute('role', 'option');
    option.setAttribute('aria-selected', 'false');

    const title = document.createElement('span');
    title.className = 'suggestion-title';
    title.textContent = item.title;
    const detail = document.createElement('span');
    detail.className = 'suggestion-detail';
    detail.textContent = item.detail;
    const distance = document.createElement('span');
    distance.className = 'suggestion-distance';
    const distanceText = item.distanceKm < 1
      ? `${Math.round(item.distanceKm * 1000)} m`
      : `${item.distanceKm.toFixed(1)} km`;
    distance.textContent = `≈ ${distanceText} en línea recta desde el origen`;
    option.append(title, detail, distance);
    option.addEventListener('click', () => chooseDestination(item));
    destinationSuggestions.append(option);
  });

  destinationSuggestions.classList.remove('d-none');
  destinationInput.setAttribute('aria-expanded', 'true');
}

async function searchDestinationSuggestions(query) {
  suggestionController?.abort();
  suggestionController = new AbortController();
  const coordinates = originCoordinates || lastKnownLocation || { lat: -13.53195, lon: -71.96746 };
  const cacheKey = `${query.trim().toLowerCase()}|${coordinates.lat.toFixed(4)},${coordinates.lon.toFixed(4)}`;
  if (suggestionCache.has(cacheKey)) {
    const cached = suggestionCache.get(cacheKey);
    renderDestinationSuggestions(cached.suggestions, cached.provider);
    return;
  }

  const params = new URLSearchParams({
    q: query,
    lat: String(coordinates.lat),
    lon: String(coordinates.lon),
  });

  try {
    const response = await fetch(`api.php?action=destination-suggestions&${params}`, {
      signal: suggestionController.signal,
    });
    if (!response.ok) {
      throw new Error('Destination search unavailable.');
    }
    const data = await response.json();
    const suggestions = data.suggestions || [];
    const provider = data.provider || 'photon';
    suggestionCache.set(cacheKey, { suggestions, provider });
    renderDestinationSuggestions(suggestions, provider);
  } catch (error) {
    if (error.name !== 'AbortError') {
      closeDestinationSuggestions();
      setRouteStatus('No se pudieron cargar sugerencias; puedes escribir el destino completo.', true);
    }
  }
}

function setDestinationVoiceState(recording, processing = false) {
  const icon = destinationVoiceBtn.querySelector('i');
  destinationVoiceBtn.disabled = processing;
  destinationVoiceBtn.classList.toggle('is-recording', recording);
  destinationVoiceBtn.setAttribute('aria-pressed', String(recording));
  destinationVoiceBtn.setAttribute('aria-label', recording ? 'Detener grabación' : 'Buscar destino por voz');
  destinationVoiceBtn.title = recording ? 'Detener grabación' : 'Buscar destino por voz';
  icon.className = `bi ${recording ? 'bi-stop-fill' : 'bi-mic-fill'}`;
}

async function transcribeDestinationAudio(audioBlob) {
  if (!audioBlob.size) {
    destinationVoiceStatus.textContent = 'No se detectó audio. Inténtalo de nuevo.';
    setDestinationVoiceState(false);
    return;
  }

  destinationVoiceStatus.textContent = 'Transcribiendo…';
  setDestinationVoiceState(false, true);
  const formData = new FormData();
  const filename = audioBlob.type.includes('mp4') ? 'destination.mp4' : 'destination.webm';
  formData.append('audio', audioBlob, filename);

  try {
    const response = await fetch('api.php?action=transcribe-destination', {
      method: 'POST',
      body: formData,
    });
    const data = await response.json();
    if (!response.ok || !data.success || !data.text) {
      throw new Error(data.message || 'No se pudo transcribir el audio.');
    }

    destinationInput.value = data.text.trim();
    destinationVoiceStatus.textContent = `Buscando: ${destinationInput.value}`;
    handleDestinationInput();
    destinationInput.focus();
  } catch (error) {
    destinationVoiceStatus.textContent = error.message || 'No se pudo transcribir el audio.';
  } finally {
    setDestinationVoiceState(false);
  }
}

async function startDestinationRecording() {
  if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
    destinationVoiceStatus.textContent = 'La grabación no está disponible en este navegador.';
    return;
  }

  setDestinationVoiceState(false, true);
  try {
    destinationAudioStream = await navigator.mediaDevices.getUserMedia({ audio: true });
    const mimeType = ['audio/webm;codecs=opus', 'audio/mp4'].find((type) => MediaRecorder.isTypeSupported(type));
    destinationRecorder = mimeType
      ? new MediaRecorder(destinationAudioStream, { mimeType })
      : new MediaRecorder(destinationAudioStream);
    destinationAudioChunks = [];
    destinationRecorder.addEventListener('dataavailable', (event) => {
      if (event.data.size) {
        destinationAudioChunks.push(event.data);
      }
    });
    destinationRecorder.addEventListener('stop', () => {
      window.clearTimeout(destinationRecordingTimer);
      destinationAudioStream?.getTracks().forEach((track) => track.stop());
      destinationAudioStream = null;
      destinationRecorder = null;
      const audioBlob = new Blob(destinationAudioChunks, { type: mimeType || 'audio/webm' });
      destinationAudioChunks = [];
      transcribeDestinationAudio(audioBlob);
    }, { once: true });

    destinationRecorder.start();
    destinationVoiceStatus.textContent = 'Escuchando…';
    setDestinationVoiceState(true);
    destinationRecordingTimer = window.setTimeout(() => {
      if (destinationRecorder?.state === 'recording') {
        destinationRecorder.stop();
      }
    }, 8000);
  } catch (error) {
    destinationAudioStream?.getTracks().forEach((track) => track.stop());
    destinationAudioStream = null;
    destinationVoiceStatus.textContent = 'No se pudo acceder al micrófono. Revisa el permiso del navegador.';
    setDestinationVoiceState(false);
  }
}

function toggleDestinationRecording() {
  if (destinationRecorder?.state === 'recording') {
    destinationRecorder.stop();
    return;
  }

  destinationVoiceStatus.textContent = '';
  startDestinationRecording();
}

function handleDestinationInput() {
  selectedDestination = null;
  destinationSelectedDetail.textContent = '';
  destinationSelectedDetail.classList.add('d-none');
  if (activeRoute && !tripIsActive) {
    clearCalculatedRoute();
  }

  window.clearTimeout(suggestionTimer);
  const query = destinationInput.value.trim();
  if (query.length < 3) {
    closeDestinationSuggestions();
    return;
  }

  suggestionTimer = window.setTimeout(() => searchDestinationSuggestions(query), 250);
}

function handleDestinationKeydown(event) {
  if (destinationSuggestions.classList.contains('d-none') || suggestionItems.length === 0) {
    return;
  }

  if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
    event.preventDefault();
    const direction = event.key === 'ArrowDown' ? 1 : -1;
    activeSuggestionIndex = (activeSuggestionIndex + direction + suggestionItems.length) % suggestionItems.length;
    [...destinationSuggestions.querySelectorAll('[role="option"]')].forEach((option, index) => {
      const isActive = index === activeSuggestionIndex;
      option.setAttribute('aria-selected', String(isActive));
      if (isActive) {
        destinationInput.setAttribute('aria-activedescendant', option.id);
        option.scrollIntoView({ block: 'nearest' });
      }
    });
  } else if (event.key === 'Enter' && activeSuggestionIndex >= 0) {
    event.preventDefault();
    chooseDestination(suggestionItems[activeSuggestionIndex]);
  } else if (event.key === 'Escape') {
    closeDestinationSuggestions();
  }
}

async function drawRoute(event) {
  event.preventDefault();
  const originText = originInput.value.trim();
  const destinationText = destinationInput.value.trim();
  if (!destinationText) {
    setRouteStatus('Ingresa el destino del cliente.', true);
    return;
  }
  if (originMode === 'manual' && !originText) {
    setRouteStatus('Ingresa el punto de partida del cliente.', true);
    originInput.focus();
    return;
  }
  if (originMode === 'gps' && !lastKnownLocation) {
    setRouteStatus('Esperando la ubicación del vehículo. Puedes cambiar el origen para escribir una dirección.', true);
    return;
  }

  routeButton.disabled = true;
  routeButton.textContent = 'Buscando ruta…';
  setRouteStatus('Buscando los lugares y calculando la ruta…');

  try {
    const origin = originMode === 'gps'
      ? (originCoordinates || lastKnownLocation)
      : await geocodeAddress(originText);
    const destination = selectedDestination || await geocodeAddress(destinationText);
    const coordinates = `${origin.lon},${origin.lat};${destination.lon},${destination.lat}`;
    const routeResponse = await fetch(
      `https://router.project-osrm.org/route/v1/driving/${coordinates}?overview=full&geometries=geojson&steps=false`
    );
    if (!routeResponse.ok) {
      throw new Error('El servicio de rutas no está disponible. Intenta de nuevo.');
    }

    const routeData = await routeResponse.json();
    const route = routeData.routes && routeData.routes[0];
    if (!route) {
      throw new Error('No encontramos una ruta en auto entre esos lugares.');
    }

    if (activeRoute) {
      routeMap.removeLayer(activeRoute);
    }
    if (originMarker) {
      routeMap.removeLayer(originMarker);
    }
    if (destinationMarker) {
      routeMap.removeLayer(destinationMarker);
    }

    const routePoints = route.geometry.coordinates.map(([longitude, latitude]) => [latitude, longitude]);
    activeRoute = L.polyline(routePoints, { color: '#0875e1', weight: 6, opacity: 0.92 }).addTo(routeMap);
    originMarker = L.marker([origin.lat, origin.lon], { icon: pickupMapIcon }).addTo(routeMap).bindTooltip('Punto de partida');
    destinationMarker = L.marker([destination.lat, destination.lon], { icon: destinationMapIcon }).addTo(routeMap).bindTooltip('Destino');
    routeMap.fitBounds(activeRoute.getBounds(), { padding: [28, 28] });

    const distanceKm = route.distance / 1000;
    document.getElementById('distance').value = distanceKm.toFixed(2);
    document.getElementById('routeDistance').textContent = distanceKm.toFixed(2);
    document.getElementById('routeDuration').textContent = `${Math.round(route.duration / 60)} min`;
    routeSummary.classList.remove('d-none');
    setRouteStatus('Ruta lista. Calculando la tarifa sugerida…');
    calculateFare();
    setRouteStatus('Tarifa lista para presentarla al cliente.');
    if (window.matchMedia('(min-width: 769px)').matches) {
      fareReview.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  } catch (error) {
    setRouteStatus(error.message || 'No se pudo calcular la ruta.', true);
  } finally {
    routeButton.disabled = false;
    routeButton.textContent = 'Trazar ruta';
  }
}

function startLocationTracking() {
  if (!navigator.geolocation) {
    setRouteStatus('Este navegador no permite obtener la ubicación. Escribe el punto de partida.', true);
    return;
  }

  if (locationWatchId !== null) {
    return;
  }

  locationBadge.textContent = 'Buscando ubicación';
  setRouteStatus('Obteniendo ubicación actual…');
  locationWatchId = navigator.geolocation.watchPosition(
    ({ coords }) => {
      lastKnownLocation = { lat: coords.latitude, lon: coords.longitude };
      locationBadge.textContent = 'GPS conectado';
      locationBadge.classList.add('is-connected');
      if (originMode === 'gps') {
        originInput.value = 'Mi ubicación actual';
        if (!activeRoute && !tripIsActive) {
          originCoordinates = lastKnownLocation;
          setRouteStatus('Ubicación actualizada. Ingresa el destino del cliente.');
        }
      }
      if (currentLocationMarker) {
        currentLocationMarker.setLatLng([coords.latitude, coords.longitude]);
      } else {
        currentLocationMarker = L.circleMarker([coords.latitude, coords.longitude], {
          radius: 8,
          color: '#fff',
          weight: 3,
          fillColor: '#1687f8',
          fillOpacity: 1,
          className: 'current-location-dot',
        }).addTo(routeMap).bindTooltip('Tu ubicación');
        if (!activeRoute && !tripIsActive) {
          routeMap.setView([coords.latitude, coords.longitude], 14);
        }
      }
      if (tripIsActive) {
        routeMap.panTo([coords.latitude, coords.longitude]);
      }
    },
    (error) => {
      locationWatchId = null;
      locationBadge.textContent = 'GPS no disponible';
      locationBadge.classList.remove('is-connected');
      if (!window.isSecureContext) {
        setRouteStatus('El navegador no permite ubicación en este sitio porque necesita HTTPS.', true);
      } else if (error.code === error.PERMISSION_DENIED) {
        setRouteStatus('El navegador denegó la ubicación. Permite el acceso en la configuración del sitio.', true);
      } else if (error.code === error.POSITION_UNAVAILABLE) {
        setRouteStatus('El dispositivo no pudo determinar la ubicación. Comprueba el GPS e inténtalo otra vez.', true);
      } else {
        setRouteStatus('La solicitud de ubicación tardó demasiado. Inténtalo otra vez.', true);
      }
    },
    { enableHighAccuracy: true, timeout: 20000, maximumAge: 5000 }
  );
}

function centerOnCurrentLocation() {
  if (!lastKnownLocation) {
    startLocationTracking();
    setRouteStatus('Buscando tu ubicación…');
    return;
  }

  routeMap.setView([lastKnownLocation.lat, lastKnownLocation.lon], 16, { animate: true });
}

function toggleOriginMode() {
  if (originMode === 'gps') {
    originMode = 'manual';
    routeForm.querySelector('.pickup-field').classList.remove('d-none');
    originCoordinates = null;
    clearCalculatedRoute();
    originInput.readOnly = false;
    originInput.value = '';
    originInput.placeholder = 'Dirección de partida';
    useLocationBtn.textContent = 'Usar mi ubicación';
    setRouteStatus('Escribe el punto de partida del cliente.');
    originInput.focus();
    return;
  }

  originMode = 'gps';
  routeForm.querySelector('.pickup-field').classList.add('d-none');
  originInput.readOnly = true;
  originInput.placeholder = 'Esperando ubicación...';
  originInput.value = lastKnownLocation ? 'Mi ubicación actual' : '';
  originCoordinates = lastKnownLocation;
  useLocationBtn.textContent = 'Cambiar origen';
  startLocationTracking();
}

function calculateFare(event) {
  event?.preventDefault();

  const distance = Number(document.getElementById('distance').value) || 0;
  const waitingMinutes = Number(document.getElementById('waitingMinutes').value) || 0;
  const terrainFactor = Number(document.getElementById('terrain').value) || 1;
  const fuelFactor = Number(document.getElementById('fuelFactor').value) || 1;
  const nightMultiplier = Number(document.getElementById('nightMultiplier').value) || 1;
  const tripType = document.getElementById('tripType').value;

  const baseFare = Number(document.getElementById('baseFare').value) || 0;
  const perKmRate = Number(document.getElementById('perKmRate').value) || 0;
  const waitingRate = Number(document.getElementById('waitingRate').value) || 0;
  const airportFee = Number(document.getElementById('airportFee').value) || 0;

  const distanceCharge = distance * perKmRate * fuelFactor;
  const waitingCharge = waitingMinutes * waitingRate;
  const extraCharge = tripType === 'airport' ? airportFee : tripType === 'night' ? airportFee * 0.5 : 0;
  const terrainCharge = distance * perKmRate * (terrainFactor - 1) * fuelFactor;

  const total = (baseFare + distanceCharge + waitingCharge + terrainCharge + extraCharge) * nightMultiplier;

  document.getElementById('baseResult').textContent = formatMoney(baseFare);
  document.getElementById('distanceResult').textContent = formatMoney(distanceCharge);
  document.getElementById('terrainResult').textContent = formatMoney(terrainCharge);
  document.getElementById('waitingResult').textContent = formatMoney(waitingCharge);
  document.getElementById('extraResult').textContent = formatMoney(extraCharge);
  document.getElementById('totalFare').textContent = formatMoney(total);
  showTripDetails();
}

function hideTripDetails() {
  if (!activeRoute || tripIsActive) {
    return;
  }

  const isMobile = window.matchMedia('(max-width: 768px)').matches;
  tripPlanner.classList.add('trip-details-collapsed');
  tripDetailsToggleBtn.className = 'btn btn-light trip-details-toggle trip-details-toggle-expanded d-flex align-items-center justify-content-center position-absolute top-0 start-50 translate-middle-x';
  tripDetailsToggleBtn.setAttribute('aria-label', 'Mostrar tarifa y destino');
  tripDetailsToggleBtn.title = 'Mostrar tarifa y destino';
  tripDetailsToggleBtn.setAttribute('aria-expanded', 'false');
  tripDetailsToggleBtn.querySelector('i').className = isMobile ? 'bi bi-chevron-up d-none' : 'bi bi-chevron-up';
  tripDetailsToggleBtn.querySelector('.trip-details-toggle-label').textContent = 'Mostrar tarifa y destino';
  document.body.classList.remove('fare-open');

  if (isMobile) {
    fareReview.classList.remove('d-none');
    fareReview.classList.add('fare-review-collapsed');
    routeForm.classList.add('route-form-sliding-up');
    fareReview.style.removeProperty('transform');
    routeForm.style.removeProperty('transform');
  } else {
    routeForm.classList.add('d-none');
    fareReview.classList.add('d-none');
    tripMapStage.append(tripDetailsToggleBtn);
    tripDetailsToggleBtn.className = 'btn btn-light trip-details-toggle trip-details-toggle-collapsed d-flex align-items-center justify-content-center position-absolute top-0 end-0 m-2 shadow-sm';
  }
}

function showTripDetails(fromGesture = false) {
  if (tripIsActive) {
    return;
  }

  const isMobile = window.matchMedia('(max-width: 768px)').matches;
  tripPlanner.classList.remove('trip-details-collapsed');
  routeForm.classList.remove('d-none');
  fareReview.classList.remove('d-none');
  if (isMobile) {
    fareReview.classList.remove('fare-review-collapsed');
    fareReview.style.removeProperty('transform');
    if (fromGesture) {
      routeForm.classList.remove('route-form-sliding-up');
      routeForm.style.removeProperty('transform');
    } else {
      routeForm.classList.add('route-form-sliding-up');
      routeForm.style.removeProperty('transform');
      window.requestAnimationFrame(() => {
        window.requestAnimationFrame(() => {
          routeForm.classList.remove('route-form-sliding-up');
        });
      });
    }
  } else {
    fareReview.classList.remove('fare-review-collapsed');
    if (tripDetailsToggleBtn.parentElement !== fareReview) {
      fareReview.prepend(tripDetailsToggleBtn);
    }
  }
  tripDetailsToggleBtn.className = 'btn btn-light trip-details-toggle trip-details-toggle-expanded d-flex align-items-center justify-content-center position-absolute top-0 start-50 translate-middle-x';
  tripDetailsToggleBtn.setAttribute('aria-label', 'Ocultar tarifa y destino');
  tripDetailsToggleBtn.title = 'Ocultar tarifa y destino';
  tripDetailsToggleBtn.setAttribute('aria-expanded', 'true');
  tripDetailsToggleBtn.querySelector('i').className = 'bi bi-chevron-down d-none d-md-inline';
  tripDetailsToggleBtn.querySelector('.trip-details-toggle-label').textContent = 'Ocultar';
  document.body.classList.add('fare-open');
}

function clearCalculatedRoute() {
  if (activeRoute) {
    routeMap.removeLayer(activeRoute);
    activeRoute = null;
  }
  if (originMarker) {
    routeMap.removeLayer(originMarker);
    originMarker = null;
  }
  if (destinationMarker) {
    routeMap.removeLayer(destinationMarker);
    destinationMarker = null;
  }

  document.getElementById('distance').value = '';
  routeSummary.classList.add('d-none');
  routeForm.classList.remove('route-form-sliding-up');
  fareReview.classList.remove('fare-review-collapsed', 'trip-details-dragging');
  fareReview.style.removeProperty('transform');
  routeForm.classList.remove('trip-details-dragging');
  routeForm.style.removeProperty('transform');
  tripPlanner.classList.remove('trip-details-collapsed');
  routeForm.classList.remove('d-none');
  tripDetailsToggleBtn.classList.add('d-none');
  tripDetailsToggleBtn.setAttribute('aria-expanded', 'true');
  fareReview.classList.add('d-none');
  document.body.classList.remove('fare-open');
}

function startTrip() {
  if (!activeRoute) {
    setRouteStatus('Primero traza una ruta para iniciar el viaje.', true);
    return;
  }

  tripIsActive = true;
  routeForm.classList.remove('route-form-sliding-up');
  fareReview.classList.remove('fare-review-collapsed', 'trip-details-dragging');
  fareReview.style.removeProperty('transform');
  routeForm.classList.remove('trip-details-dragging');
  routeForm.style.removeProperty('transform');
  activeTripDestination.textContent = destinationInput.value.trim();
  document.body.classList.add('trip-active-body');
  document.getElementById('topBar').classList.add('d-none');
  document.getElementById('tripHeading').classList.add('d-none');
  routeForm.classList.add('d-none');
  fareReview.classList.add('d-none');
  tripDetailsToggleBtn.classList.add('d-none');
  tripPlanner.classList.remove('trip-details-collapsed');
  document.body.classList.remove('fare-open');
  tripNavOverlay.classList.remove('d-none');
  document.getElementById('tripMapStage').classList.add('trip-map-fullscreen');
  resizeTripMap();
  startLocationTracking();
}

function endTrip() {
  tripIsActive = false;
  routeForm.classList.remove('route-form-sliding-up');
  fareReview.classList.remove('fare-review-collapsed', 'trip-details-dragging');
  fareReview.style.removeProperty('transform');
  routeForm.classList.remove('trip-details-dragging');
  routeForm.style.removeProperty('transform');
  document.body.classList.remove('trip-active-body');
  document.getElementById('topBar').classList.remove('d-none');
  document.getElementById('tripHeading').classList.remove('d-none');
  routeForm.classList.remove('d-none');
  tripPlanner.classList.remove('trip-details-collapsed');
  tripDetailsToggleBtn.classList.remove('d-none');
  tripNavOverlay.classList.add('d-none');
  document.getElementById('tripMapStage').classList.remove('trip-map-fullscreen');
  fareReview.classList.remove('d-none');
  document.body.classList.add('fare-open');
  resizeTripMap();
}

function editTrip() {
  clearCalculatedRoute();
  destinationInput.focus();
  setRouteStatus('Actualiza el destino y vuelve a trazar la ruta.');
}

function formatMoney(value) {
  return `S/ ${Number(value).toFixed(2)}`;
}

loginForm.addEventListener('submit', handleLogin);
pricingSettingsForm.addEventListener('submit', (event) => event.preventDefault());
document.querySelectorAll('.setting-edit-btn').forEach((button) => {
  button.addEventListener('click', () => toggleSettingEditor(button));
});
authChannelToggle.addEventListener('click', toggleAuthChannel);
showLoginBtn.addEventListener('click', showLogin);
hideLoginBtn.addEventListener('click', returnToTrip);
verifyBtn.addEventListener('click', handleVerification);
routeForm.addEventListener('submit', drawRoute);
useLocationBtn.addEventListener('click', toggleOriginMode);
originInput.addEventListener('input', () => {
  originCoordinates = null;
});
destinationInput.addEventListener('input', handleDestinationInput);
destinationInput.addEventListener('keydown', handleDestinationKeydown);
destinationVoiceBtn.addEventListener('click', toggleDestinationRecording);
document.addEventListener('click', (event) => {
  if (!event.target.closest('.destination-search')) {
    closeDestinationSuggestions();
  }
});
recalculateFareBtn.addEventListener('click', saveRates);
saveRatesBtn.addEventListener('click', saveRates);
startTripBtn.addEventListener('click', startTrip);
endTripBtn.addEventListener('click', endTrip);
editTripBtn.addEventListener('click', editTrip);
tripDetailsToggleBtn.addEventListener('click', () => {
  if (tripDetailsClickSuppressed) {
    tripDetailsClickSuppressed = false;
    return;
  }
  if (tripPlanner.classList.contains('trip-details-collapsed')) {
    showTripDetails();
  } else {
    hideTripDetails();
  }
});
tripDetailsToggleBtn.addEventListener('pointerdown', (event) => {
  if (!window.matchMedia('(max-width: 768px)').matches || tripIsActive) {
    return;
  }

  tripDetailsDrag = {
    startY: event.clientY,
    lastY: event.clientY,
    lastTime: event.timeStamp,
    velocity: 0,
    wasCollapsed: tripPlanner.classList.contains('trip-details-collapsed'),
  };
  fareReview.classList.add('trip-details-dragging');
  routeForm.classList.add('trip-details-dragging');
  try {
    tripDetailsToggleBtn.setPointerCapture(event.pointerId);
  } catch {
    tripDetailsDrag = null;
    fareReview.classList.remove('trip-details-dragging');
    routeForm.classList.remove('trip-details-dragging');
  }
});
tripDetailsToggleBtn.addEventListener('pointermove', (event) => {
  if (!tripDetailsDrag) {
    return;
  }

  const swipeDistance = event.clientY - tripDetailsDrag.startY;
  const elapsed = Math.max(1, event.timeStamp - tripDetailsDrag.lastTime);
  tripDetailsDrag.velocity = (event.clientY - tripDetailsDrag.lastY) / elapsed;
  tripDetailsDrag.lastY = event.clientY;
  tripDetailsDrag.lastTime = event.timeStamp;

  if (tripDetailsDrag.wasCollapsed) {
    const collapsedOffset = Math.max(0, fareReview.offsetHeight - 48);
    const offset = Math.max(0, Math.min(collapsedOffset, collapsedOffset + swipeDistance));
    const formHeight = routeForm.offsetHeight;
    const formStartOffset = -formHeight - 16;
    const formProgress = Math.max(0, Math.min(formHeight + 16, -swipeDistance));
    fareReview.style.transform = `translateY(${offset}px)`;
    routeForm.classList.remove('d-none');
    routeForm.style.transform = `translateY(${formStartOffset + formProgress}px)`;
  } else {
    const offset = Math.max(0, Math.min(fareReview.offsetHeight, swipeDistance));
    fareReview.style.transform = `translateY(${offset}px)`;
    routeForm.style.transform = `translateY(-${Math.min(routeForm.offsetHeight, offset)}px)`;
  }

  event.preventDefault();
});
tripDetailsToggleBtn.addEventListener('pointerup', (event) => {
  if (!tripDetailsDrag) {
    return;
  }

  const drag = tripDetailsDrag;
  const swipeDistance = event.clientY - drag.startY;
  const threshold = Math.min(90, Math.max(48, fareReview.offsetHeight * 0.28));
  const shouldOpen = drag.wasCollapsed && (swipeDistance < -threshold || drag.velocity < -0.55);
  const shouldClose = !drag.wasCollapsed && (swipeDistance > threshold || drag.velocity > 0.55);
  tripDetailsDrag = null;
  fareReview.classList.remove('trip-details-dragging');
  routeForm.classList.remove('trip-details-dragging');

  if (shouldOpen || shouldClose) {
    tripDetailsClickSuppressed = true;
    window.setTimeout(() => {
      tripDetailsClickSuppressed = false;
    }, 500);
    if (shouldOpen) {
      showTripDetails(true);
    } else {
      hideTripDetails();
    }
  }

  window.requestAnimationFrame(() => {
    fareReview.style.removeProperty('transform');
    routeForm.style.removeProperty('transform');
  });
});
tripDetailsToggleBtn.addEventListener('pointercancel', () => {
  tripDetailsDrag = null;
  fareReview.classList.remove('trip-details-dragging');
  routeForm.classList.remove('trip-details-dragging');
  fareReview.style.removeProperty('transform');
  routeForm.style.removeProperty('transform');
});
centerLocationBtn.addEventListener('click', centerOnCurrentLocation);
window.addEventListener('resize', () => routeMap.invalidateSize());

populateRates();
startLocationTracking();
