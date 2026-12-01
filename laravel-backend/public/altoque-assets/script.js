const authView = document.getElementById('authView');
const appView = document.getElementById('appView');
const showLoginBtn = document.getElementById('showLoginBtn');
const hideLoginBtn = document.getElementById('hideLoginBtn');
const pricingSettingsForm = document.getElementById('pricingSettingsForm');
const menuPanelButtons = document.querySelectorAll('[data-menu-panel]');
const menuPanels = document.querySelectorAll('[data-menu-content]');
const tripHistoryList = document.getElementById('tripHistoryList');
const circuitMessage = document.getElementById('circuitMessage');
const circuitBoardGrid = document.getElementById('circuitBoardGrid');
const circuitJoinBtn = document.getElementById('circuitJoinBtn');
const circuitLeaveBtn = document.getElementById('circuitLeaveBtn');
const walletConnectionStatus = document.getElementById('walletConnectionStatus');
const walletPublicAddress = document.getElementById('walletPublicAddress');
const connectWalletBtn = document.getElementById('connectWalletBtn');
const disconnectWalletBtn = document.getElementById('disconnectWalletBtn');
const availabilityToggle = document.getElementById('availabilityToggle');
const availabilityStatus = document.getElementById('availabilityStatus');
const nearbyTaxisBadge = document.getElementById('nearbyTaxisBadge');
const requestRideBtn = document.getElementById('requestRideBtn');
const fareRequestRideBtn = document.getElementById('fareRequestRideBtn');
const passengerFareOfferSelect = document.getElementById('passengerFareOfferSelect');
const passengerFareCustomWrap = document.getElementById('passengerFareCustomWrap');
const driverRequestSheet = document.getElementById('driverRequestSheet');
const driverRequestSheetBody = document.getElementById('driverRequestSheetBody');
const driverRequestSheetClose = document.getElementById('driverRequestSheetClose');
const circuitRideToggle = document.getElementById('circuitRideToggle');
const circuitMapBadge = document.getElementById('circuitMapBadge');
const circuitRideJoinBtn = document.getElementById('circuitRideJoinBtn');
const circuitRideJoinPrompt = document.getElementById('circuitRideJoinPrompt');
const circuitRideOptions = document.getElementById('circuitRideOptions');
const circuitLevelSelect = document.getElementById('circuitLevelSelect');
const circuitStopPreview = document.getElementById('circuitStopPreview');
const circuitRideStatus = document.getElementById('circuitRideStatus');
const circuitRidePicker = document.getElementById('circuitRidePicker');
const circuitRideCloseBtn = document.getElementById('circuitRideCloseBtn');
const circuitMenuPlanBtn = document.getElementById('circuitMenuPlanBtn');
const incomingRides = document.getElementById('incomingRides');
const activeRidePanel = document.getElementById('activeRidePanel');
const activeRideSummary = document.getElementById('activeRideSummary');
const activeCircuitStops = document.getElementById('activeCircuitStops');
const rideStatusBadge = document.getElementById('rideStatusBadge');
const rideCenterMessage = document.getElementById('rideCenterMessage');
const startRideBtn = document.getElementById('startRideBtn');
const completeRideBtn = document.getElementById('completeRideBtn');
const cancelRideBtn = document.getElementById('cancelRideBtn');
const rideChat = document.getElementById('rideChat');
const rideIdleHint = document.getElementById('rideIdleHint');
const rideMessages = document.getElementById('rideMessages');
const rideMessageForm = document.getElementById('rideMessageForm');
const rideMessageInput = document.getElementById('rideMessageInput');
const rideOffersPanel = document.getElementById('rideOffersPanel');
const rideOfferList = document.getElementById('rideOfferList');
const rideOffersMeta = document.getElementById('rideOffersMeta');
const passengerOfferForm = document.getElementById('passengerOfferForm');
const passengerOfferInput = document.getElementById('passengerOfferInput');
const passengerOfferSelect = document.getElementById('passengerOfferSelect');
const passengerOfferCustomWrap = document.getElementById('passengerOfferCustomWrap');
const passengerOfferHint = document.getElementById('passengerOfferHint');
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
const circuitFareSummary = document.getElementById('circuitFareSummary');
const circuitFareTitle = document.getElementById('circuitFareTitle');
const circuitFareStops = document.getElementById('circuitFareStops');
const tripNavOverlay = document.getElementById('tripNavOverlay');
const activeTripDestination = document.getElementById('activeTripDestination');
const startTripBtn = document.getElementById('startTripBtn');
const endTripBtn = document.getElementById('endTripBtn');
const editTripBtn = document.getElementById('editTripBtn');
let originCoordinates = null;
let lastKnownLocation = null;
let originMode = 'gps';
let locationWatchId = null;
let originMarker = null;
let destinationMarker = null;
let circuitStopMarkers = [];
let currentLocationMarker = null;
let activeRoute = null;
let tripIsActive = false;
let driverIsAvailable = false;
let lastLocationHeartbeat = 0;
let lastNearbyTaxiLookup = 0;
let lastLocationFixAt = 0;
let availabilityHeartbeatTimer = null;
let currentRide = null;
let ridePollTimer = null;
let openDriverOfferRideId = null;
let seenRideRequestIds = new Set();
let routeCalculating = false;
const PRICE_PRESETS = [-30, -20, -10, 0, 10, 20, 30, 50];
const declinedRideIds = new Set();
let driverRideMarker = null;
let nearbyTaxiMarkers = [];
let lastNearbyTaxis = [];
let passengerPickupMarker = null;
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
let routeSnapshot = null;
let currentFare = 0;
let tripSavePromise = null;
const geocodeCache = new Map();
const suggestionCache = new Map();

const routeMap = new maplibregl.Map({
  container: 'routeMap',
  style: 'https://tiles.openfreemap.org/styles/positron',
  center: [-71.96746, -13.53195],
  zoom: 13,
  attributionControl: false,
});
routeMap.addControl(new maplibregl.AttributionControl({ compact: false, customAttribution: '&copy; OpenStreetMap contributors' }));
routeMap.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-left');
const mapReady = new Promise((resolve) => routeMap.once('load', resolve));
const EMPTY_GEOJSON = { type: 'FeatureCollection', features: [] };
routeMap.on('load', () => {
  routeMap.addSource('route-outbound', { type: 'geojson', data: EMPTY_GEOJSON });
  routeMap.addSource('route-return', { type: 'geojson', data: EMPTY_GEOJSON });
  routeMap.addLayer({ id: 'route-return-line', type: 'line', source: 'route-return', layout: { 'line-cap': 'round', 'line-join': 'round' }, paint: { 'line-color': '#ffb703', 'line-width': 4, 'line-opacity': 0.95 } });
  routeMap.addLayer({ id: 'route-outbound-casing', type: 'line', source: 'route-outbound', layout: { 'line-cap': 'round', 'line-join': 'round' }, paint: { 'line-color': '#8a5a00', 'line-width': 0, 'line-opacity': 0.9 } });
  routeMap.addLayer({ id: 'route-outbound-line', type: 'line', source: 'route-outbound', layout: { 'line-cap': 'round', 'line-join': 'round' }, paint: { 'line-color': '#0875e1', 'line-width': 6, 'line-opacity': 0.95 } });
  applyAltoquePalette();
});

const MAP_PALETTES = {
  // Daytime palette used in game (circuit) mode.
  game: {
    land: '#F2D8C2',
    roadSide: '#C9CBCE',
    roadMain: '#8E9196',
    roadHighway: '#5C5F64',
    roadCasing: '#7D7872',
    rail: '#3A3F44',
    water: '#4FBBCB',
    park: '#A9C9A1',
    building: '#C9D5DF',
    label: '#242B32',
    halo: '#FFFFFF',
  },
  // Dark futuristic palette for regular mode at night.
  night: {
    land: '#07111F',
    residential: '#0B1729',
    park: '#11402F',
    building: '#11223A',
    buildingOutline: '#1E3A5F',
    water: '#06283A',
    waterway: '#1B6F8F',
    highway: '#2BA8C9',
    primary: '#1F6F8F',
    minor: '#4A5D75',
    casing: '#0A1A2E',
    motorwayCasing: '#0E3B52',
    rail: '#3B4A60',
    boundary: '#2A3B55',
    label: '#9EEBFF',
    halo: '#07111F',
  },
  // Light palette for regular mode during the day.
  day: {
    land: '#E2F0EA',
    residential: '#D3E8DD',
    park: '#7FC48A',
    building: '#CDBBA6',
    buildingOutline: '#9C8A76',
    water: '#5BAEE0',
    waterway: '#2F86C8',
    highway: '#4FA3D9',
    primary: '#3FBF9A',
    minor: '#FFFFFF',
    casing: '#9FC2D6',
    motorwayCasing: '#2E6F9E',
    rail: '#5C7A8A',
    boundary: '#6FA88A',
    label: '#1F4A5C',
    halo: '#F2FAF6',
  },
};
let appliedMapPalette = null;
let mapTheme = document.documentElement.dataset.uiTheme === 'night' ? 'night' : 'day';

// Base style values are captured once so they can be restored when switching modes.
const originalMapPaint = new Map();

function originalPaint(id, property) {
  const key = `${id}|${property}`;
  if (!originalMapPaint.has(key)) {
    try {
      originalMapPaint.set(key, { id, property, value: routeMap.getPaintProperty(id, property) });
    } catch (error) {
      return undefined;
    }
  }
  return originalMapPaint.get(key).value;
}

function setMapPaint(id, property, value) {
  originalPaint(id, property);
  try {
    routeMap.setPaintProperty(id, property, value);
  } catch (error) {
    // Layer or property missing from the style; skip it.
  }
}

function restoreMapPaint() {
  originalMapPaint.forEach(({ id, property, value }) => {
    try {
      routeMap.setPaintProperty(id, property, value);
    } catch (error) {
      // Layer missing from the style; skip it.
    }
  });
  originalMapPaint.clear();
}

// Scales a line width, including zoom interpolations, without nesting zoom expressions.
function scaledWidth(original, factor) {
  if (original === undefined) return factor;
  if (typeof original === 'number') return original * factor;
  if (!Array.isArray(original) || original[0] !== 'interpolate') return original;
  const scaled = original.slice(0, 3);
  for (let i = 3; i + 1 < original.length; i += 2) {
    if (typeof original[i + 1] !== 'number') return original;
    scaled.push(original[i], original[i + 1] * factor);
  }
  return scaled;
}

function thinLine(id, factor) {
  setMapPaint(id, 'line-width', scaledWidth(originalPaint(id, 'line-width'), factor));
}

function applyAltoquePalette() {
  if (!routeMap.getStyle()) return;
  const key = document.body.classList.contains('circuit-ride-mode') && mapTheme === 'day' ? 'game' : mapTheme;
  if (key === appliedMapPalette) return;
  appliedMapPalette = key;
  restoreMapPaint();
  const palette = MAP_PALETTES[key];
  routeMap.getStyle().layers.forEach((layer) => {
    if (key === 'game') paintGameLayer(layer, palette);
    else paintRegularLayer(layer, palette);
  });
}

function setMapTheme(theme) {
  mapTheme = theme;
  applyAltoquePalette();
}

// Game mode keeps the palette that was approved earlier.
function paintGameLayer(layer, palette) {
  const sourceLayer = layer['source-layer'];
  const filter = JSON.stringify(layer.filter || []);
  if (layer.type === 'background') setMapPaint(layer.id, 'background-color', palette.land);
  else if (layer.type === 'symbol') {
    setMapPaint(layer.id, 'text-color', palette.label);
    setMapPaint(layer.id, 'text-halo-color', palette.halo);
  }
  else if (layer.type === 'fill' && sourceLayer === 'water') setMapPaint(layer.id, 'fill-color', palette.water);
  else if (layer.type === 'fill' && sourceLayer === 'park') setMapPaint(layer.id, 'fill-color', palette.park);
  else if (layer.type === 'fill' && sourceLayer === 'building') {
    setMapPaint(layer.id, 'fill-color', palette.building);
    routeMap.setLayerZoomRange(layer.id, 15, 24);
  } else if (layer.type === 'line' && sourceLayer === 'waterway') setMapPaint(layer.id, 'line-color', palette.water);
  else if (layer.type === 'line' && sourceLayer === 'transportation') {
    const isMotorway = /motorway|trunk/.test(layer.id) || /motorway|trunk/.test(filter);
    const isMain = /primary|secondary|tertiary/.test(layer.id) || /primary|secondary|tertiary/.test(filter);
    if (layer.id.includes('casing') || layer.id.includes('outline')) {
      setMapPaint(layer.id, 'line-color', isMotorway ? palette.roadCasing : palette.roadSide);
    } else if (filter.includes('"rail"')) {
      setMapPaint(layer.id, 'line-color', palette.rail);
      setMapPaint(layer.id, 'line-dasharray', [3, 2]);
    } else if (isMotorway) setMapPaint(layer.id, 'line-color', palette.roadHighway);
    else if (isMain) setMapPaint(layer.id, 'line-color', palette.roadMain);
    else setMapPaint(layer.id, 'line-color', palette.roadSide);
  }
}

// Regular mode recolors every positron layer type so no default grey is left on top.
function paintRegularLayer(layer, palette) {
  const id = layer.id;
  const sourceLayer = layer['source-layer'];
  const filter = JSON.stringify(layer.filter || []);
  const isMotorway = /motorway|trunk/.test(id) || /motorway|trunk/.test(filter);
  const isMain = /primary|secondary|tertiary|major/.test(id) || /primary|secondary|tertiary/.test(filter);
  const roadFactor = isMotorway ? 0.5 : isMain ? 0.4 : 0.3;

  if (layer.type === 'background') setMapPaint(id, 'background-color', palette.land);
  else if (layer.type === 'symbol') {
    setMapPaint(id, 'text-color', palette.label);
    setMapPaint(id, 'text-halo-color', palette.halo);
  } else if (layer.type === 'fill') {
    if (sourceLayer === 'water') setMapPaint(id, 'fill-color', palette.water);
    else if (sourceLayer === 'park' || sourceLayer === 'landcover') setMapPaint(id, 'fill-color', palette.park);
    else if (sourceLayer === 'building') {
      setMapPaint(id, 'fill-color', palette.building);
      setMapPaint(id, 'fill-outline-color', palette.buildingOutline);
      routeMap.setLayerZoomRange(id, 15, 24);
    } else if (sourceLayer === 'landuse' || sourceLayer === 'aeroway' || sourceLayer === 'transportation') {
      setMapPaint(id, 'fill-color', palette.residential);
    }
  } else if (layer.type === 'line') {
    if (sourceLayer === 'waterway') setMapPaint(id, 'line-color', palette.waterway);
    else if (sourceLayer === 'aeroway') setMapPaint(id, 'line-color', palette.residential);
    else if (sourceLayer === 'boundary') setMapPaint(id, 'line-color', palette.boundary);
    else if (sourceLayer === 'transportation') {
      if (id.includes('casing') || id.includes('outline')) {
        setMapPaint(id, 'line-color', isMotorway ? palette.motorwayCasing : palette.casing);
        thinLine(id, roadFactor);
      } else if (/rail/.test(id) || filter.includes('"rail"')) {
        setMapPaint(id, 'line-color', id.includes('dashline') ? palette.land : palette.rail);
        thinLine(id, 0.35);
      } else {
        setMapPaint(id, 'line-color', isMotorway ? palette.highway : isMain ? palette.primary : palette.minor);
        thinLine(id, roadFactor);
      }
    }
  }
}

const MAP_PIN_HTML = {
  driver: '<span class="map-pin map-pin-driver"><svg viewBox="0 0 40 40" aria-hidden="true"><rect x="16" y="6" width="8" height="4" rx="1.2" fill="#fff"/><rect x="12" y="10" width="16" height="10" rx="4" fill="#0875e1" stroke="#fff" stroke-width="1.5"/><rect x="7" y="17" width="26" height="15" rx="5" fill="#0875e1" stroke="#fff" stroke-width="1.5"/><rect x="3.5" y="19" width="3.5" height="5" rx="1.5" fill="#0875e1" stroke="#fff" stroke-width="1.2"/><rect x="33" y="19" width="3.5" height="5" rx="1.5" fill="#0875e1" stroke="#fff" stroke-width="1.2"/><rect x="14" y="12" width="12" height="5" rx="1.5" fill="#cfe8ff"/><circle cx="12.5" cy="25.5" r="2.2" fill="#cfe8ff"/><circle cx="27.5" cy="25.5" r="2.2" fill="#cfe8ff"/><rect x="16" y="24.5" width="8" height="2.5" rx="1.2" fill="#0a1a2e"/><rect x="9" y="30" width="4.5" height="5.5" rx="1.5" fill="#0a1a2e"/><rect x="26.5" y="30" width="4.5" height="5.5" rx="1.5" fill="#0a1a2e"/></svg></span>',
  passenger: '<span class="map-pin map-pin-passenger"><svg viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="18" fill="#ffb703" stroke="#fff" stroke-width="3"/><circle cx="20" cy="15" r="4.5" fill="#0a1a2e"/><path d="M12 29c0-5 3.6-8 8-8s8 3 8 8z" fill="#0a1a2e"/></svg></span>',
};

function createMapMarker({ lngLat, className, html, width, height, anchor, title }) {
  const element = document.createElement('div');
  element.className = className;
  element.innerHTML = html;
  element.style.width = `${width}px`;
  element.style.height = `${height}px`;
  element.title = title;
  return new maplibregl.Marker({ element, anchor }).setLngLat(lngLat).addTo(routeMap);
}

function lineFeatureCollection(coordinates) {
  return { type: 'FeatureCollection', features: [{ type: 'Feature', properties: {}, geometry: { type: 'LineString', coordinates } }] };
}

function boundsFromCoordinates(coordinates) {
  const bounds = new maplibregl.LngLatBounds();
  coordinates.forEach((coordinate) => bounds.extend(coordinate));
  return bounds;
}

function clearRouteOverlay() {
  activeRoute = null;
  routeMap.getSource('route-outbound')?.setData(EMPTY_GEOJSON);
  routeMap.getSource('route-return')?.setData(EMPTY_GEOJSON);
  originMarker?.remove();
  originMarker = null;
  destinationMarker?.remove();
  destinationMarker = null;
}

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
const recommendedRates = window.ALTOQUE_CONFIG.recommendation;
let accountPreferences = null;
let accountRatesReady = !window.ALTOQUE_CONFIG.userId;

function getStoredRates() {
  const saved = localStorage.getItem('taxiRates');
  return saved ? { ...defaultRates, ...JSON.parse(saved) } : defaultRates;
}

async function saveRates() {
  if (window.ALTOQUE_CONFIG.userId && !accountRatesReady) {
    setRouteStatus('No se pudieron cargar las tarifas de tu cuenta. Recarga la página.', true);
    return;
  }
  if (!pricingSettingsForm.reportValidity()) return;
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

  const status = document.getElementById('settingsStatus');
  saveRatesBtn.disabled = true;
  recalculateFareBtn.disabled = true;
  try {
    if (window.ALTOQUE_CONFIG.userId) {
      await rideRequest(window.ALTOQUE_CONFIG.preferenceRatesUrl, { method: 'PUT', body: JSON.stringify(rates) });
      accountPreferences.driverRates = rates;
    } else {
      localStorage.setItem('taxiRates', JSON.stringify(rates));
    }
  } catch (error) {
    status.textContent = error.message || 'No se pudieron guardar las tarifas.';
    status.classList.add('text-danger');
    if (accountPreferences?.driverRates) populateRates(accountPreferences.driverRates);
    return;
  } finally {
    saveRatesBtn.disabled = false;
    recalculateFareBtn.disabled = false;
  }
  updateSettingSummaries(rates);
  meterRender();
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
  const settingsStatus = document.getElementById('settingsStatus');
  if (settingsStatus) {
    settingsStatus.classList.remove('text-danger');
    settingsStatus.textContent = activeRoute
      ? 'Ajustes guardados. La tarifa se actualizó.'
      : 'Ajustes guardados.';
  }
}

function populateRates(rates = getStoredRates()) {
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
  meterRender();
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
  window.setTimeout(() => routeMap.resize(), 0);
}

function showLogin() {
  closeProfilePage();
  appView.classList.add('d-none');
  authView.classList.remove('d-none');
}

function returnToTrip() {
  authView.classList.add('d-none');
  appView.classList.remove('d-none');
  window.setTimeout(() => routeMap.resize(), 0);
}

function resizeTripMap() {
  window.setTimeout(() => {
    routeMap.resize();
    if (activeRoute) {
      routeMap.fitBounds(activeRoute.bounds, { padding: 32 });
    }
  }, 150);
}

function jsonHeaders() {
  return {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-CSRF-TOKEN': window.ALTOQUE_CONFIG.csrfToken,
  };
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
    const response = await fetch(`${window.ALTOQUE_CONFIG.destinationSuggestionsUrl}?${params}`, {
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
    const response = await fetch(window.ALTOQUE_CONFIG.transcribeDestinationUrl, {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': window.ALTOQUE_CONFIG.csrfToken },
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

async function fetchDrivingRoute(points) {
  const coordinates = points
    .map((point) => `${point.lon ?? point.longitude},${point.lat ?? point.latitude}`)
    .join(';');
  const response = await fetch(
    `https://router.project-osrm.org/route/v1/driving/${coordinates}?overview=full&geometries=geojson&steps=false`
  );
  if (!response.ok) {
    throw new Error('El servicio de rutas no está disponible. Intenta de nuevo.');
  }
  const data = await response.json();
  const route = data.routes && data.routes[0];
  if (!route) {
    throw new Error('No encontramos una ruta en auto entre esos lugares.');
  }
  return route;
}

// Picks the shortest detour that still stays clear of the outbound road.
function findReturnViaPoint(origin, lastStop, outboundCoordinates) {
  const gapKm = distanceBetweenCoordinates(origin, lastStop);
  const offsetKm = Math.min(0.5, Math.max(0.2, gapKm * 0.12));
  const midLat = (origin.lat + lastStop.lat) / 2;
  const midLon = (origin.lon + lastStop.lon) / 2;
  const outboundPoints = outboundCoordinates.map(([lon, lat]) => ({ lat, lon }));
  let best = null;
  for (let step = 0; step < 12; step += 1) {
    const angle = (step / 12) * 2 * Math.PI;
    const candidate = {
      lat: midLat + (offsetKm * Math.cos(angle)) / 111,
      lon: midLon + (offsetKm * Math.sin(angle)) / (111 * Math.cos((midLat * Math.PI) / 180)),
    };
    const clearance = Math.min(...outboundPoints.map((point) => distanceBetweenCoordinates(candidate, point)));
    const detour = distanceBetweenCoordinates(lastStop, candidate) + distanceBetweenCoordinates(candidate, origin);
    const score = detour + Math.max(0, 0.15 - clearance) * 20;
    if (!best || score < best.score) best = { lat: candidate.lat, lon: candidate.lon, score };
  }
  return { lat: best.lat, lon: best.lon };
}

async function drawRoute(event) {
  event.preventDefault();
  if (!accountRatesReady) {
    setRouteStatus('No se pudieron cargar las tarifas de tu cuenta. Recarga la página.', true);
    return;
  }
  if (window.ALTOQUE_CONFIG.userRole === 'passenger' && routeSnapshot) {
    requestRide();
    return;
  }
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

  routeCalculating = true;
  routeButton.disabled = true;
  routeButton.textContent = 'Buscando ruta…';
  setRouteStatus('Buscando los lugares y calculando la ruta…');

  try {
    const origin = originMode === 'gps'
      ? (originCoordinates || lastKnownLocation)
      : await geocodeAddress(originText);
    const destination = selectedDestination || await geocodeAddress(destinationText);
    const selectedCircuit = circuitRideToggle?.checked ? getSelectedCircuitLevel() : null;
    if (circuitRideToggle?.checked && !selectedCircuit) {
      throw new Error('Selecciona un nivel de circuito desbloqueado antes de calcular la tarifa.');
    }
    const circuitStops = selectedCircuit?.stops || [];
    setCircuitMapMode(Boolean(selectedCircuit));
    const outboundRoute = await fetchDrivingRoute(selectedCircuit ? [origin, ...circuitStops] : [origin, destination]);
    const lastStop = selectedCircuit ? { lat: circuitStops.at(-1).latitude, lon: circuitStops.at(-1).longitude } : null;
    const returnVia = selectedCircuit ? findReturnViaPoint(origin, lastStop, outboundRoute.geometry.coordinates) : null;
    const returnRoute = selectedCircuit ? await fetchDrivingRoute([lastStop, returnVia, origin]) : null;
    const route = {
      distance: outboundRoute.distance + (returnRoute?.distance ?? 0),
      duration: outboundRoute.duration + (returnRoute?.duration ?? 0),
    };

    await mapReady;
    clearRouteOverlay();
    const routeCoordinates = [...outboundRoute.geometry.coordinates, ...(returnRoute?.geometry.coordinates || [])];
    routeMap.getSource('route-outbound').setData(lineFeatureCollection(outboundRoute.geometry.coordinates));
    routeMap.getSource('route-return').setData(returnRoute ? lineFeatureCollection(returnRoute.geometry.coordinates) : EMPTY_GEOJSON);
    routeMap.setPaintProperty('route-outbound-line', 'line-color', selectedCircuit ? '#ffd60a' : '#0875e1');
    routeMap.setPaintProperty('route-outbound-line', 'line-width', selectedCircuit ? 7 : 6);
    routeMap.setPaintProperty('route-outbound-casing', 'line-width', selectedCircuit ? 11 : 0);
    routeMap.setPaintProperty('route-return-line', 'line-color', selectedCircuit ? '#36d8c6' : '#ffb703');
    routeMap.setPaintProperty('route-return-line', 'line-width', selectedCircuit ? 5 : 4);
    activeRoute = { bounds: boundsFromCoordinates(routeCoordinates) };
    originMarker = createMapMarker({ lngLat: [origin.lon, origin.lat], className: 'pickup-map-icon', html: '<span></span>', width: 22, height: 22, anchor: 'center', title: 'Punto de partida' });
    destinationMarker = createMapMarker({ lngLat: [destination.lon, destination.lat], className: 'destination-map-icon', html: '<i class="bi bi-geo-alt-fill" aria-hidden="true"></i>', width: 34, height: 40, anchor: 'bottom', title: 'Destino' });
    renderCircuitStopMarkers(circuitStops);
    routeMap.fitBounds(activeRoute.bounds, { padding: 28 });

    const distanceKm = route.distance / 1000;
    let officialQuote = null;
    if (window.ALTOQUE_CONFIG.userRole !== 'driver') {
      const quoteUrl = new URL(window.ALTOQUE_CONFIG.fareQuoteUrl, window.location.href);
      quoteUrl.searchParams.set('distance', distanceKm.toFixed(2));
      quoteUrl.searchParams.set('version', String(recommendedRates.version));
      officialQuote = await rideRequest(quoteUrl.toString(), { method: 'GET', headers: { 'Content-Type': undefined } });
    }
    document.getElementById('distance').value = distanceKm.toFixed(2);
    document.getElementById('routeDistance').textContent = distanceKm.toFixed(2);
    document.getElementById('routeDuration').textContent = `${Math.round(route.duration / 60)} min`;
    routeSnapshot = {
      originLabel: originMode === 'gps' ? 'Mi ubicación actual' : originText,
      destinationLabel: destinationText,
      origin,
      destination,
      distanceKm,
      durationMinutes: Math.round(route.duration / 60),
      isCircuitRide: Boolean(selectedCircuit),
      circuitLevel: selectedCircuit?.level ?? null,
      circuitStops,
    };
    circuitFareSummary?.classList.toggle('d-none', !selectedCircuit);
    if (selectedCircuit && circuitFareTitle && circuitFareStops) {
      circuitFareTitle.textContent = `Circuit nivel ${selectedCircuit.level} · ${circuitStops.length} paradas · regreso al punto de partida`;
      circuitFareStops.replaceChildren();
      circuitStops.forEach((stop) => {
        const item = document.createElement('li');
        item.textContent = stop.name;
        circuitFareStops.append(item);
      });
    }
    routeSummary.classList.remove('d-none');
    setRouteStatus('Ruta lista. Calculando la tarifa sugerida…');
    calculateFare();
    if (officialQuote) {
      currentFare = officialQuote.fare;
      document.getElementById('totalFare').textContent = formatMoney(currentFare);
      fillPriceChooser(passengerFareOfferSelect, passengerFareCustomWrap, currentFare, true);
    }
    setRouteStatus(selectedCircuit
      ? `Circuito nivel ${selectedCircuit.level}: ${circuitStops.length} paradas. Tarifa estimada para todo el recorrido.`
      : 'Tarifa lista para presentarla al cliente.');
    if (window.matchMedia('(min-width: 769px)').matches) {
      fareReview.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  } catch (error) {
    setRouteStatus(error.message || 'No se pudo calcular la ruta.', true);
  } finally {
    routeCalculating = false;
    updateRouteButton();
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
      lastLocationFixAt = Date.now();
      meterTrackPosition(coords);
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
        currentLocationMarker.setLngLat([coords.longitude, coords.latitude]);
      } else {
        currentLocationMarker = createMapMarker({
          lngLat: [coords.longitude, coords.latitude],
          className: 'taxi-gps-icon',
          width: 40,
          height: 64,
          anchor: 'center',
          title: 'Tu ubicación',
          html: `<svg viewBox="0 0 40 64" aria-hidden="true"><rect x="6" y="12" width="28" height="46" rx="9" fill="#ffd60a" stroke="#1d3557" stroke-width="2"/><rect x="10" y="20" width="20" height="11" rx="3" fill="#1d3557"/><rect x="10" y="42" width="20" height="9" rx="3" fill="#1d3557" opacity=".6"/><rect x="14" y="3" width="12" height="6" rx="1.5" fill="#fff" stroke="#1d3557" stroke-width="1.2"/><rect x="1" y="18" width="5" height="9" rx="2" fill="#1d3557"/><rect x="34" y="18" width="5" height="9" rx="2" fill="#1d3557"/><rect x="1" y="42" width="5" height="9" rx="2" fill="#1d3557"/><rect x="34" y="42" width="5" height="9" rx="2" fill="#1d3557"/></svg>${MAP_PIN_HTML[window.ALTOQUE_CONFIG.userRole] || MAP_PIN_HTML.passenger}`,
        });
        if (!activeRoute && !tripIsActive) {
          routeMap.jumpTo({ center: [coords.longitude, coords.latitude], zoom: 14 });
        }
      }
      if (Number.isFinite(coords.heading) && (window.ALTOQUE_CONFIG.userRole === 'driver' || document.body.classList.contains('circuit-ride-mode'))) currentLocationMarker.setRotation(coords.heading);
      if (tripIsActive) {
        routeMap.panTo([coords.longitude, coords.latitude]);
      }
      syncOwnTaxiPin();
      if (driverIsAvailable) {
        sendDriverHeartbeat(lastKnownLocation);
      }
      refreshNearbyTaxis();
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

  routeMap.easeTo({ center: [lastKnownLocation.lon, lastKnownLocation.lat], zoom: 16 });
}

function getFreshBrowserLocation() {
  return new Promise((resolve, reject) => {
    if (!navigator.geolocation) {
      reject(new Error('Este navegador no permite obtener la ubicación.'));
      return;
    }

    navigator.geolocation.getCurrentPosition(
      ({ coords }) => resolve({ lat: coords.latitude, lon: coords.longitude }),
      (error) => {
        if (error.code === error.PERMISSION_DENIED) {
          reject(new Error('El navegador bloqueó la ubicación. Permítela en la configuración del sitio.'));
        } else if (lastKnownLocation) {
          resolve(lastKnownLocation);
        } else {
          reject(new Error('No se pudo obtener tu ubicación. Revisa el GPS e inténtalo otra vez.'));
        }
      },
      { enableHighAccuracy: false, timeout: 20000, maximumAge: 60000 }
    );
  });
}

function syncOwnTaxiPin() {
  if (!currentLocationMarker) return;
  const showPin = window.ALTOQUE_CONFIG.userRole !== 'driver' || driverIsAvailable;
  currentLocationMarker.getElement().style.display = showPin ? '' : 'none';
}

function setAvailabilityMessage(message, isError = false) {
  if (!availabilityStatus) return;
  availabilityStatus.textContent = message;
  availabilityStatus.title = message;
  availabilityStatus.classList.toggle('text-danger', isError);
  availabilityStatus.classList.toggle('text-muted', !isError);
}

async function loadDriverAvailability() {
  if (!availabilityToggle) return;

  try {
    const response = await fetch(window.ALTOQUE_CONFIG.driverAvailabilityUrl, {
      headers: { Accept: 'application/json' },
    });
    if (!response.ok) throw new Error('No se pudo cargar la disponibilidad.');

    const result = await response.json();
    driverIsAvailable = Boolean(result.is_available);
    availabilityToggle.checked = driverIsAvailable;
    syncOwnTaxiPin();
    if (driverIsAvailable) startAvailabilityHeartbeat();
    setAvailabilityMessage(driverIsAvailable
      ? 'Disponible. Tu ubicación aproximada se comparte con personas cercanas.'
      : 'Desconectado. Tu ubicación no se comparte.');
  } catch (error) {
    availabilityToggle.checked = false;
    setAvailabilityMessage('No se pudo consultar la disponibilidad. Intenta actualizar.', true);
  }
}

async function updateDriverAvailability() {
  if (!availabilityToggle) return;

  const requestedAvailability = availabilityToggle.checked;
  availabilityToggle.disabled = true;
  setAvailabilityMessage(requestedAvailability ? 'Solicitando ubicación...' : 'Dejando de compartir ubicación...');

  try {
    const location = requestedAvailability ? await getFreshBrowserLocation() : null;
    const response = await fetch(window.ALTOQUE_CONFIG.driverAvailabilityUpdateUrl, {
      method: 'POST',
      headers: jsonHeaders(),
      body: JSON.stringify({
        is_available: requestedAvailability,
        ...(location ? { latitude: location.lat, longitude: location.lon } : {}),
      }),
    });
    const result = await response.json();
    if (!response.ok || !result.success) {
      throw new Error(result.message || 'No se pudo cambiar la disponibilidad.');
    }

    driverIsAvailable = requestedAvailability;
    if (location) {
      lastKnownLocation = location;
      lastLocationFixAt = Date.now();
    }
    availabilityToggle.checked = driverIsAvailable;
    setAvailabilityMessage(driverIsAvailable
      ? 'Disponible. Tu ubicación aproximada se comparte con personas cercanas.'
      : 'Desconectado. Tu ubicación no se comparte.');
    if (driverIsAvailable && location) {
      lastLocationHeartbeat = Date.now();
      startAvailabilityHeartbeat();
    } else {
      lastLocationHeartbeat = 0;
      stopAvailabilityHeartbeat();
    }
    refreshNearbyTaxis(true);
  } catch (error) {
    driverIsAvailable = !requestedAvailability;
    availabilityToggle.checked = driverIsAvailable;
    setAvailabilityMessage(error.message || 'No se pudo cambiar la disponibilidad.', true);
  } finally {
    availabilityToggle.disabled = false;
    syncOwnTaxiPin();
  }
}

function startAvailabilityHeartbeat() {
  if (availabilityHeartbeatTimer !== null) return;
  availabilityHeartbeatTimer = window.setInterval(async () => {
    if (!driverIsAvailable) return;
    try {
      const location = await getFreshBrowserLocation();
      lastKnownLocation = location;
      lastLocationFixAt = Date.now();
      sendDriverHeartbeat(location);
    } catch (error) {
      setAvailabilityMessage(error.message, true);
    }
  }, 15000);
}

function stopAvailabilityHeartbeat() {
  if (availabilityHeartbeatTimer !== null) {
    window.clearInterval(availabilityHeartbeatTimer);
    availabilityHeartbeatTimer = null;
  }
}

async function sendDriverHeartbeat(location) {
  if (!driverIsAvailable || !location || Date.now() - lastLocationHeartbeat < 12000) return;
  lastLocationHeartbeat = Date.now();

  try {
    const response = await fetch(window.ALTOQUE_CONFIG.driverLocationUrl, {
      method: 'POST',
      headers: jsonHeaders(),
      body: JSON.stringify({ latitude: location.lat, longitude: location.lon }),
    });
    if (!response.ok) {
      setAvailabilityMessage('No se pudo actualizar la ubicación. Tu taxi dejará de aparecer si queda sin señal.', true);
    }
  } catch (error) {
    setAvailabilityMessage('Sin conexión para actualizar la ubicación. Se ocultará si la señal no vuelve.', true);
  }
}

function renderNearbyTaxiMarkers() {
  nearbyTaxiMarkers.forEach((marker) => marker.remove());
  nearbyTaxiMarkers = [];
  if (currentRide) return;
  nearbyTaxiMarkers = lastNearbyTaxis.map((taxi) => createMapMarker({
    lngLat: [taxi.longitude, taxi.latitude],
    className: 'nearby-taxi-marker',
    html: MAP_PIN_HTML.driver,
    width: 30,
    height: 30,
    anchor: 'center',
    title: 'Taxi cercano',
  }));
}

async function refreshNearbyTaxis(force = false) {
  if (!lastKnownLocation || !nearbyTaxisBadge) return;
  if (!force && Date.now() - lastNearbyTaxiLookup < 20000) return;
  lastNearbyTaxiLookup = Date.now();

  const params = new URLSearchParams({
    latitude: String(lastKnownLocation.lat),
    longitude: String(lastKnownLocation.lon),
  });

  try {
    const response = await fetch(`${window.ALTOQUE_CONFIG.nearbyTaxisUrl}?${params}`, {
      headers: { Accept: 'application/json' },
    });
    if (!response.ok) throw new Error('Nearby taxi lookup failed.');

    const result = await response.json();
    const taxis = result.taxis || [];
    lastNearbyTaxis = taxis;
    renderNearbyTaxiMarkers();
    nearbyTaxisBadge.textContent = `${taxis.length} ${taxis.length === 1 ? 'taxi disponible' : 'taxis disponibles'}`;
  } catch (error) {
    nearbyTaxisBadge.textContent = 'Taxis cercanos no disponibles';
  }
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
  const isDriver = window.ALTOQUE_CONFIG.userRole === 'driver';
  const rates = isDriver ? {
    waitingMinutes: Number(document.getElementById('waitingMinutes').value) || 0,
    terrainFactor: Number(document.getElementById('terrain').value) || 1,
    fuelFactor: Number(document.getElementById('fuelFactor').value) || 1,
    nightMultiplier: Number(document.getElementById('nightMultiplier').value) || 1,
    tripType: document.getElementById('tripType').value,
    baseFare: Number(document.getElementById('baseFare').value) || 0,
    perKmRate: Number(document.getElementById('perKmRate').value) || 0,
    waitingRate: Number(document.getElementById('waitingRate').value) || 0,
    airportFee: Number(document.getElementById('airportFee').value) || 0,
  } : recommendedRates.rates;
  const { waitingMinutes, terrainFactor, fuelFactor, nightMultiplier, tripType, baseFare, perKmRate, waitingRate, airportFee } = rates;

  const distanceCharge = distance * perKmRate * fuelFactor;
  const waitingCharge = waitingMinutes * waitingRate;
  const extraCharge = tripType === 'airport' ? airportFee : tripType === 'night' ? airportFee * 0.5 : 0;
  const terrainCharge = distance * perKmRate * (terrainFactor - 1) * fuelFactor;

  const total = (baseFare + distanceCharge + waitingCharge + terrainCharge + extraCharge) * nightMultiplier;
  currentFare = total;

  document.getElementById('baseResult').textContent = formatMoney(baseFare);
  document.getElementById('distanceResult').textContent = formatMoney(distanceCharge);
  document.getElementById('terrainResult').textContent = formatMoney(terrainCharge);
  document.getElementById('waitingResult').textContent = formatMoney(waitingCharge);
  document.getElementById('extraResult').textContent = formatMoney(extraCharge);
  document.getElementById('totalFare').textContent = formatMoney(total);
  fillPriceChooser(passengerFareOfferSelect, passengerFareCustomWrap, total, true);
  setRequestRideDisabled(!routeSnapshot);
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
  clearRouteOverlay();
  circuitFareSummary?.classList.add('d-none');

  document.getElementById('distance').value = '';
  routeSnapshot = null;
  setRequestRideDisabled(true);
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
  setCircuitMapMode(Boolean(circuitRideToggle?.checked));
}

function setCircuitMapMode(active) {
  document.body.classList.toggle('circuit-ride-mode', active);
  circuitMapBadge?.classList.toggle('d-none', !active);
  applyAltoquePalette();
  if (active && !routeSnapshot) {
    renderCircuitStopMarkers(getSelectedCircuitLevel()?.stops || []);
  } else if (!active && !routeSnapshot) {
    circuitStopMarkers.forEach((marker) => marker.remove());
    circuitStopMarkers = [];
  }
  syncCircuitDestination();
}

const CIRCUIT_DESTINATION_DETAIL = 'Destino fijado por el nivel del circuito';

function syncCircuitDestination() {
  const level = circuitRideToggle?.checked ? getSelectedCircuitLevel() : null;
  const lastStop = level?.stops?.at(-1) || null;
  const isFixed = Boolean(lastStop);
  const destinationFieldLabel = document.querySelector('label[for="destinationInput"]');
  destinationInput.readOnly = isFixed;
  destinationVoiceBtn.classList.toggle('d-none', isFixed);
  if (destinationFieldLabel) destinationFieldLabel.textContent = isFixed ? 'Destino del circuito' : 'Destino del cliente';

  if (isFixed) {
    const routeNames = level.stops.map((stop) => stop.name).join(' → ');
    selectedDestination = { title: routeNames, lat: lastStop.latitude, lon: lastStop.longitude, detail: CIRCUIT_DESTINATION_DETAIL };
    destinationInput.value = routeNames;
    destinationSelectedDetail.textContent = CIRCUIT_DESTINATION_DETAIL;
    destinationSelectedDetail.classList.remove('d-none');
    closeDestinationSuggestions();
  } else if (selectedDestination?.detail === CIRCUIT_DESTINATION_DETAIL) {
    selectedDestination = null;
    destinationInput.value = '';
    destinationSelectedDetail.textContent = '';
    destinationSelectedDetail.classList.add('d-none');
  }
}

function renderCircuitStopMarkers(stops) {
  circuitStopMarkers.forEach((marker) => marker.remove());
  circuitStopMarkers = stops.map((stop, index) => createMapMarker({
    lngLat: [stop.longitude, stop.latitude],
    className: 'circuit-stop-pin',
    html: `<b>${index + 1}</b>`,
    width: 28,
    height: 28,
    anchor: 'center',
    title: `Parada ${index + 1}: ${stop.name}`,
  }));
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
  tripSavePromise = saveTrip();
}

async function saveTrip() {
  if (!routeSnapshot) {
    return null;
  }

  const { originLabel, destinationLabel, origin, destination, distanceKm, durationMinutes } = routeSnapshot;
  try {
    const response = await fetch(window.ALTOQUE_CONFIG.tripsUrl, {
      method: 'POST',
      headers: jsonHeaders(),
      body: JSON.stringify({
        origin_label: originLabel,
        destination_label: destinationLabel,
        origin_latitude: origin.lat,
        origin_longitude: origin.lon,
        destination_latitude: destination.lat,
        destination_longitude: destination.lon,
        distance_km: distanceKm.toFixed(2),
        duration_minutes: durationMinutes,
        suggested_fare: currentFare.toFixed(2),
      }),
    });
    if (!response.ok) {
      return null;
    }
    const result = await response.json();
    return result.trip?.id ?? null;
  } catch (error) {
    return null;
  }
}

async function completeTrip(savedTripId) {
  const tripId = await savedTripId;
  if (!tripId) {
    return;
  }

  try {
    await fetch(`${window.ALTOQUE_CONFIG.tripsUrl}/${tripId}/complete`, {
      method: 'POST',
      headers: jsonHeaders(),
    });
  } catch (error) {
    // The trip stays marked as started if the request fails.
  }
}

function endTrip() {
  if (tripSavePromise) {
    completeTrip(tripSavePromise);
    tripSavePromise = null;
  }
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

const meterElements = {
  panel: document.getElementById('taxiMeter'),
  modeBtn: document.getElementById('meterModeBtn'),
  closeBtn: document.getElementById('meterCloseBtn'),
  fare: document.getElementById('meterFare'),
  distance: document.getElementById('meterDistance'),
  time: document.getElementById('meterTime'),
  status: document.getElementById('meterStatus'),
  start: document.getElementById('meterStartBtn'),
  stop: document.getElementById('meterStopBtn'),
  reset: document.getElementById('meterResetBtn'),
  roleButtons: document.querySelectorAll('[data-meter-role]'),
};
const METER_MIN_STEP_KM = 0.003;
const METER_MAX_ACCURACY_M = 50;
let meterTimerId = null;
let meterState = meterInitialState('driver');

function meterInitialState(role) {
  return { role, running: false, distanceKm: 0, elapsedMs: 0, startedAt: 0, lastFix: null, rates: null };
}

function meterHaversineKm(a, b) {
  const toRad = (degrees) => (degrees * Math.PI) / 180;
  const dLat = toRad(b.lat - a.lat);
  const dLon = toRad(b.lon - a.lon);
  const h = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(a.lat)) * Math.cos(toRad(b.lat)) * Math.sin(dLon / 2) ** 2;
  return 6371 * 2 * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
}

function meterRender() {
  const rates = meterState.rates || accountPreferences?.driverRates || {
    baseFare: Number(document.getElementById('baseFare')?.value) || 0,
    perKmRate: Number(document.getElementById('perKmRate')?.value) || 0,
  };
  const elapsed = meterState.elapsedMs + (meterState.running ? Date.now() - meterState.startedAt : 0);
  const totalSeconds = Math.floor(elapsed / 1000);
  const minutes = String(Math.floor(totalSeconds / 60)).padStart(2, '0');
  const seconds = String(totalSeconds % 60).padStart(2, '0');
  meterElements.fare.textContent = formatMoney(Number(rates.baseFare) + meterState.distanceKm * Number(rates.perKmRate));
  meterElements.distance.textContent = `${meterState.distanceKm.toFixed(2)} km`;
  meterElements.time.textContent = `${minutes}:${seconds}`;
}

function meterSyncControls(statusText) {
  meterElements.status.textContent = statusText;
  meterElements.start.disabled = meterState.running;
  meterElements.stop.disabled = !meterState.running;
  meterElements.reset.disabled = meterState.running || meterState.elapsedMs === 0;
  meterElements.roleButtons.forEach((button) => {
    button.classList.toggle('active', button.dataset.meterRole === meterState.role);
    button.disabled = meterState.running;
  });
}

function meterStart() {
  if (!accountRatesReady) {
    meterSyncControls('No se pudieron cargar tus tarifas. Recarga la página.');
    return;
  }
  if (meterState.running) return;
  if (!meterState.rates) {
    const rates = accountPreferences?.driverRates;
    meterState.rates = {
      baseFare: rates ? Number(rates.baseFare) : Number(document.getElementById('baseFare').value) || 0,
      perKmRate: rates ? Number(rates.perKmRate) : Number(document.getElementById('perKmRate').value) || 0,
    };
  }
  meterState.running = true;
  meterState.startedAt = Date.now();
  meterState.lastFix = lastKnownLocation ? { ...lastKnownLocation } : null;
  meterTimerId = setInterval(meterRender, 1000);
  meterSyncControls(lastKnownLocation ? 'En curso' : 'En curso · esperando GPS');
  meterRender();
}

function meterStop() {
  if (!meterState.running) return;
  meterState.elapsedMs += Date.now() - meterState.startedAt;
  meterState.running = false;
  clearInterval(meterTimerId);
  meterTimerId = null;
  meterSyncControls('Viaje finalizado');
  meterRender();
}

function meterReset() {
  if (meterState.running) return;
  meterState = meterInitialState(meterState.role);
  meterSyncControls('Listo para iniciar');
  meterRender();
}

function meterTrackPosition(coords) {
  if (!meterState.running || coords.accuracy > METER_MAX_ACCURACY_M) return;
  const fix = { lat: coords.latitude, lon: coords.longitude };
  if (meterState.lastFix) {
    const stepKm = meterHaversineKm(meterState.lastFix, fix);
    if (stepKm < METER_MIN_STEP_KM) return;
    meterState.distanceKm += stepKm;
  }
  meterState.lastFix = fix;
  meterRender();
}

function meterSetOpen(open) {
  meterElements.panel.classList.toggle('d-none', !open);
  meterElements.modeBtn?.setAttribute('aria-expanded', String(open));
}
meterElements.modeBtn?.addEventListener('click', () => meterSetOpen(true));
meterElements.closeBtn?.addEventListener('click', () => meterSetOpen(false));
meterElements.start?.addEventListener('click', meterStart);
meterElements.stop?.addEventListener('click', meterStop);
meterElements.reset?.addEventListener('click', meterReset);
meterElements.roleButtons.forEach((button) => button.addEventListener('click', () => {
  if (meterState.running) return;
  meterState.role = button.dataset.meterRole;
  meterSyncControls('Listo para iniciar');
}));
['baseFare', 'perKmRate'].forEach((id) => document.getElementById(id)?.addEventListener('input', meterRender));
meterSyncControls('Listo para iniciar');
meterRender();

function formatMoney(value) {
  return `S/ ${Number(value).toFixed(2)}`;
}

let phantomProvider = null;

function rideStatusLabel(status) {
  return {
    requested: 'Buscando conductor',
    accepted: 'Conductor asignado',
    in_progress: 'Viaje en curso',
    completed: 'Completado',
    cancelled: 'Cancelado',
  }[status] || 'Sin viaje activo';
}

function setRideMessage(message, isError = false) {
  if (!rideCenterMessage) return;
  rideCenterMessage.textContent = message;
  rideCenterMessage.classList.toggle('text-danger', isError);
  rideCenterMessage.classList.toggle('text-muted', !isError);
}

async function rideRequest(url, options = {}) {
  const response = await fetch(url, {
    ...options,
    headers: { ...jsonHeaders(), ...(options.headers || {}) },
  });
  const result = await response.json().catch(() => ({}));
  if (!response.ok || result.success === false) {
    throw new Error(result.message || 'No se pudo completar la acción.');
  }
  return result;
}

function renderActiveRide(ride) {
  const hadRide = Boolean(currentRide);
  currentRide = ride;
  if (hadRide !== Boolean(ride)) {
    renderNearbyTaxiMarkers();
    if (!ride) refreshNearbyTaxis(true);
  }
  updateDriverRideRoute(ride);
  rideIdleHint?.classList.toggle('d-none', Boolean(ride));
  if (ride) closeDriverRequestSheet();
  if (!activeRidePanel) return;

  if (!ride) {
    activeRidePanel.classList.add('d-none');
    rideStatusBadge.textContent = 'Sin viaje activo';
    setRequestRideDisabled(!routeSnapshot);
    driverRideMarker?.remove();
    driverRideMarker = null;
    return;
  }

  activeRidePanel.classList.remove('d-none');
  rideStatusBadge.textContent = rideStatusLabel(ride.status);
  const person = window.ALTOQUE_CONFIG.userRole === 'driver' ? ride.passenger?.name : ride.driver?.name;
  activeRideSummary.replaceChildren();
  const route = document.createElement('p');
  route.className = 'mb-1 fw-semibold';
  route.textContent = ride.is_circuit_ride
    ? `Circuit nivel ${ride.circuit_level} · ${ride.pickup_label} → ${ride.destination_label}`
    : `${ride.pickup_label} → ${ride.destination_label}`;
  const details = document.createElement('p');
  details.className = 'small text-muted mb-3';
  details.textContent = `${Number(ride.distance_km).toFixed(2)} km · ${ride.duration_minutes} min · ${formatMoney(ride.fare_estimate)}${person ? ` · ${person}` : ''}`;
  activeRideSummary.append(route, details);
  if (window.ALTOQUE_CONFIG.userRole === 'passenger' && ride.driver?.vehicle) {
    const vehicle = ride.driver.vehicle;
    const vehicleDetails = document.createElement('p');
    vehicleDetails.className = 'small mb-3';
    vehicleDetails.textContent = `Vehículo: ${vehicle.type} · ${vehicle.make} ${vehicle.model} · ${vehicle.year} · ${vehicle.color}`;
    activeRideSummary.append(vehicleDetails);
  }

  const showOffers = window.ALTOQUE_CONFIG.userRole === 'passenger' && ride.status === 'requested';
  rideOffersPanel?.classList.toggle('d-none', !showOffers);
  if (showOffers) {
    renderPassengerOffers(ride.id).catch((error) => setRideMessage(error.message, true));
  }

  activeCircuitStops?.classList.toggle('d-none', !ride.is_circuit_ride);
  if (activeCircuitStops) {
    activeCircuitStops.replaceChildren();
    (ride.circuit_stops || []).forEach((stop, index) => {
      const item = document.createElement('li');
      const completed = index < ride.circuit_stops_completed;
      const label = document.createElement('span');
      label.textContent = `${completed ? '✓' : `${index + 1}.`} ${stop.name} · ${completed ? 'Completada' : 'Pendiente'}`;
      item.append(label);
      if (window.ALTOQUE_CONFIG.userRole === 'driver'
          && ride.status === 'in_progress'
          && index === ride.circuit_stops_completed) {
        const checkIn = document.createElement('button');
        checkIn.className = 'btn btn-outline-primary btn-sm';
        checkIn.type = 'button';
        checkIn.textContent = 'Registrar parada';
        checkIn.addEventListener('click', () => checkInCircuitStop(ride.id, stop.key));
        item.append(checkIn);
      }
      activeCircuitStops.append(item);
    });
  }

  const isDriver = window.ALTOQUE_CONFIG.userRole === 'driver';
  startRideBtn.classList.toggle('d-none', !(isDriver && ride.status === 'accepted'));
  completeRideBtn.classList.toggle('d-none', !(isDriver && ride.status === 'in_progress'));
  completeRideBtn.disabled = Boolean(ride.is_circuit_ride && ride.circuit_stops_completed < (ride.circuit_stops || []).length);
  completeRideBtn.title = completeRideBtn.disabled ? 'Registra todas las paradas del circuito primero.' : '';
  cancelRideBtn.classList.toggle('d-none', ride.status === 'in_progress');
  rideChat.classList.toggle('d-none', !ride.can_chat);
  setRequestRideDisabled(true);

  if (ride.driver_location && window.ALTOQUE_CONFIG.userRole === 'passenger') {
    const position = [ride.driver_location.longitude, ride.driver_location.latitude];
    if (driverRideMarker) driverRideMarker.setLngLat(position);
    else driverRideMarker = createMapMarker({ lngLat: position, className: 'driver-map-marker', html: `<span class="driver-pulse"></span>${MAP_PIN_HTML.driver}<span class="driver-label">Tu conductor</span>`, width: 40, height: 40, anchor: 'center', title: 'Tu conductor' });
  } else {
    driverRideMarker?.remove();
    driverRideMarker = null;
  }
}

let driverRideRouteKey = null;
let driverRideRouteLocationKey = null;
let driverRideRouteFetchedAt = 0;
let driverRideRouteToken = 0;

function clearDriverRideRoute() {
  if (driverRideRouteKey === null) return;
  driverRideRouteKey = null;
  driverRideRouteLocationKey = null;
  driverRideRouteToken += 1;
  passengerPickupMarker?.remove();
  passengerPickupMarker = null;
  clearRouteOverlay();
}

// Driver and passenger map: pickup leg (driver to passenger) while accepted, then trip leg to destination.
async function updateDriverRideRoute(ride) {
  const isDriver = window.ALTOQUE_CONFIG.userRole === 'driver';
  const driverPoint = isDriver ? lastKnownLocation : (ride?.driver_location ? { lat: ride.driver_location.latitude, lon: ride.driver_location.longitude } : null);
  if (!ride || !['accepted', 'in_progress'].includes(ride.status) || (!isDriver && !driverPoint)) {
    clearDriverRideRoute();
    return;
  }

  const rideKey = `${ride.id}:${ride.status}`;
  const locationKey = driverPoint ? `${driverPoint.lat.toFixed(3)},${driverPoint.lon.toFixed(3)}` : 'none';
  const rideChanged = rideKey !== driverRideRouteKey;
  const locationChanged = locationKey !== driverRideRouteLocationKey;
  const stale = Date.now() - driverRideRouteFetchedAt > 30000;
  if (!rideChanged && !(locationChanged && stale)) return;

  driverRideRouteKey = rideKey;
  driverRideRouteLocationKey = locationKey;
  driverRideRouteFetchedAt = Date.now();
  const token = ++driverRideRouteToken;

  const toPickup = ride.status === 'accepted';
  const pickup = { lat: ride.pickup_latitude, lon: ride.pickup_longitude };
  const destination = { lat: ride.destination_latitude, lon: ride.destination_longitude };
  const stops = ride.circuit_stops || [];
  const remainingStops = toPickup ? stops : stops.slice(ride.circuit_stops_completed || 0);
  const tripStart = toPickup ? pickup : (driverPoint || pickup);
  const tripPoints = [
    tripStart,
    ...remainingStops.map((stop) => ({ lat: stop.latitude, lon: stop.longitude })),
    destination,
  ];

  try {
    const [pickupLeg, tripLeg] = await Promise.all([
      toPickup && driverPoint ? fetchDrivingRoute([driverPoint, pickup]) : Promise.resolve(null),
      fetchDrivingRoute(tripPoints),
    ]);
    if (token !== driverRideRouteToken) return;

    await mapReady;
    clearRouteOverlay();
    routeMap.getSource('route-outbound').setData(lineFeatureCollection(tripLeg.geometry.coordinates));
    routeMap.getSource('route-return').setData(pickupLeg ? lineFeatureCollection(pickupLeg.geometry.coordinates) : EMPTY_GEOJSON);
    routeMap.setPaintProperty('route-outbound-line', 'line-color', '#0875e1');
    routeMap.setPaintProperty('route-outbound-line', 'line-width', 6);
    routeMap.setPaintProperty('route-outbound-casing', 'line-width', 0);
    routeMap.setPaintProperty('route-return-line', 'line-color', '#ffb703');
    routeMap.setPaintProperty('route-return-line', 'line-width', 4);
    passengerPickupMarker?.remove();
    passengerPickupMarker = null;
    if (toPickup && isDriver) {
      passengerPickupMarker = createMapMarker({ lngLat: [pickup.lon, pickup.lat], className: 'passenger-map-marker', html: MAP_PIN_HTML.passenger, width: 40, height: 40, anchor: 'center', title: 'Pasajero' });
    } else if (toPickup) {
      originMarker = createMapMarker({ lngLat: [pickup.lon, pickup.lat], className: 'pickup-map-icon', html: '<span></span>', width: 22, height: 22, anchor: 'center', title: 'Punto de recogida' });
    }
    destinationMarker = createMapMarker({ lngLat: [destination.lon, destination.lat], className: 'destination-map-icon', html: '<i class="bi bi-geo-alt-fill" aria-hidden="true"></i>', width: 34, height: 40, anchor: 'bottom', title: 'Destino' });
    renderCircuitStopMarkers(ride.is_circuit_ride ? stops : []);

    const coordinates = [...tripLeg.geometry.coordinates, ...(pickupLeg?.geometry.coordinates || [])];
    activeRoute = { bounds: boundsFromCoordinates(coordinates) };
    if (rideChanged) routeMap.fitBounds(activeRoute.bounds, { padding: 32 });
  } catch (error) {
    if (token === driverRideRouteToken) {
      driverRideRouteLocationKey = null;
      setRideMessage(error.message, true);
    }
  }
}

async function loadActiveRide() {
  if (!activeRidePanel) return;
  try {
    const result = await rideRequest(window.ALTOQUE_CONFIG.activeRideUrl, { method: 'GET', headers: { 'Content-Type': undefined } });
    renderActiveRide(result.ride);
    if (result.ride?.can_chat) await loadRideMessages();
    if (window.ALTOQUE_CONFIG.userRole === 'driver' && !result.ride) await loadIncomingRides();
  } catch (error) {
    setRideMessage(error.message, true);
  }
}

function openDriverRequestSheet() {
  if (driverRequestSheet) driverRequestSheet.hidden = false;
}

function closeDriverRequestSheet() {
  if (driverRequestSheet) driverRequestSheet.hidden = true;
}

function declineRide(rideId) {
  declinedRideIds.add(rideId);
  if (openDriverOfferRideId === rideId) openDriverOfferRideId = null;
  loadIncomingRides();
}

function buildIncomingRideCard(ride) {
  const card = document.createElement('article');
  card.className = 'incoming-ride-card';
  const title = document.createElement('h3');
  title.textContent = `${ride.pickup_label} → ${ride.destination_label}`;
  const detail = document.createElement('p');
  detail.textContent = `${Number(ride.distance_km).toFixed(2)} km · ${ride.duration_minutes} min · ${formatMoney(ride.fare_estimate)}`;
  card.append(title, detail);
  if (ride.passenger_offer) {
    const offer = document.createElement('p');
    offer.className = 'small fw-semibold mb-1';
    offer.textContent = `El pasajero ofrece ${formatMoney(ride.passenger_offer)}`;
    card.append(offer);
  }
  if (ride.is_circuit_ride) {
    const itinerary = document.createElement('p');
    itinerary.className = 'small text-muted mb-2';
    itinerary.textContent = `Circuit nivel ${ride.circuit_level}: ${(ride.circuit_stops || []).map((stop) => stop.name).join(' → ')}`;
    card.append(itinerary);
  }
  const actions = document.createElement('div');
  actions.className = 'd-flex flex-wrap gap-2';
  const button = document.createElement('button');
  button.className = 'btn btn-primary btn-sm';
  button.type = 'button';
  button.textContent = ride.passenger_offer ? `Aceptar ${formatMoney(ride.passenger_offer)}` : 'Aceptar tarifa sugerida';
  button.addEventListener('click', () => acceptRide(ride.id));
  const offerToggle = document.createElement('button');
  offerToggle.className = 'btn btn-outline-primary btn-sm';
  offerToggle.type = 'button';
  offerToggle.textContent = openDriverOfferRideId === ride.id ? 'Cerrar ofertas' : 'Ofertar precio';
  offerToggle.addEventListener('click', () => toggleDriverOfferPanel(ride.id));
  const decline = document.createElement('button');
  decline.className = 'btn btn-outline-danger btn-sm';
  decline.type = 'button';
  decline.textContent = 'Rechazar';
  decline.addEventListener('click', () => declineRide(ride.id));
  actions.append(button, offerToggle, decline);
  card.append(actions);
  if (openDriverOfferRideId === ride.id) {
    const offerPanel = document.createElement('div');
    offerPanel.className = 'driver-offer-controls';
    card.append(offerPanel);
    renderDriverOfferControls(ride.id, offerPanel).catch((error) => setRideMessage(error.message, true));
  }
  return card;
}

function renderIncomingRides(container, rides) {
  container.replaceChildren();
  if (!rides.length) {
    const empty = document.createElement('p');
    empty.className = 'small text-muted mb-0';
    empty.textContent = driverIsAvailable ? 'No hay solicitudes cercanas.' : 'Activa Disponible para ver solicitudes cercanas.';
    container.append(empty);
    return;
  }
  rides.forEach((ride) => container.append(buildIncomingRideCard(ride)));
}

async function loadIncomingRides() {
  if (!incomingRides || currentRide) return;
  try {
    const result = await rideRequest(window.ALTOQUE_CONFIG.nearbyRidesUrl, { method: 'GET', headers: { 'Content-Type': undefined } });
    const rides = result.rides.filter((ride) => !declinedRideIds.has(ride.id));
    renderIncomingRides(incomingRides, rides);
    if (driverRequestSheetBody) renderIncomingRides(driverRequestSheetBody, rides);
    const hasNewRide = rides.some((ride) => !seenRideRequestIds.has(ride.id));
    result.rides.forEach((ride) => seenRideRequestIds.add(ride.id));
    if (hasNewRide) openDriverRequestSheet();
    if (!rides.length) closeDriverRequestSheet();
  } catch (error) {
    setRideMessage(error.message, true);
  }
}

function setRequestRideDisabled(disabled) {
  if (requestRideBtn) requestRideBtn.disabled = disabled;
  if (fareRequestRideBtn) fareRequestRideBtn.disabled = disabled;
  updateRouteButton();
}

function updateRouteButton() {
  if (!routeButton || routeCalculating) return;
  const isPassenger = window.ALTOQUE_CONFIG.userRole === 'passenger';
  routeButton.textContent = routeSnapshot ? (isPassenger ? 'Solicitar ride' : 'Trazar ruta') : 'Calcular tarifa';
  routeButton.disabled = false;
}

function roundOfferAmount(value) {
  return Math.round(value * 100) / 100;
}

function syncPriceCustom(select, wrap) {
  wrap.hidden = select.value !== 'custom';
  if (!wrap.hidden) wrap.querySelector('input').focus();
}

function fillPriceChooser(select, wrap, suggested, allowNone) {
  if (!select) return;
  const base = roundOfferAmount(Number(suggested));
  if (!(base > 0) || select.dataset.base === String(base)) return;
  const previous = select.value;
  select.dataset.base = String(base);
  select.replaceChildren();
  if (allowNone) select.append(new Option('Sin oferta (tarifa sugerida)', ''));
  PRICE_PRESETS.forEach((percent) => {
    const amount = roundOfferAmount(base * (1 + percent / 100));
    const label = percent === 0 ? 'Tarifa sugerida' : `${percent > 0 ? 'Subir' : 'Bajar'} ${Math.abs(percent)}%`;
    select.append(new Option(`${label} · ${formatMoney(amount)}`, amount.toFixed(2)));
  });
  select.append(new Option('Otro precio…', 'custom'));
  const keepPrevious = [...select.options].some((option) => option.value === previous);
  select.value = keepPrevious ? previous : (allowNone ? '' : base.toFixed(2));
  syncPriceCustom(select, wrap);
}

function readPriceChoice(select, wrap) {
  if (!select || select.value === '') return 0;
  const raw = select.value === 'custom' ? wrap.querySelector('input').value : select.value;
  return roundOfferAmount(Number(raw));
}

function loadRideOffers(rideId) {
  return rideRequest(`${window.ALTOQUE_CONFIG.ridesUrl}/${rideId}/offers`, { method: 'GET', headers: { 'Content-Type': undefined } });
}

async function renderPassengerOffers(rideId) {
  if (!rideOfferList) return;
  const data = await loadRideOffers(rideId);
  if (currentRide?.id !== rideId) return;

  rideOfferList.replaceChildren();
  if (!data.driver_offers.length) {
    const empty = document.createElement('p');
    empty.className = 'small text-muted mb-0';
    empty.textContent = 'Aún no hay ofertas de conductores.';
    rideOfferList.append(empty);
  }
  data.driver_offers.forEach((offer) => {
    const card = document.createElement('article');
    card.className = 'ride-offer-card';
    const info = document.createElement('p');
    info.className = 'mb-2';
    const name = document.createElement('strong');
    name.textContent = offer.sender_name;
    info.append(name, document.createTextNode(` · ${formatMoney(offer.amount)}`));
    const button = document.createElement('button');
    button.className = 'btn btn-primary btn-sm';
    button.type = 'button';
    button.textContent = 'Elegir';
    button.addEventListener('click', () => acceptDriverOffer(rideId, offer.id));
    card.append(info, button);
    rideOfferList.append(card);
  });

  rideOffersMeta.textContent = `Sugerido ${formatMoney(data.suggested_fare)}${data.queued_count > 0 ? ` · +${data.queued_count} en espera` : ''}`;
  fillPriceChooser(passengerOfferSelect, passengerOfferCustomWrap, data.suggested_fare, false);
  passengerOfferHint.textContent = data.passenger_offer
    ? `Tu oferta activa: ${formatMoney(data.passenger_offer.amount)}. Cambios restantes: ${data.rounds_left}.`
    : `Cambios restantes: ${data.rounds_left}.`;
  passengerOfferForm.querySelector('button').disabled = data.rounds_left <= 0;
  if (data.driver_offers.length && (!chatPage || chatPage.hidden)) {
    setRouteStatus(`Tienes ${data.driver_offers.length} oferta(s) de conductores. Abre Viajes para elegir.`);
  }
}

async function submitPassengerOffer(event) {
  event.preventDefault();
  if (!currentRide) return;
  const rideId = currentRide.id;
  const amount = readPriceChoice(passengerOfferSelect, passengerOfferCustomWrap);
  if (!(amount > 0)) {
    setRideMessage('Elige un precio válido.', true);
    return;
  }
  try {
    await rideRequest(`${window.ALTOQUE_CONFIG.ridesUrl}/${rideId}/offers/passenger`, { method: 'POST', body: JSON.stringify({ amount }) });
    passengerOfferInput.value = '';
    setRideMessage(`Oferta enviada: ${formatMoney(amount)}.`);
    await renderPassengerOffers(rideId);
  } catch (error) {
    setRideMessage(error.message, true);
  }
}

async function sendPassengerOffer(rideId, amount) {
  try {
    await rideRequest(`${window.ALTOQUE_CONFIG.ridesUrl}/${rideId}/offers/passenger`, { method: 'POST', body: JSON.stringify({ amount }) });
    setRideMessage(`Oferta enviada: ${formatMoney(amount)}.`);
    await renderPassengerOffers(rideId);
  } catch (error) {
    setRideMessage(error.message, true);
  }
}

async function acceptDriverOffer(rideId, offerId) {
  try {
    await rideRequest(`${window.ALTOQUE_CONFIG.ridesUrl}/${rideId}/offers/${offerId}/accept`, { method: 'POST' });
    setRideMessage('Conductor elegido. Viaje asignado.');
  } catch (error) {
    setRideMessage(error.message, true);
  }
  await loadActiveRide();
}

function toggleDriverOfferPanel(rideId) {
  openDriverOfferRideId = openDriverOfferRideId === rideId ? null : rideId;
  loadIncomingRides();
}

async function renderDriverOfferControls(rideId, panel) {
  const data = await loadRideOffers(rideId);
  if (openDriverOfferRideId !== rideId || !panel.isConnected) return;

  panel.replaceChildren();
  const reference = Number(data.passenger_offer ? data.passenger_offer.amount : data.suggested_fare);

  const info = document.createElement('p');
  info.className = 'small text-muted mb-0';
  info.textContent = `Sugerido ${formatMoney(data.suggested_fare)} · Rango ${formatMoney(data.min_amount)} – ${formatMoney(data.max_amount)} · Cambios restantes: ${data.rounds_left}`;
  panel.append(info);

  if (data.passenger_offer) {
    const passengerButton = document.createElement('button');
    passengerButton.className = 'btn btn-success btn-sm';
    passengerButton.type = 'button';
    passengerButton.textContent = `Aceptar precio del pasajero (${formatMoney(data.passenger_offer.amount)})`;
    passengerButton.addEventListener('click', () => acceptRide(rideId));
    panel.append(passengerButton);
  }

  if (data.my_offer) {
    const active = document.createElement('p');
    active.className = 'small mb-0';
    active.textContent = `Tu oferta activa: ${formatMoney(data.my_offer.amount)}`;
    const withdraw = document.createElement('button');
    withdraw.className = 'btn btn-outline-danger btn-sm';
    withdraw.type = 'button';
    withdraw.textContent = 'Retirar oferta';
    withdraw.addEventListener('click', () => withdrawDriverOffer(rideId, data.my_offer.id));
    panel.append(active, withdraw);
  }

  const grid = document.createElement('div');
  grid.className = 'driver-offer-grid';
  [-30, -20, -10, 10, 20, 30].forEach((percent) => {
    const amount = roundOfferAmount(reference * (1 + percent / 100));
    const button = document.createElement('button');
    button.className = 'btn btn-outline-primary btn-sm';
    button.type = 'button';
    button.textContent = `${percent < 0 ? 'Bajar' : 'Subir'} ${Math.abs(percent)}% · ${formatMoney(amount)}`;
    button.disabled = data.rounds_left <= 0 || amount < data.min_amount || amount > data.max_amount;
    button.addEventListener('click', () => sendDriverOffer(rideId, amount));
    grid.append(button);
  });
  panel.append(grid);
}

async function sendDriverOffer(rideId, amount) {
  try {
    await rideRequest(`${window.ALTOQUE_CONFIG.ridesUrl}/${rideId}/offers/driver`, { method: 'POST', body: JSON.stringify({ amount }) });
    setRideMessage(`Oferta enviada: ${formatMoney(amount)}.`);
  } catch (error) {
    setRideMessage(error.message, true);
  }
  await loadIncomingRides();
}

async function withdrawDriverOffer(rideId, offerId) {
  try {
    await rideRequest(`${window.ALTOQUE_CONFIG.ridesUrl}/${rideId}/offers/${offerId}/withdraw`, { method: 'POST' });
    setRideMessage('Oferta retirada.');
  } catch (error) {
    setRideMessage(error.message, true);
  }
  await loadIncomingRides();
}

async function requestRide() {
  if (!routeSnapshot) return;
  if (currentRide) {
    if (currentRide.status === 'in_progress') {
      setRideMessage('Termina tu viaje actual antes de solicitar otro.', true);
      return;
    }
    if (!window.confirm('Tienes un viaje pendiente. ¿Cancelarlo y solicitar este?')) return;
    try {
      await rideRequest(`${window.ALTOQUE_CONFIG.ridesUrl}/${currentRide.id}/cancel`, { method: 'POST' });
      renderActiveRide(null);
    } catch (error) {
      setRideMessage(error.message, true);
      return;
    }
  }
  setRequestRideDisabled(true);
  try {
    const { originLabel, destinationLabel, origin, destination, distanceKm, durationMinutes } = routeSnapshot;
    const result = await rideRequest(window.ALTOQUE_CONFIG.ridesUrl, {
      method: 'POST',
      body: JSON.stringify({
        pickup_label: originLabel,
        destination_label: destinationLabel,
        pickup_latitude: origin.lat,
        pickup_longitude: origin.lon,
        destination_latitude: destination.lat,
        destination_longitude: destination.lon,
        distance_km: distanceKm.toFixed(2),
        duration_minutes: durationMinutes,
        fare_estimate: currentFare.toFixed(2),
        fare_version: recommendedRates.version,
        is_circuit_ride: Boolean(routeSnapshot.isCircuitRide),
        circuit_level: routeSnapshot.circuitLevel,
      }),
    });
    renderActiveRide(result.ride);
    setRideMessage('Solicitud enviada. Buscando conductor cercano.');
    openChatPage('ride');
    const fareOffer = readPriceChoice(passengerFareOfferSelect, passengerFareCustomWrap);
    if (fareOffer > 0) await sendPassengerOffer(result.ride.id, fareOffer);
  } catch (error) {
    setRequestRideDisabled(false);
    setRideMessage(error.message, true);
    setRouteStatus(error.message, true);
  }
}

async function acceptRide(rideId) {
  try {
    const result = await rideRequest(`${window.ALTOQUE_CONFIG.ridesUrl}/${rideId}/accept`, { method: 'POST' });
    renderActiveRide(result.ride);
    await loadRideMessages();
    setRideMessage('Viaje aceptado.');
  } catch (error) {
    setRideMessage(error.message, true);
    loadIncomingRides();
  }
}

async function changeRideStatus(action) {
  if (!currentRide) return;
  try {
    const result = await rideRequest(`${window.ALTOQUE_CONFIG.ridesUrl}/${currentRide.id}/${action}`, { method: 'POST' });
    renderActiveRide(['complete', 'cancel'].includes(action) ? null : result.ride);
    setRideMessage(action === 'cancel' ? 'Viaje cancelado.' : action === 'complete'
      ? `Viaje completado.${result.circuit_xp_earned ? ` +${result.circuit_xp_earned} XP en AlToque Circuit.` : ''}`
      : 'Viaje iniciado.');
    if (action === 'complete' && result.circuit_xp_earned > 0) loadCircuit();
  } catch (error) {
    setRideMessage(error.message, true);
  }
}

async function checkInCircuitStop(rideId, stopKey) {
  try {
    const result = await rideRequest(
      `${window.ALTOQUE_CONFIG.ridesUrl}/${rideId}/circuit-stops/${encodeURIComponent(stopKey)}/check-in`,
      { method: 'POST' }
    );
    renderActiveRide(result.ride);
    setRideMessage(`Parada completada.${result.circuit_xp_earned ? ` +${result.circuit_xp_earned} XP.` : ''}`);
    if (result.circuit_xp_earned > 0) loadCircuit();
  } catch (error) {
    setRideMessage(error.message, true);
  }
}

async function loadRideMessages() {
  if (!currentRide?.can_chat || !rideMessages) return;
  const result = await rideRequest(`${window.ALTOQUE_CONFIG.ridesUrl}/${currentRide.id}/messages`, { method: 'GET', headers: { 'Content-Type': undefined } });
  rideMessages.replaceChildren();
  result.messages.forEach((message) => {
    const item = document.createElement('p');
    item.className = `ride-message${message.sender_id === window.ALTOQUE_CONFIG.userId ? ' own' : ''}`;
    const sender = document.createElement('strong');
    sender.textContent = `${message.sender_name}: `;
    item.append(sender, document.createTextNode(message.body));
    rideMessages.append(item);
  });
  rideMessages.scrollTop = rideMessages.scrollHeight;
}

async function sendRideMessage(event) {
  event.preventDefault();
  const body = rideMessageInput.value.trim();
  if (!currentRide || !body) return;
  rideMessageInput.disabled = true;
  try {
    await rideRequest(`${window.ALTOQUE_CONFIG.ridesUrl}/${currentRide.id}/messages`, { method: 'POST', body: JSON.stringify({ body }) });
    rideMessageInput.value = '';
    await loadRideMessages();
  } catch (error) {
    setRideMessage(error.message, true);
  } finally {
    rideMessageInput.disabled = false;
    rideMessageInput.focus();
  }
}

function startRidePolling() {
  if (!activeRidePanel || ridePollTimer !== null) return;
  loadActiveRide();
  ridePollTimer = window.setInterval(loadActiveRide, 6000);
}

const chatPage = document.getElementById('chatPage');
const chatPageBody = document.getElementById('chatPageBody');
const chatPageTitle = document.getElementById('chatPageTitle');
const chatScreens = {
  ride: document.getElementById('rideCenter'),
  friends: document.getElementById('friendsPanel'),
  inbox: document.querySelector('[data-menu-content="inbox"]'),
  settings: document.querySelector('[data-menu-content="settings"]'),
};
let chatScreen = null;
let chatReturnToRide = false;

if (chatPage) {
  Object.values(chatScreens).forEach((screen) => screen && chatPageBody.append(screen));
}

function showChatScreen(name) {
  chatScreen = name;
  chatPage.classList.toggle('inbox-page', name === 'inbox');
  chatPage.classList.toggle('friends-page', name === 'friends');
  chatPage.classList.toggle('settings-page', name === 'settings');
  chatPage.classList.remove('friend-thread-open');
  Object.entries(chatScreens).forEach(([key, screen]) => {
    if (screen) screen.hidden = key !== name;
  });
  chatPageTitle.textContent = { friends: 'Chat', ride: 'Viajes', inbox: 'Mensajes', settings: 'Ajustes' }[name];
  if (name === 'friends') {
    openFriendsList();
  } else {
    stopFriendChatPolling();
    stopFriendScan();
    if (name === 'ride') loadTripHistory();
    if (name === 'inbox') loadInbox();
  }
}

function openChatPage(name) {
  if (!chatPage) return;
  chatPage.hidden = false;
  document.body.classList.add('chat-page-open');
  bootstrap.Dropdown.getOrCreateInstance(document.getElementById('appMenuToggle')).hide();
  showChatScreen(name);
}

function closeChatPage() {
  chatPage.hidden = true;
  document.body.classList.remove('chat-page-open');
  chatScreen = null;
  stopFriendChatPolling();
  stopFriendScan();
}

document.getElementById('chatPageBack')?.addEventListener('click', () => {
  if (chatScreen === 'friends' && !friendChatView.classList.contains('d-none')) {
    openFriendsList();
  } else if (chatScreen === 'friends' && chatReturnToRide) {
    chatReturnToRide = false;
    showChatScreen('ride');
  } else {
    closeChatPage();
  }
});

const profilePage = document.getElementById('profilePage');

function openProfilePage() {
  if (!profilePage) return;
  profilePage.hidden = false;
  bootstrap.Dropdown.getOrCreateInstance(document.getElementById('appMenuToggle')).hide();
}

function closeProfilePage() {
  if (profilePage) profilePage.hidden = true;
}

document.getElementById('profilePageBack')?.addEventListener('click', closeProfilePage);

const circuitPage = document.getElementById('circuitPage');

function openCircuitPage() {
  if (!circuitPage) return;
  circuitPage.hidden = false;
  bootstrap.Dropdown.getOrCreateInstance(document.getElementById('appMenuToggle')).hide();
  loadCircuit();
}

function closeCircuitPage() {
  if (circuitPage) circuitPage.hidden = true;
}

document.getElementById('circuitPageBack')?.addEventListener('click', closeCircuitPage);

const walletPage = document.getElementById('walletPage');

function openWalletPage() {
  if (!walletPage) return;
  walletPage.hidden = false;
  bootstrap.Dropdown.getOrCreateInstance(document.getElementById('appMenuToggle')).hide();
  loadWallet();
}

function closeWalletPage() {
  if (walletPage) walletPage.hidden = true;
}

document.getElementById('walletPageBack')?.addEventListener('click', closeWalletPage);

const walletXpTotal = document.getElementById('walletXpTotal');
const walletXpMessage = document.getElementById('walletXpMessage');
const walletEarningsSection = document.getElementById('walletEarningsSection');
const walletPayoutSection = document.getElementById('walletPayoutSection');
const walletPayoutForm = document.getElementById('walletPayoutForm');
const walletPayoutSaveBtn = document.getElementById('walletPayoutSaveBtn');
const walletPayoutMessage = document.getElementById('walletPayoutMessage');
const walletPayoutSaved = document.getElementById('walletPayoutSaved');
const walletAddressForm = document.getElementById('walletAddressForm');
const walletAddressInput = document.getElementById('walletAddressInput');
const walletAddressSaveBtn = document.getElementById('walletAddressSaveBtn');
const walletAddressRemoveBtn = document.getElementById('walletAddressRemoveBtn');
const walletAddressMessage = document.getElementById('walletAddressMessage');
const walletAddressSaved = document.getElementById('walletAddressSaved');

function setWalletAddressMessage(message, isError = false) {
  if (!walletAddressMessage) return;
  walletAddressMessage.textContent = message;
  walletAddressMessage.classList.toggle('text-danger', isError);
  walletAddressMessage.classList.toggle('text-muted', !isError);
}

function renderWalletAddress(address) {
  if (!walletAddressSaved) return;
  walletAddressSaved.textContent = address ? `Guardada · ${address}` : 'Aún no guardas una dirección.';
  walletAddressInput.value = address || '';
  walletAddressRemoveBtn.classList.toggle('d-none', !address);
}

function setWalletPayoutMessage(message, isError = false) {
  if (!walletPayoutMessage) return;
  walletPayoutMessage.textContent = message;
  walletPayoutMessage.classList.toggle('text-danger', isError);
  walletPayoutMessage.classList.toggle('text-muted', !isError);
}

function renderWalletPayoutAccount(account) {
  if (!account) {
    walletPayoutSaved.textContent = 'Aún no guardas datos de cobro.';
    return;
  }

  const parts = [
    `Titular: ${account.holder_name}`,
    account.bank_name ? `Banco: ${account.bank_name}` : null,
    account.account_number ? `Cuenta: ${account.account_number}` : null,
    account.cci ? `CCI: ${account.cci}` : null,
    account.yape_phone ? `Yape: ${account.yape_phone}` : null,
    account.plin_phone ? `Plin: ${account.plin_phone}` : null,
  ].filter(Boolean);
  walletPayoutSaved.textContent = `Guardado · ${parts.join(' · ')}`;
  document.getElementById('walletHolderName').value = account.holder_name;
  document.getElementById('walletBankName').value = account.bank_name || '';
}

function renderWallet(data) {
  if (!walletXpTotal) return;
  walletXpMessage.textContent = '';
  walletXpTotal.textContent = Number(data.xp || 0).toLocaleString('es-PE');
  renderWalletAddress(data.wallet_address);

  const isDriver = Boolean(data.is_driver);
  walletEarningsSection.classList.toggle('d-none', !isDriver);
  walletPayoutSection.classList.toggle('d-none', !isDriver);
  if (!isDriver) return;

  const earnings = data.earnings || { rides: 0, gross: 0, commission: 0, net: 0 };
  document.getElementById('walletCommissionPercent').textContent = data.commission_percent;
  document.getElementById('walletEarningsRides').textContent = earnings.rides;
  document.getElementById('walletEarningsGross').textContent = formatMoney(earnings.gross);
  document.getElementById('walletEarningsCommission').textContent = formatMoney(earnings.commission);
  document.getElementById('walletEarningsNet').textContent = formatMoney(earnings.net);
  const freeNote = document.getElementById('walletFreeCommissionNote');
  freeNote.textContent = data.commission_free_until
    ? `Sin comisión hasta el ${new Date(data.commission_free_until).toLocaleDateString('es-PE')}.`
    : '';
  freeNote.classList.toggle('d-none', !data.commission_free_until);
  renderWalletPayoutAccount(data.payout_account);
}

async function loadWallet() {
  if (!walletXpTotal) return;
  try {
    renderWallet(await rideRequest(window.ALTOQUE_CONFIG.walletUrl));
  } catch (error) {
    walletXpTotal.textContent = '—';
    walletXpMessage.textContent = error.message || 'No se pudo cargar la billetera.';
  }
}

walletAddressForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  walletAddressSaveBtn.disabled = true;
  setWalletAddressMessage('Guardando...');
  try {
    const result = await rideRequest(window.ALTOQUE_CONFIG.walletAddressUrl, {
      method: 'PUT',
      body: JSON.stringify({ wallet_address: walletAddressInput.value.trim() }),
    });
    renderWallet(result);
    setWalletAddressMessage('Dirección guardada.');
  } catch (error) {
    setWalletAddressMessage(error.message || 'No se pudo guardar la dirección.', true);
  } finally {
    walletAddressSaveBtn.disabled = false;
  }
});

walletAddressRemoveBtn?.addEventListener('click', async () => {
  walletAddressRemoveBtn.disabled = true;
  try {
    renderWallet(await rideRequest(window.ALTOQUE_CONFIG.walletAddressUrl, { method: 'DELETE' }));
    setWalletAddressMessage('Dirección eliminada.');
  } catch (error) {
    setWalletAddressMessage(error.message || 'No se pudo eliminar la dirección.', true);
  } finally {
    walletAddressRemoveBtn.disabled = false;
  }
});

walletPayoutForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const payload = Object.fromEntries(new FormData(walletPayoutForm).entries());

  walletPayoutSaveBtn.disabled = true;
  setWalletPayoutMessage('Guardando...');
  try {
    const result = await rideRequest(window.ALTOQUE_CONFIG.walletPayoutAccountUrl, {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
    renderWallet(result);
    ['walletAccountNumber', 'walletCci', 'walletYapePhone', 'walletPlinPhone'].forEach((id) => {
      document.getElementById(id).value = '';
    });
    setWalletPayoutMessage('Datos de cobro guardados.');
  } catch (error) {
    setWalletPayoutMessage(error.message || 'No se pudieron guardar los datos.', true);
  } finally {
    walletPayoutSaveBtn.disabled = false;
  }
});

function selectMenuPanel(name) {
  if (name === 'profile') {
    openProfilePage();
    return;
  }
  if (name === 'circuit') {
    openCircuitPage();
    return;
  }
  if (name === 'wallet') {
    openWalletPage();
    return;
  }
  if (name === 'ride' || name === 'friends' || name === 'inbox' || name === 'settings') {
    chatReturnToRide = false;
    openChatPage(name);
    return;
  }
  menuPanelButtons.forEach((button) => {
    const active = button.dataset.menuPanel === name;
    button.classList.toggle('active', active);
    button.setAttribute('aria-pressed', String(active));
  });
  menuPanels.forEach((panel) => {
    panel.hidden = panel.dataset.menuContent !== name;
  });

}

let circuitState = null;
let circuitPendingBoard = null;

function planCircuitRideFromMenu() {
  if (!circuitRideToggle || !circuitLevelSelect) return;
  if (!circuitState?.enabled) {
    setCircuitMessage('Activa Taxi Hunt para planear un Circuit Ride.', true);
    return;
  }
  circuitRideToggle.checked = true;
  updateCircuitRidePicker();
  circuitRidePicker?.classList.remove('d-none');
  clearCalculatedRoute();
  closeCircuitPage();
  bootstrap.Dropdown.getOrCreateInstance(document.getElementById('appMenuToggle')).hide();
  circuitRidePicker?.scrollIntoView({ behavior: 'smooth', block: 'center' });
  tripPlanner.scrollIntoView({ behavior: 'smooth', block: 'start' });
  setRouteStatus(`Circuito nivel ${circuitLevelSelect.value} listo. El destino es la última parada; calcula la tarifa.`);
}

circuitMenuPlanBtn?.addEventListener('click', planCircuitRideFromMenu);

function setCircuitMessage(message, isError = false) {
  if (!circuitMessage) return;
  circuitMessage.textContent = message;
  circuitMessage.classList.toggle('text-danger', isError);
  circuitMessage.classList.toggle('text-muted', !isError);
}

async function circuitRequest(method = 'GET', body = null) {
  return rideRequest(window.ALTOQUE_CONFIG.circuitUrl, {
    method,
    ...(method === 'GET' ? { headers: { 'Content-Type': undefined } } : {}),
    ...(body ? { body: JSON.stringify(body) } : {}),
  });
}

function renderCircuit() {
  if (!circuitBoardGrid || !circuitState) return;
  circuitBoardGrid.replaceChildren();

  Object.entries(circuitState.boards).forEach(([key, board]) => {
    const active = board.available;
    const selected = circuitState.enabled
      ? circuitState.selected_board === key
      : circuitPendingBoard === key;
    const button = document.createElement('button');
    button.type = 'button';
    button.className = `circuit-board-option${selected ? ' selected' : ''}`;
    button.disabled = !active;
    button.setAttribute('aria-pressed', String(selected));

    const title = document.createElement('strong');
    title.textContent = board.label;
    const description = document.createElement('span');
    description.textContent = active
      ? `${board.xp} XP · Nivel ${board.level}`
      : 'Próximamente';
    const progress = document.createElement('span');
    progress.className = 'circuit-progress-track';
    const fill = document.createElement('span');
    fill.style.width = `${board.progress_xp}%`;
    progress.append(fill);
    button.append(title, description, progress);
    button.addEventListener('click', () => {
      if (circuitState.enabled && key === circuitState.selected_board) {
        if (window.ALTOQUE_CONFIG.userRole === 'passenger') {
          planCircuitRideFromMenu();
        } else {
          setCircuitMessage('Taxi Hunt está activo. El pasajero elige el circuito al solicitar el viaje.');
        }
        return;
      }
      circuitPendingBoard = key;
      circuitJoinBtn.disabled = false;
      circuitJoinBtn.textContent = 'Unirme a Taxi Hunt';
      setCircuitMessage('Taxi Hunt está listo para activarse.');
      renderCircuit();
    });
    circuitBoardGrid.append(button);
  });

  updateCircuitRidePicker();
  circuitMenuPlanBtn?.classList.toggle('d-none', !circuitState.enabled || window.ALTOQUE_CONFIG.userRole !== 'passenger');

  if (circuitState.enabled) {
    circuitPendingBoard = circuitState.selected_board;
    circuitJoinBtn.classList.add('d-none');
    circuitLeaveBtn.classList.remove('d-none');
    setCircuitMessage('Participas en Taxi Hunt. Cada viaje completado suma XP: pasajero 10 XP, conductor 1 XP.');
  } else {
    circuitJoinBtn.classList.remove('d-none');
    circuitLeaveBtn.classList.add('d-none');
    circuitJoinBtn.disabled = circuitPendingBoard !== 'taxi_hunt';
    circuitJoinBtn.textContent = 'Unirme a Taxi Hunt';
  }
}

async function loadCircuit() {
  if (!circuitBoardGrid) return;
  try {
    circuitState = await circuitRequest();
    if (!circuitPendingBoard) circuitPendingBoard = circuitState.selected_board;
    renderCircuit();
    await checkCircuitLevelUnlock();
  } catch (error) {
    const message = error.message || 'No se pudo cargar Circuit.';
    setCircuitMessage(message, true);
  }
}

function getSelectedCircuitLevel() {
  const board = circuitState?.boards?.taxi_hunt;
  const selectedLevel = Number(circuitLevelSelect?.value);
  return board?.levels?.find((level) => level.level === selectedLevel && level.unlocked) || null;
}

function updateCircuitRidePicker() {
  if (!circuitRideToggle || !circuitLevelSelect || !circuitState) return;
  const enabled = circuitState.enabled && circuitState.selected_board === 'taxi_hunt';
  circuitRideToggle.disabled = !enabled;
  if (!enabled) circuitRideToggle.checked = false;
  setCircuitMapMode(Boolean(enabled && circuitRideToggle.checked));
  circuitRideJoinPrompt?.classList.toggle('d-none', enabled);
  circuitRideJoinBtn?.classList.toggle('d-none', enabled);
  circuitRideOptions?.classList.toggle('d-none', !enabled || !circuitRideToggle.checked);
  if (!enabled) {
    circuitRideStatus.textContent = 'Activa Taxi Hunt para elegir un Circuit Ride.';
    circuitRideStatus.classList.add('text-muted');
    return;
  }

  const levels = circuitState.boards.taxi_hunt.levels || [];
  const existingSelection = Number(circuitLevelSelect.value);
  circuitLevelSelect.replaceChildren();
  levels.forEach((level) => {
    const option = document.createElement('option');
    option.value = String(level.level);
    option.textContent = `Nivel ${level.level} · ${level.stop_count} paradas${level.unlocked ? '' : ' · Bloqueado'}`;
    option.disabled = !level.unlocked;
    circuitLevelSelect.append(option);
  });
  const chosenLevel = levels.find((level) => level.level === existingSelection && level.unlocked)
    || levels.find((level) => level.unlocked);
  if (chosenLevel) circuitLevelSelect.value = String(chosenLevel.level);
  renderCircuitStopPreview();
  setCircuitMapMode(Boolean(circuitRideToggle.checked));
}

function renderCircuitStopPreview() {
  if (!circuitStopPreview) return;
  const level = getSelectedCircuitLevel();
  circuitStopPreview.replaceChildren();
  (level?.stops || []).forEach((stop) => {
    const item = document.createElement('li');
    item.textContent = stop.name;
    circuitStopPreview.append(item);
  });
  if (circuitRideStatus) {
    circuitRideStatus.textContent = level
      ? `Primero irá a ${level.stops[0].name}, terminará en ${level.stops.at(-1).name} y regresará al punto de partida.`
      : 'Selecciona un nivel desbloqueado.';
    circuitRideStatus.classList.toggle('text-muted', Boolean(level));
    circuitRideStatus.classList.toggle('text-danger', !level);
  }
  syncCircuitDestination();
}

async function enableCircuitForRide() {
  circuitRideJoinBtn.disabled = true;
  try {
    const result = await circuitRequest('PUT', { board: 'taxi_hunt' });
    circuitState = result.circuit;
    circuitPendingBoard = 'taxi_hunt';
    renderCircuit();
    setCircuitMessage('Taxi Hunt activado. Ahora puedes elegirlo para un viaje.');
  } catch (error) {
    circuitRideStatus.textContent = error.message || 'No se pudo activar Taxi Hunt.';
    circuitRideStatus.classList.add('text-danger');
  } finally {
    circuitRideJoinBtn.disabled = false;
  }
}

circuitRideJoinBtn?.addEventListener('click', enableCircuitForRide);
circuitRideToggle?.addEventListener('change', () => {
  updateCircuitRidePicker();
  clearCalculatedRoute();
});
circuitLevelSelect?.addEventListener('change', () => {
  renderCircuitStopPreview();
  clearCalculatedRoute();
});

circuitRideCloseBtn?.addEventListener('click', () => {
  circuitRideToggle.checked = false;
  circuitRidePicker?.classList.add('d-none');
  updateCircuitRidePicker();
  clearCalculatedRoute();
});

const CIRCUIT_LEVEL_SEEN_KEY = 'altoque.circuit.seenLevel';

async function checkCircuitLevelUnlock() {
  if (window.ALTOQUE_CONFIG.userRole !== 'passenger' || !accountPreferences) return;
  const levels = circuitState?.boards?.taxi_hunt?.levels || [];
  const highest = levels.filter((level) => level.unlocked).reduce((max, level) => Math.max(max, level.level), 0);
  const stored = accountPreferences.circuitLevelSeen;
  if (stored === null) {
    await rideRequest(window.ALTOQUE_CONFIG.preferenceUrl, { method: 'PUT', body: JSON.stringify({ circuit_level_seen: highest }) });
    accountPreferences.circuitLevelSeen = highest;
    return;
  }
  if (highest <= Number(stored)) return;
  await rideRequest(window.ALTOQUE_CONFIG.preferenceUrl, { method: 'PUT', body: JSON.stringify({ circuit_level_seen: highest }) });
  accountPreferences.circuitLevelSeen = highest;
  document.getElementById('circuitQualifyText').textContent = `Ya calificas para el circuito nivel ${highest}.`;
  bootstrap.Modal.getOrCreateInstance(document.getElementById('circuitQualifyModal')).show();
}

document.getElementById('circuitQualifyPlanBtn')?.addEventListener('click', () => {
  if (circuitState?.enabled) planCircuitRideFromMenu();
  else openCircuitPage();
});

async function joinCircuit() {
  if (circuitPendingBoard !== 'taxi_hunt') return;
  circuitJoinBtn.disabled = true;
  try {
    const result = await circuitRequest('PUT', { board: circuitPendingBoard });
    circuitState = result.circuit;
    renderCircuit();
  } catch (error) {
    setCircuitMessage(error.message || 'No se pudo activar Circuit.', true);
    circuitJoinBtn.disabled = false;
  }
}

async function leaveCircuit() {
  circuitLeaveBtn.disabled = true;
  try {
    const result = await circuitRequest('DELETE');
    circuitState = result.circuit;
    circuitPendingBoard = null;
    renderCircuit();
    setCircuitMessage('Saliste de Circuit. Tus viajes normales no cambian.');
  } catch (error) {
    setCircuitMessage(error.message || 'No se pudo salir de Circuit.', true);
  } finally {
    circuitLeaveBtn.disabled = false;
  }
}

circuitJoinBtn?.addEventListener('click', joinCircuit);
circuitLeaveBtn?.addEventListener('click', leaveCircuit);

const friendsList = document.getElementById('friendsList');
const friendsMessage = document.getElementById('friendsMessage');
const friendsListView = document.getElementById('friendsListView');
const friendChatView = document.getElementById('friendChatView');
const friendChatName = document.getElementById('friendChatName');
const friendChatAvatar = document.getElementById('friendChatAvatar');
const friendChatStatus = document.getElementById('friendChatStatus');
const friendMessages = document.getElementById('friendMessages');
const friendMessageForm = document.getElementById('friendMessageForm');
const friendMessageInput = document.getElementById('friendMessageInput');
let openFriendId = null;
let friendChatTimer = null;
const friendsUnreadBadge = document.getElementById('friendsUnreadBadge');
let friendSnapshot = null;

function showAppNotice(message) {
  const notice = document.createElement('div');
  notice.className = 'alert alert-success shadow position-fixed top-0 start-50 translate-middle-x mt-3';
  notice.style.zIndex = '2000';
  notice.setAttribute('role', 'status');
  notice.textContent = message;
  document.body.append(notice);
  window.setTimeout(() => notice.remove(), 4000);
}

function applyFriendActivity(data) {
  const incoming = new Map(data.incoming.map((item) => [item.id, item.user.name]));
  const outgoing = new Map(data.outgoing.map((item) => [item.id, item.user.name]));
  if (friendSnapshot) {
    incoming.forEach((name, id) => {
      if (!friendSnapshot.incoming.has(id)) showAppNotice(`${name} te envió una solicitud de amistad.`);
    });
    friendSnapshot.outgoing.forEach((name, id) => {
      if (!outgoing.has(id) && data.friends.some((item) => item.id === id)) showAppNotice(`${name} aceptó tu solicitud.`);
    });
  }
  friendSnapshot = { incoming, outgoing };
  if (friendsUnreadBadge) {
    friendsUnreadBadge.textContent = String(incoming.size);
    friendsUnreadBadge.classList.toggle('d-none', incoming.size < 1);
  }
}

async function checkFriendActivity() {
  if (document.hidden) return;
  try {
    applyFriendActivity(await friendCall('', 'GET'));
  } catch {
    // Retried on the next tick.
  }
}

function setFriendsMessage(message, isError = false) {
  [friendsMessage, friendChatStatus].forEach((element) => {
    if (!element) return;
    element.textContent = message;
    element.classList.toggle('text-danger', isError);
    element.classList.toggle('text-muted', !isError);
  });
}

function stopFriendChatPolling() {
  if (friendChatTimer !== null) {
    window.clearInterval(friendChatTimer);
    friendChatTimer = null;
  }
}

function friendAction(label, handler, variant = 'outline-secondary') {
  const button = document.createElement('button');
  button.type = 'button';
  button.className = `btn btn-${variant} btn-sm`;
  button.textContent = label;
  button.addEventListener('click', handler);
  return button;
}

function friendRow(name, ...actions) {
  const row = document.createElement('div');
  row.className = 'friend-row';
  const identity = document.createElement('div');
  identity.className = 'friend-row-identity';
  const avatar = document.createElement('span');
  avatar.className = 'friend-avatar';
  avatar.setAttribute('aria-hidden', 'true');
  avatar.textContent = friendInitials(name);
  const title = document.createElement('span');
  title.className = 'friend-row-name';
  title.textContent = name;
  const group = document.createElement('div');
  group.className = 'friend-row-actions';
  group.append(...actions);
  identity.append(avatar, title);
  row.append(identity, group);
  return row;
}

function friendInitials(name) {
  return (name || '').trim().split(/\s+/).slice(0, 2).map((part) => Array.from(part)[0] || '').join('').toLocaleUpperCase() || '?';
}

function friendSection(title, rows) {
  if (!rows.length) return [];
  const heading = document.createElement('h3');
  heading.className = 'friend-section-title';
  heading.textContent = title;
  return [heading, ...rows];
}

async function friendCall(path, method = 'POST', body) {
  return rideRequest(`${window.ALTOQUE_CONFIG.friendsUrl}${path}`, {
    method,
    ...(method === 'GET' ? { headers: { 'Content-Type': undefined } } : {}),
    ...(body ? { body: JSON.stringify(body) } : {}),
  });
}

async function friendMutation(path, method, successMessage) {
  try {
    await friendCall(path, method);
    await loadFriends();
    setFriendsMessage(successMessage);
    showAppNotice(successMessage);
  } catch (error) {
    setFriendsMessage(error.message, true);
  }
}

async function loadFriends() {
  if (!friendsList) return;
  const data = await friendCall('', 'GET');
  friendsList.replaceChildren(
    ...friendSection('Solicitudes recibidas', data.incoming.map((item) => friendRow(
      item.user.name,
      friendAction('Aceptar', () => friendMutation(`/${item.id}/accept`, 'POST', 'Ahora son amigos.'), 'primary'),
      friendAction('Rechazar', () => friendMutation(`/${item.id}/decline`, 'POST', 'Solicitud rechazada.')),
    ))),
    ...friendSection('Amigos', data.friends.map((item) => friendRow(
      item.user.name,
      friendAction('Chat', () => openFriendChat(item), 'primary'),
      friendAction('Quitar', () => friendMutation(`/${item.id}`, 'DELETE', 'Amigo eliminado.')),
      friendAction('Bloquear', () => friendMutation(`/${item.id}/block`, 'POST', 'Usuario bloqueado.'), 'outline-danger'),
    ))),
    ...friendSection('Solicitudes enviadas', data.outgoing.map((item) => friendRow(
      item.user.name,
      friendAction('Cancelar', () => friendMutation(`/${item.id}`, 'DELETE', 'Solicitud cancelada.')),
    ))),
    ...friendSection('De tus viajes recientes', data.suggestions.map((user) => friendRow(
      user.name,
      friendAction('Agregar', () => addFriend(user.id), 'primary'),
    ))),
  );
  applyFriendActivity(data);
  if (!friendsList.children.length) {
    setFriendsMessage('Aún no tienes amigos. Busca a alguien por nombre para enviarle una solicitud.');
  }
}

async function addFriend(userId) {
  try {
    await friendCall('', 'POST', { user_id: userId });
    await loadFriends();
    setFriendsMessage('Solicitud enviada.');
    showAppNotice('Solicitud enviada.');
  } catch (error) {
    setFriendsMessage(error.message, true);
  }
}

async function openFriendsList() {
  if (!friendsList) return;
  openFriendId = null;
  stopFriendChatPolling();
  chatPage?.classList.remove('friend-thread-open');
  friendChatView.classList.add('d-none');
  friendsListView.classList.remove('d-none');
  setFriendsMessage('');
  try {
    await loadFriends();
  } catch (error) {
    setFriendsMessage(error.message, true);
  }
}

// Highest message id already rendered in the open chat; polling asks the server only for newer ones.
let friendLastMessageId = 0;
let friendSending = false;

function formatChatTime(value) {
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return '';
  return date.toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit' });
}

function buildFriendMessage(message) {
  const item = document.createElement('p');
  const own = message.sender_id === window.ALTOQUE_CONFIG.userId;
  item.className = `ride-message${own ? ' own' : ''}`;
  item.dataset.messageId = String(message.id);
  item.append(document.createTextNode(message.body));

  const time = document.createElement('small');
  time.className = 'd-block text-muted';
  time.textContent = formatChatTime(message.created_at);
  item.append(time);

  if (!own) {
    const report = document.createElement('button');
    report.type = 'button';
    report.className = 'btn btn-link btn-sm p-0 ms-2 text-muted';
    report.textContent = 'Reportar';
    report.addEventListener('click', async () => {
      try {
        await friendCall(`/messages/${message.id}/report`);
        report.textContent = 'Reportado';
        report.disabled = true;
      } catch (error) {
        setFriendsMessage(error.message, true);
      }
    });
    item.append(report);
  }
  return item;
}

async function loadFriendMessages() {
  if (openFriendId === null) return;
  const chatId = openFriendId;
  const isFirstLoad = friendLastMessageId === 0;
  try {
    const query = isFirstLoad ? '' : `?after=${friendLastMessageId}`;
    const result = await friendCall(`/${chatId}/messages${query}`, 'GET');
    if (chatId !== openFriendId) return;

    const nearBottom = friendMessages.scrollHeight - friendMessages.scrollTop - friendMessages.clientHeight < 80;
    let added = false;
    result.messages.forEach((message) => {
      // Skip anything already rendered (poll and send can overlap).
      if (message.id <= friendLastMessageId) return;
      friendMessages.querySelector('.friend-empty-state')?.remove();
      friendMessages.append(buildFriendMessage(message));
      friendLastMessageId = message.id;
      added = true;
    });

    if (isFirstLoad && friendLastMessageId === 0 && !added && !friendMessages.querySelector('.friend-empty-state')) {
      const empty = document.createElement('p');
      empty.className = 'friend-empty-state';
      empty.textContent = 'Aún no hay mensajes. Saluda para comenzar la conversación.';
      friendMessages.append(empty);
    }

    if (added && (isFirstLoad || nearBottom)) {
      friendMessages.scrollTop = friendMessages.scrollHeight;
    }
  } catch (error) {
    stopFriendChatPolling();
    await openFriendsList();
    setFriendsMessage('Este chat ya no está disponible.', true);
  }
}

function openFriendChat(friend) {
  openFriendId = friend.id;
  friendLastMessageId = 0;
  friendMessages.replaceChildren();
  friendChatName.textContent = friend.user.name;
  friendChatAvatar.textContent = friendInitials(friend.user.name);
  setFriendsMessage('');
  chatPage?.classList.add('friend-thread-open');
  friendsListView.classList.add('d-none');
  friendChatView.classList.remove('d-none');
  loadFriendMessages();
  stopFriendChatPolling();
  friendChatTimer = window.setInterval(loadFriendMessages, 5000);
}

function appendFriendMessage(message) {
  if (message.id <= friendLastMessageId) return;
  friendMessages.querySelector('.friend-empty-state')?.remove();
  friendMessages.append(buildFriendMessage(message));
  friendLastMessageId = message.id;
  friendMessages.scrollTop = friendMessages.scrollHeight;
}

async function sendFriendMessage(event) {
  event.preventDefault();
  const body = friendMessageInput.value.trim();
  if (openFriendId === null || !body || friendSending) return;
  const chatId = openFriendId;
  friendSending = true;
  setFriendsMessage('');
  try {
    const result = await friendCall(`/${chatId}/messages`, 'POST', { body });
    if (chatId !== openFriendId) return;
    friendMessageInput.value = '';
    appendFriendMessage(result.message);
  } catch (error) {
    setFriendsMessage(error.message, true);
  } finally {
    friendSending = false;
    friendMessageInput.focus();
  }
}

friendMessageForm?.addEventListener('submit', sendFriendMessage);
document.getElementById('friendChatBack')?.addEventListener('click', openFriendsList);

const friendSearchForm = document.getElementById('friendSearchForm');
const friendSearchInput = document.getElementById('friendSearchInput');
const friendSearchResults = document.getElementById('friendSearchResults');

async function searchFriends(event) {
  event.preventDefault();
  const term = friendSearchInput.value.trim();
  if (term.length < 2) return;
  try {
    const data = await friendCall(`/search?q=${encodeURIComponent(term)}`, 'GET');
    friendSearchResults.replaceChildren(...friendSection('Resultados', data.users.map((user) => friendRow(
      user.name,
      friendAction('Agregar', () => addFriend(user.id), 'primary'),
    ))));
    if (!data.users.length) setFriendsMessage('No encontramos usuarios con ese nombre.');
  } catch (error) {
    setFriendsMessage(error.message, true);
  }
}

friendSearchForm?.addEventListener('submit', searchFriends);

const friendShowQrBtn = document.getElementById('friendShowQrBtn');
const friendScanBtn = document.getElementById('friendScanBtn');
const friendScanCancel = document.getElementById('friendScanCancel');
const friendQrBox = document.getElementById('friendQrBox');
const friendQrCode = document.getElementById('friendQrCode');
const friendScanBox = document.getElementById('friendScanBox');
const friendScanVideo = document.getElementById('friendScanVideo');
const friendScanCanvas = document.createElement('canvas');
let friendScanStream = null;
let friendScanFrame = null;

function friendInviteLink(code) {
  return `${window.ALTOQUE_CONFIG.inviteBaseUrl}?friend_invite=${encodeURIComponent(code)}`;
}

function friendCodeFromText(text) {
  try {
    return new URL(text).searchParams.get('friend_invite') || '';
  } catch {
    return text.trim();
  }
}

async function showFriendQr() {
  if (!friendQrBox.hidden) {
    friendQrBox.hidden = true;
    return;
  }
  stopFriendScan();
  friendQrBox.hidden = false;
  try {
    const data = await friendCall('/invite', 'GET');
    friendQrCode.replaceChildren();
    new QRCode(friendQrCode, { text: friendInviteLink(data.code), width: 200, height: 200, correctLevel: QRCode.CorrectLevel.M });
  } catch (error) {
    friendQrBox.hidden = true;
    setFriendsMessage(error.message, true);
  }
}

async function startFriendScan() {
  if (friendScanStream) return;
  if (typeof jsQR === 'undefined' || !navigator.mediaDevices?.getUserMedia) {
    setFriendsMessage('Tu navegador no puede usar la cámara para escanear.', true);
    return;
  }
  friendQrBox.hidden = true;
  try {
    friendScanStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
  } catch (error) {
    setFriendsMessage('No se pudo abrir la cámara. Revisa los permisos.', true);
    return;
  }
  friendScanVideo.srcObject = friendScanStream;
  friendScanBox.hidden = false;
  await friendScanVideo.play();
  friendScanFrame = requestAnimationFrame(scanFriendFrame);
}

function scanFriendFrame() {
  if (!friendScanStream) return;
  if (friendScanVideo.readyState === friendScanVideo.HAVE_ENOUGH_DATA) {
    friendScanCanvas.width = friendScanVideo.videoWidth;
    friendScanCanvas.height = friendScanVideo.videoHeight;
    const context = friendScanCanvas.getContext('2d', { willReadFrequently: true });
    context.drawImage(friendScanVideo, 0, 0, friendScanCanvas.width, friendScanCanvas.height);
    const image = context.getImageData(0, 0, friendScanCanvas.width, friendScanCanvas.height);
    const found = jsQR(image.data, image.width, image.height);
    if (found) {
      stopFriendScan();
      redeemFriendInvite(found.data);
      return;
    }
  }
  friendScanFrame = requestAnimationFrame(scanFriendFrame);
}

function stopFriendScan() {
  if (friendScanFrame !== null) cancelAnimationFrame(friendScanFrame);
  friendScanFrame = null;
  friendScanStream?.getTracks().forEach((track) => track.stop());
  friendScanStream = null;
  if (friendScanVideo) friendScanVideo.srcObject = null;
  if (friendScanBox) friendScanBox.hidden = true;
}

async function redeemFriendInvite(text) {
  const code = friendCodeFromText(text);
  if (!code) {
    setFriendsMessage('Ese QR no es de AlToque.', true);
    return;
  }
  try {
    const result = await friendCall('/invite', 'POST', { code });
    await loadFriends();
    const message = result.status === 'accepted' ? 'Ahora son amigos.' : 'Solicitud enviada.';
    setFriendsMessage(message);
    showAppNotice(message);
    const friends = await friendCall('', 'GET');
    const friend = friends.friends.find((item) => item.id === result.friendship_id);
    if (friend) openFriendChat(friend);
  } catch (error) {
    setFriendsMessage(error.message, true);
  }
}

friendShowQrBtn?.addEventListener('click', showFriendQr);
friendScanBtn?.addEventListener('click', startFriendScan);
friendScanCancel?.addEventListener('click', stopFriendScan);

const FRIEND_INVITE_STORAGE_KEY = 'altoquePendingFriendInvite';
const friendInviteFromUrl = new URLSearchParams(window.location.search).get('friend_invite');
if (friendInviteFromUrl) {
  // Keep the invite so it survives the login flow (the QR visitor may be logged out).
  localStorage.setItem(FRIEND_INVITE_STORAGE_KEY, friendInviteFromUrl);
  history.replaceState(null, '', window.location.pathname);
}
const pendingFriendInvite = localStorage.getItem(FRIEND_INVITE_STORAGE_KEY);
if (pendingFriendInvite && window.ALTOQUE_CONFIG.userId) {
  localStorage.removeItem(FRIEND_INVITE_STORAGE_KEY);
  openChatPage('friends');
  redeemFriendInvite(pendingFriendInvite);
}

async function loadTripHistory() {
  if (!tripHistoryList) return;

  tripHistoryList.replaceChildren();
  const loading = document.createElement('p');
  loading.className = 'small text-muted mb-0';
  loading.textContent = 'Cargando viajes...';
  tripHistoryList.append(loading);

  try {
    const response = await fetch(window.ALTOQUE_CONFIG.tripsUrl, {
      headers: { Accept: 'application/json' },
    });
    if (!response.ok) throw new Error('No se pudo cargar el historial.');

    const result = await response.json();
    const trips = result.trips || [];
    tripHistoryList.replaceChildren();

    if (!trips.length) {
      const empty = document.createElement('p');
      empty.className = 'small text-muted mb-0';
      empty.textContent = 'Todavía no tienes viajes guardados.';
      tripHistoryList.append(empty);
      return;
    }

    trips.forEach((trip) => {
      const item = document.createElement('article');
      item.className = 'trip-history-item';
      const title = document.createElement('h3');
      title.textContent = `${trip.origin_label} → ${trip.destination_label}`;
      const date = document.createElement('p');
      date.textContent = trip.created_at
        ? new Intl.DateTimeFormat('es', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(trip.created_at))
        : '';
      const summary = document.createElement('p');
      const status = trip.status === 'completed' ? 'Completado' : 'Iniciado';
      summary.textContent = `${Number(trip.distance_km).toFixed(2)} km · ${trip.duration_minutes} min · ${formatMoney(trip.suggested_fare)} · ${status}`;
      item.append(title, date, summary);
      tripHistoryList.append(item);
    });
  } catch (error) {
    tripHistoryList.replaceChildren();
    const message = document.createElement('p');
    message.className = 'small text-danger mb-0';
    message.textContent = 'No se pudo cargar el historial. Intenta nuevamente.';
    tripHistoryList.append(message);
  }
}

function getPhantomProvider() {
  if (window.phantom?.solana?.isPhantom) return window.phantom.solana;
  if (window.solana?.isPhantom) return window.solana;
  return null;
}

function showWalletAddress(address) {
  walletConnectionStatus.textContent = 'Phantom conectado';
  walletPublicAddress.textContent = address;
  walletPublicAddress.classList.remove('d-none');
  connectWalletBtn.classList.add('d-none');
  disconnectWalletBtn.classList.remove('d-none');
}

async function connectPhantomWallet() {
  phantomProvider = getPhantomProvider();
  if (!phantomProvider) {
    walletConnectionStatus.textContent = 'Phantom no está disponible en este navegador.';
    return;
  }

  walletConnectionStatus.textContent = 'Solicitando conexión...';
  try {
    const connection = await phantomProvider.connect();
    const address = connection.publicKey?.toString() || phantomProvider.publicKey?.toString();
    if (!address) throw new Error('Phantom no devolvió una dirección.');
    showWalletAddress(address);
    phantomProvider.on('accountChanged', (publicKey) => {
      if (publicKey) showWalletAddress(publicKey.toString());
      else resetWalletConnection();
    });
    phantomProvider.on('disconnect', resetWalletConnection);
  } catch (error) {
    walletConnectionStatus.textContent = error.code === 4001
      ? 'Conexión cancelada.'
      : 'No se pudo conectar Phantom.';
  }
}

function resetWalletConnection() {
  walletConnectionStatus.textContent = 'Billetera no conectada';
  walletPublicAddress.textContent = '';
  walletPublicAddress.classList.add('d-none');
  connectWalletBtn.classList.remove('d-none');
  disconnectWalletBtn.classList.add('d-none');
}

async function disconnectPhantomWallet() {
  try {
    await phantomProvider?.disconnect();
  } finally {
    resetWalletConnection();
  }
}

const inboxUnreadBadge = document.getElementById('inboxUnreadBadge');
const inboxList = document.getElementById('inboxList');
const driverDocumentForm = document.getElementById('driverDocumentForm');
const driverDocumentType = document.getElementById('driverDocumentType');
const driverDocumentFile = document.getElementById('driverDocumentFile');
const driverDocumentStatus = document.getElementById('driverDocumentStatus');
const driverDocumentsList = document.getElementById('driverDocumentsList');
const driverDocumentsDue = document.getElementById('driverDocumentsDue');
const documentStatusLabels = {
  pending: 'Pendiente de revisión',
  approved: 'Aprobado',
  rejected: 'Rechazado',
};

function formatLocalDate(value) {
  if (!value) return '';
  return new Date(value).toLocaleString('es-PE', { dateStyle: 'short', timeStyle: 'short' });
}

function setUnreadBadge(count) {
  if (!inboxUnreadBadge) return;
  inboxUnreadBadge.textContent = String(count);
  inboxUnreadBadge.classList.toggle('d-none', count < 1);
}

async function refreshInboxUnread() {
  if (!inboxUnreadBadge || document.hidden) return;
  try {
    const response = await fetch(window.ALTOQUE_CONFIG.messagesUrl, {
      headers: { Accept: 'application/json' },
    });
    if (!response.ok) return;
    const result = await response.json();
    setUnreadBadge(result.unread || 0);
  } catch {
    // Badge refresh is best effort; the next tick retries.
  }
}

async function markInboxMessageRead(item, message) {
  if (message.read) return;
  message.read = true;
  item.classList.remove('unread');
  try {
    await rideRequest(`${window.ALTOQUE_CONFIG.messagesUrl}/${message.id}/read`, { method: 'POST' });
    setUnreadBadge(Math.max(0, Number(inboxUnreadBadge?.textContent || 0) - 1));
  } catch {
    message.read = false;
    item.classList.add('unread');
  }
}

function renderInboxMessage(message) {
  const wrapper = document.createElement('div');
  const item = document.createElement('button');
  item.type = 'button';
  item.className = `inbox-item${message.read ? '' : ' unread'}`;

  const head = document.createElement('div');
  head.className = 'd-flex justify-content-between small';
  const subject = document.createElement('strong');
  subject.textContent = message.subject;
  const date = document.createElement('span');
  date.className = 'text-muted';
  date.textContent = formatLocalDate(message.created_at);
  head.append(subject, date);

  const body = document.createElement('div');
  body.className = 'small';
  body.textContent = message.body;

  const from = document.createElement('div');
  from.className = 'small text-muted';
  from.textContent = message.from;

  item.append(head, body, from);
  item.addEventListener('click', () => markInboxMessageRead(item, message));
  wrapper.append(item);

  if (message.action === 'documents') {
    const action = document.createElement('button');
    action.type = 'button';
    action.className = 'btn btn-sm btn-primary mt-1 mb-2';
    action.textContent = 'Subir documentos';
    action.addEventListener('click', () => {
      window.location.assign(window.ALTOQUE_CONFIG.documentsPageUrl);
    });
    wrapper.append(action);
  }

  return wrapper;
}

async function loadInbox() {
  if (!inboxList) return;
  inboxList.replaceChildren();
  try {
    const response = await fetch(window.ALTOQUE_CONFIG.messagesUrl, {
      headers: { Accept: 'application/json' },
    });
    if (!response.ok) throw new Error('No se pudieron cargar los mensajes.');

    const result = await response.json();
    setUnreadBadge(result.unread || 0);

    if (!result.messages.length) {
      const empty = document.createElement('p');
      empty.className = 'small text-muted mb-0';
      empty.textContent = 'No tienes mensajes.';
      inboxList.append(empty);
      return;
    }
    inboxList.append(...result.messages.map(renderInboxMessage));
  } catch (error) {
    const failure = document.createElement('p');
    failure.className = 'small text-danger mb-0';
    failure.textContent = error.message;
    inboxList.append(failure);
  }
}

function setDriverDocumentStatus(message, isError = false) {
  if (!driverDocumentStatus) return;
  driverDocumentStatus.textContent = message;
  driverDocumentStatus.classList.toggle('text-danger', isError);
  driverDocumentStatus.classList.toggle('text-muted', !isError);
}

function renderDriverDocuments(result) {
  if (!driverDocumentsList) return;
  if (driverDocumentsDue) {
    driverDocumentsDue.textContent = result.due_at ? formatLocalDate(result.due_at) : 'sin fecha';
  }

  driverDocumentsList.replaceChildren(...Object.values(result.documents).map((doc) => {
    const item = document.createElement('li');
    item.className = 'mb-1';

    const label = document.createElement('strong');
    label.textContent = `${doc.label}: `;
    const state = document.createElement('span');
    state.textContent = doc.status ? documentStatusLabels[doc.status] : 'No subido';
    state.className = doc.status === 'approved'
      ? 'text-success'
      : doc.status === 'rejected' ? 'text-danger' : 'text-muted';
    item.append(label, state);

    if (doc.status === 'rejected' && doc.rejection_reason) {
      const reason = document.createElement('div');
      reason.className = 'text-danger';
      reason.textContent = `Motivo: ${doc.rejection_reason}`;
      item.append(reason);
    }
    return item;
  }));
}

async function loadDriverDocuments() {
  if (!driverDocumentsList) return;
  try {
    const response = await fetch(window.ALTOQUE_CONFIG.driverDocumentsUrl, {
      headers: { Accept: 'application/json' },
    });
    if (!response.ok) throw new Error('No se pudieron cargar los documentos.');
    renderDriverDocuments(await response.json());
  } catch (error) {
    setDriverDocumentStatus(error.message, true);
  }
}

async function uploadDriverDocument(event) {
  event.preventDefault();
  const file = driverDocumentFile.files[0];
  if (!file) {
    setDriverDocumentStatus('Selecciona un archivo.', true);
    return;
  }

  const body = new FormData();
  body.append('type', driverDocumentType.value);
  body.append('file', file);

  const submit = driverDocumentForm.querySelector('button[type="submit"]');
  submit.disabled = true;
  setDriverDocumentStatus('Subiendo documento...');

  try {
    const response = await fetch(window.ALTOQUE_CONFIG.driverDocumentsUrl, {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': window.ALTOQUE_CONFIG.csrfToken },
      body,
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) {
      const firstError = result.errors ? Object.values(result.errors)[0][0] : null;
      throw new Error(firstError || result.message || 'No se pudo subir el documento.');
    }

    renderDriverDocuments(result);
    driverDocumentFile.value = '';
    setDriverDocumentStatus('Documento enviado. Quedó pendiente de revisión.');
  } catch (error) {
    setDriverDocumentStatus(error.message, true);
  } finally {
    submit.disabled = false;
  }
}

driverDocumentForm?.addEventListener('submit', uploadDriverDocument);
if (inboxUnreadBadge) {
  refreshInboxUnread();
  window.setInterval(refreshInboxUnread, 60000);
}

if (window.ALTOQUE_CONFIG.userId) {
  checkFriendActivity();
  window.setInterval(checkFriendActivity, 30000);
}

pricingSettingsForm.addEventListener('submit', (event) => event.preventDefault());
pricingSettingsForm.addEventListener('input', () => {
  const status = document.getElementById('settingsStatus');
  if (status) status.textContent = '';
});
menuPanelButtons.forEach((button) => {
  button.addEventListener('click', () => selectMenuPanel(button.dataset.menuPanel));
});
document.getElementById('rideGoFriendsBtn')?.addEventListener('click', () => {
  chatReturnToRide = true;
  showChatScreen('friends');
});

document.addEventListener('altoque:themechange', () => setMapTheme(document.documentElement.dataset.uiTheme));
document.querySelectorAll('[data-open-login]').forEach((button) => {
  button.addEventListener('click', showLogin);
});
connectWalletBtn.addEventListener('click', connectPhantomWallet);
disconnectWalletBtn.addEventListener('click', disconnectPhantomWallet);
pricingSettingsForm.addEventListener('submit', (event) => event.preventDefault());
document.querySelectorAll('.setting-edit-btn').forEach((button) => {
  button.addEventListener('click', () => toggleSettingEditor(button));
});
requestRideBtn?.addEventListener('click', requestRide);
fareRequestRideBtn?.addEventListener('click', requestRide);
driverRequestSheetClose?.addEventListener('click', closeDriverRequestSheet);
startRideBtn?.addEventListener('click', () => changeRideStatus('start'));
completeRideBtn?.addEventListener('click', () => changeRideStatus('complete'));
cancelRideBtn?.addEventListener('click', () => changeRideStatus('cancel'));
rideMessageForm?.addEventListener('submit', sendRideMessage);
passengerOfferForm?.addEventListener('submit', submitPassengerOffer);
passengerFareOfferSelect?.addEventListener('change', () => syncPriceCustom(passengerFareOfferSelect, passengerFareCustomWrap));
passengerOfferSelect?.addEventListener('change', () => syncPriceCustom(passengerOfferSelect, passengerOfferCustomWrap));
showLoginBtn?.addEventListener('click', showLogin);
availabilityToggle?.addEventListener('change', updateDriverAvailability);
hideLoginBtn.addEventListener('click', returnToTrip);
if (!window.ALTOQUE_CONFIG.userId) showLogin();
routeForm.addEventListener('submit', drawRoute);
useLocationBtn.addEventListener('click', toggleOriginMode);
originInput.addEventListener('input', () => {
  originCoordinates = null;
  if (activeRoute && !tripIsActive) clearCalculatedRoute();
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
window.addEventListener('resize', () => routeMap.resize());

async function initializeAccountPreferences() {
  if (!window.ALTOQUE_CONFIG.userId) {
    populateRates(recommendedRates.rates);
    return;
  }
  saveRatesBtn.disabled = true;
  recalculateFareBtn.disabled = true;
  try {
    const savedRates = window.ALTOQUE_CONFIG.userRole === 'driver' && !window.ALTOQUE_CONFIG.hasAccountRates
      ? localStorage.getItem('taxiRates') : null;
    const savedLevel = window.ALTOQUE_CONFIG.accountCircuitLevel === null
      ? localStorage.getItem(CIRCUIT_LEVEL_SEEN_KEY) : null;
    const result = await rideRequest(window.ALTOQUE_CONFIG.preferenceInitUrl, {
      method: 'POST',
      body: JSON.stringify({
        theme: window.ALTOQUE_UI.theme === null ? localStorage.getItem('altoqueUiTheme') : null,
        circuitLevelSeen: savedLevel === null ? null : Number(savedLevel),
        legacyRates: savedRates === null ? null : JSON.parse(savedRates),
      }),
    });
    accountPreferences = result;
    Object.assign(recommendedRates, result.recommendation);
    if (document.readyState === 'loading') {
      await new Promise((resolve) => document.addEventListener('DOMContentLoaded', resolve, { once: true }));
    }
    document.dispatchEvent(new CustomEvent('altoque:preferences-ready', { detail: result }));
    populateRates(result.driverRates || recommendedRates.rates);
    if (result.driverRates && result.meterVersionSeen !== recommendedRates.meter_version) {
      const apply = window.confirm(`AlToque actualizó las tarifas recomendadas del taxímetro: base S/ ${Number(recommendedRates.rates.baseFare).toFixed(2)}, por km S/ ${Number(recommendedRates.rates.perKmRate).toFixed(2)}. ¿Quieres usarlas?`);
      const update = await rideRequest(window.ALTOQUE_CONFIG.meterRecommendationUrl, {
        method: 'POST',
        body: JSON.stringify({ version: recommendedRates.meter_version, apply }),
      });
      accountPreferences.driverRates = update.driverRates;
      populateRates(update.driverRates);
    }
    accountRatesReady = true;
    saveRatesBtn.disabled = false;
    recalculateFareBtn.disabled = false;
    await loadCircuit();
  } catch (error) {
    const message = error.message || 'No se pudieron cargar las preferencias de tu cuenta.';
    setRouteStatus(message, true);
    document.getElementById('settingsStatus').textContent = message;
    document.getElementById('settingsStatus').classList.add('text-danger');
    const themeHelp = document.getElementById('uiThemeHelp');
    themeHelp.textContent = message;
    themeHelp.classList.add('text-danger');
  }
}

initializeAccountPreferences();
startLocationTracking();
loadDriverAvailability();
startRidePolling();
window.setInterval(() => refreshNearbyTaxis(true), 15000);
