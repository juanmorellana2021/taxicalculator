<!DOCTYPE html>
<html lang="es">
  <head>
    <meta charset="UTF-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>AlToque</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    />
    <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" />
    <link rel="stylesheet" href="{{ asset('altoque-assets/styles.css') }}?v=settings-page-69" />
    <link rel="stylesheet" href="{{ asset('altoque-assets/ui-theme.css') }}?v=1" />
    <link rel="stylesheet" href="{{ asset('altoque-assets/topbar-auto-hide.css') }}?v=2" />
    <script>
      window.ALTOQUE_UI = {
        userId: @json(auth()->id()),
        theme: @json($preferences?->theme),
        preferencesUrl: @json(route('altoque.api.preferences.update')),
        csrfToken: @json(csrf_token()),
      };
    </script>
    <script src="{{ asset('altoque-assets/ui-theme.js') }}?v=3"></script>
    <script defer src="{{ asset('altoque-assets/topbar-auto-hide.js') }}?v=2"></script>
  </head>
  <body>
    @php
      $driverView = auth()->check() && auth()->user()->role === 'driver';
      $passengerView = ! $driverView;
    @endphp
    <div class="container-fluid app-shell py-2 px-2 px-md-3">
      <div id="authView" class="row justify-content-center d-none">
        <div class="col-lg-5 col-md-7">
          <div class="card shadow-sm border-0 auth-card">
            <div class="card-body p-4 p-md-5">
              <div class="text-center mb-4">
                <img class="login-brand-mark" src="{{ asset('altoque-assets/altoque-taxi-logo.png') }}" alt="" />
                <h1 class="h3 mb-1 login-brand-title">Al<strong>Toque</strong></h1>
                <p class="text-muted mb-0">Ingresa para usar AlToque. Después de tu contraseña recibirás un código por correo.</p>
              </div>

              @include('auth.login-form', [
                'adminPortal' => false,
                'driverPortal' => config('altoque_driver.domain') && request()->getHost() === config('altoque_driver.domain'),
              ])
              <button type="button" class="btn btn-link btn-sm text-decoration-none w-100 mt-2" id="hideLoginBtn">Volver al viaje</button>

            </div>
          </div>
        </div>
      </div>

      <main id="appView" class="driver-app">
        <nav id="topBar" class="app-topbar{{ $driverView ? ' app-topbar--driver' : '' }}">
          <div class="brand-lockup">
            <img class="brand-mark" src="{{ asset('altoque-assets/altoque-taxi-logo.png') }}" alt="" />
            <span class="brand-copy">
              <span class="brand-title">Al<strong>Toque</strong></span>
              <span class="brand-subtitle">Tu taxi, más cerca</span>
            </span>
          </div>
          <div class="topbar-actions">
            @auth
              @if (auth()->user()->role === 'driver')
                <div class="topbar-availability">
                  <label for="availabilityToggle" class="topbar-availability-label">Disponible</label>
                  <div class="form-check form-switch">
                    <input id="availabilityToggle" class="form-check-input" type="checkbox" role="switch" aria-describedby="availabilityStatus" />
                  </div>
                  <span id="availabilityStatus" class="topbar-availability-status" role="status">Desconectado</span>
                </div>
              @endif
            @endauth
            <div class="dropdown">
              <button class="btn settings-trigger" id="appMenuToggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Abrir menú de cuenta">
                <i class="bi bi-list" aria-hidden="true"></i>
                <span class="visually-hidden">Menú</span>
              </button>
              <div class="dropdown-menu dropdown-menu-end settings-menu app-account-menu p-2">
                <nav class="app-menu-nav" aria-label="Menú de cuenta">
                  <button class="app-menu-link" type="button" data-menu-panel="profile" aria-pressed="false"><i class="bi bi-person" aria-hidden="true"></i><span>Perfil</span></button>
                  <button class="app-menu-link" type="button" data-menu-panel="wallet" aria-pressed="false"><i class="bi bi-wallet2" aria-hidden="true"></i><span>Billetera</span></button>
                  @auth
                    <button class="app-menu-link" type="button" data-menu-panel="ride" aria-pressed="false"><i class="bi bi-car-front" aria-hidden="true"></i><span>Viajes</span></button>
                    <button class="app-menu-link" type="button" data-menu-panel="circuit" aria-pressed="false"><i class="bi bi-controller" aria-hidden="true"></i><span>AlToque Circuit</span></button>
                    <button class="app-menu-link" type="button" data-menu-panel="friends" aria-pressed="false"><i class="bi bi-chat-dots" aria-hidden="true"></i><span>Chat</span><span id="friendsUnreadBadge" class="badge rounded-pill text-bg-danger ms-auto d-none">0</span></button>
                  @endauth
                  @auth
                    <button class="app-menu-link" type="button" data-menu-panel="inbox" aria-pressed="false"><i class="bi bi-envelope" aria-hidden="true"></i><span>Mensajes</span><span id="inboxUnreadBadge" class="badge rounded-pill text-bg-danger ms-auto d-none">0</span></button>
                  @endauth
                  @auth
                    @if (auth()->user()->role === 'driver')
                      <a class="app-menu-link" href="{{ route('altoque.vehicle.edit') }}"><i class="bi bi-car-front" aria-hidden="true"></i><span>Mi vehículo</span></a>
                      <a class="app-menu-link" href="{{ route('altoque.documents') }}"><i class="bi bi-file-earmark-person" aria-hidden="true"></i><span>Mis documentos</span></a>
                      <a class="app-menu-link" href="{{ route('altoque.book') }}"><i class="bi bi-journal-bookmark" aria-hidden="true"></i><span>Mi libro de clientes</span></a>
                    @else
                      <a class="app-menu-link" href="{{ route('altoque.drivers') }}"><i class="bi bi-person-heart" aria-hidden="true"></i><span>Mis conductores</span></a>
                    @endif
                  @endauth
                  @auth
                    <a class="app-menu-link" href="{{ route('altoque.mode') }}"><i class="bi bi-arrow-left-right" aria-hidden="true"></i><span>Cambiar modo</span></a>
                  @endauth
                  @if ($driverView)
                    <button class="app-menu-link" type="button" data-menu-panel="settings" aria-pressed="false"><i class="bi bi-sliders" aria-hidden="true"></i><span>Ajustes</span></button>
                  @endif
                  @if (config('altoque_driver.domain') && ! (auth()->check() && auth()->user()->role === 'driver'))
                    <a class="app-menu-link" href="{{ route('driver.login') }}"><i class="bi bi-person-badge" aria-hidden="true"></i><span>Entrar como conductor</span></a>
                  @endif
                  <button class="app-menu-link" type="button" data-menu-panel="help" aria-pressed="false"><i class="bi bi-question-circle" aria-hidden="true"></i><span>Ayuda</span></button>
                </nav>
                <div class="availability-control mb-2">
                  <label for="uiNightToggle" class="form-label mb-0">Modo nocturno</label>
                  <div class="form-check form-switch mb-0">
                    <input id="uiNightToggle" class="form-check-input" type="checkbox" role="switch" aria-describedby="uiThemeHelp" />
                  </div>
                </div>
                <p id="uiThemeHelp" class="small text-muted px-1">Cambia los colores de la interfaz y del mapa.</p>


                @auth
                  <section class="app-menu-panel" data-menu-content="inbox" hidden>
                    <h2 class="h6 mb-2">Mensajes</h2>
                    <p class="small text-muted mb-2">Avisos de AlToque y mensajes de la administración.</p>
                    <div id="inboxList" class="inbox-list" aria-live="polite"><p class="small text-muted mb-0">Cargando mensajes...</p></div>
                  </section>
                @endauth

                <section class="app-menu-panel" data-menu-content="settings" hidden>
                  <h2 class="h6 mb-1">Ajustes</h2>
                  <p class="small text-muted mb-3">Tus tarifas se guardan en tu cuenta. La base y el precio por km se usan en el taxímetro.</p>
                  <p id="settingsStatus" class="settings-status" role="status" aria-live="polite"></p>
                <form id="pricingSettingsForm">
                  <h3 class="h6 mb-2">Tarifas del viaje</h3>
                  <div class="settings-list">
                    <div class="setting-item" data-setting-item="baseFare">
                      <div class="setting-summary">
                        <span class="setting-label">Base</span>
                        <strong class="setting-value" data-setting-value="baseFare">S/ 8.00</strong>
                        <button class="btn btn-link btn-sm setting-edit-btn" type="button" data-setting-edit="baseFare" data-setting-label="Base" aria-label="Editar Base" aria-expanded="false"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Editar</span></button>
                      </div>
                      <div class="setting-editor d-none"><label for="baseFare" class="visually-hidden">Base (S/)</label><input id="baseFare" type="number" step="0.1" min="0" class="form-control" value="8" /></div>
                    </div>
                    <div class="setting-item" data-setting-item="perKmRate">
                      <div class="setting-summary">
                        <span class="setting-label">Por km</span>
                        <strong class="setting-value" data-setting-value="perKmRate">S/ 3.50</strong>
                        <button class="btn btn-link btn-sm setting-edit-btn" type="button" data-setting-edit="perKmRate" data-setting-label="Por km" aria-label="Editar por km" aria-expanded="false"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Editar</span></button>
                      </div>
                      <div class="setting-editor d-none"><label for="perKmRate" class="visually-hidden">Por km (S/)</label><input id="perKmRate" type="number" step="0.1" min="0" class="form-control" value="3.5" /></div>
                    </div>
                    <div class="setting-item" data-setting-item="waitingRate">
                      <div class="setting-summary">
                        <span class="setting-label">Espera/min</span>
                        <strong class="setting-value" data-setting-value="waitingRate">S/ 0.80</strong>
                        <button class="btn btn-link btn-sm setting-edit-btn" type="button" data-setting-edit="waitingRate" data-setting-label="Espera por minuto" aria-label="Editar espera por minuto" aria-expanded="false"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Editar</span></button>
                      </div>
                      <div class="setting-editor d-none"><label for="waitingRate" class="visually-hidden">Espera/min (S/)</label><input id="waitingRate" type="number" step="0.1" min="0" class="form-control" value="0.8" /></div>
                    </div>
                    <div class="setting-item" data-setting-item="airportFee">
                      <div class="setting-summary">
                        <span class="setting-label">Extra aeropuerto</span>
                        <strong class="setting-value" data-setting-value="airportFee">S/ 10.00</strong>
                        <button class="btn btn-link btn-sm setting-edit-btn" type="button" data-setting-edit="airportFee" data-setting-label="Extra aeropuerto" aria-label="Editar extra aeropuerto" aria-expanded="false"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Editar</span></button>
                      </div>
                      <div class="setting-editor d-none"><label for="airportFee" class="visually-hidden">Extra aeropuerto (S/)</label><input id="airportFee" type="number" step="0.1" min="0" class="form-control" value="10" /></div>
                    </div>
                    <div class="setting-item" data-setting-item="terrainFactor">
                      <div class="setting-summary">
                        <span class="setting-label">Terreno</span>
                        <strong class="setting-value" data-setting-value="terrainFactor">Cuesta empinada</strong>
                        <button class="btn btn-link btn-sm setting-edit-btn" type="button" data-setting-edit="terrainFactor" data-setting-label="Terreno" aria-label="Editar terreno" aria-expanded="false"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Editar</span></button>
                      </div>
                      <div class="setting-editor d-none"><label for="terrain" class="visually-hidden">Terreno</label><select id="terrain" class="form-select"><option value="1">Plano</option><option value="1.2">Pendiente moderada</option><option value="1.5" selected>Cuesta empinada</option><option value="1.8">Ruta muy difícil</option></select></div>
                    </div>
                    <div class="setting-item" data-setting-item="tripType">
                      <div class="setting-summary">
                        <span class="setting-label">Tipo de viaje</span>
                        <strong class="setting-value" data-setting-value="tripType">Estándar</strong>
                        <button class="btn btn-link btn-sm setting-edit-btn" type="button" data-setting-edit="tripType" data-setting-label="Tipo de viaje" aria-label="Editar tipo de viaje" aria-expanded="false"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Editar</span></button>
                      </div>
                      <div class="setting-editor d-none"><label for="tripType" class="visually-hidden">Tipo de viaje</label><select id="tripType" class="form-select"><option value="standard">Estándar</option><option value="airport">Aeropuerto</option><option value="night">Nocturno</option><option value="long">Ruta larga</option></select></div>
                    </div>
                    <div class="setting-item" data-setting-item="fuelFactor">
                      <div class="setting-summary">
                        <span class="setting-label">Combustible</span>
                        <strong class="setting-value" data-setting-value="fuelFactor">1.15×</strong>
                        <button class="btn btn-link btn-sm setting-edit-btn" type="button" data-setting-edit="fuelFactor" data-setting-label="Combustible" aria-label="Editar combustible" aria-expanded="false"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Editar</span></button>
                      </div>
                      <div class="setting-editor d-none"><label for="fuelFactor" class="visually-hidden">Combustible</label><input id="fuelFactor" type="number" step="0.05" min="0" value="1.15" class="form-control" /></div>
                    </div>
                    <div class="setting-item" data-setting-item="nightMultiplier">
                      <div class="setting-summary">
                        <span class="setting-label">Multiplicador nocturno</span>
                        <strong class="setting-value" data-setting-value="nightMultiplier">1.20×</strong>
                        <button class="btn btn-link btn-sm setting-edit-btn" type="button" data-setting-edit="nightMultiplier" data-setting-label="Multiplicador nocturno" aria-label="Editar multiplicador nocturno" aria-expanded="false"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Editar</span></button>
                      </div>
                      <div class="setting-editor d-none"><label for="nightMultiplier" class="visually-hidden">Multiplicador nocturno</label><input id="nightMultiplier" type="number" step="0.05" min="1" value="1.2" class="form-control" /></div>
                    </div>
                    <div class="setting-item" data-setting-item="waitingMinutes">
                      <div class="setting-summary">
                        <span class="setting-label">Espera</span>
                        <strong class="setting-value" data-setting-value="waitingMinutes">0 min</strong>
                        <button class="btn btn-link btn-sm setting-edit-btn" type="button" data-setting-edit="waitingMinutes" data-setting-label="Espera" aria-label="Editar espera" aria-expanded="false"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Editar</span></button>
                      </div>
                      <div class="setting-editor d-none"><label for="waitingMinutes" class="visually-hidden">Espera (min)</label><input id="waitingMinutes" type="number" min="0" value="0" class="form-control" /></div>
                    </div>
                  </div>
                  <button id="recalculateFareBtn" type="button" class="btn btn-primary w-100 mt-2">Calcular tarifa</button>
                  <button id="saveRatesBtn" type="button" class="btn btn-link btn-sm w-100 mt-0">Guardar ajustes</button>
                </form>
                </section>

                @auth
                  <section id="rideCenter" class="app-menu-panel" data-menu-content="ride" hidden aria-labelledby="rideCenterHeading">
                    <div class="ride-center-header">
                      <div>
                        <h2 id="rideCenterHeading" class="h6 mb-0">Viajes</h2>
                      </div>
                      <span id="rideStatusBadge" class="ride-status-badge">Sin viaje activo</span>
                    </div>
                    <p id="rideCenterMessage" class="small text-muted mb-3" role="status" aria-live="polite"></p>
                    <div id="rideIdleHint" class="mb-3">
                      <p class="small text-muted mb-2">No tienes un viaje activo. Para chatear con tus amigos, abre la lista de amigos.</p>
                      <button id="rideGoFriendsBtn" class="btn btn-outline-primary btn-sm w-100" type="button"><i class="bi bi-people me-1" aria-hidden="true"></i>Ir a chat con amigos</button>
                    </div>

                    @if (auth()->user()->role === 'passenger')
                      <button id="requestRideBtn" class="btn btn-primary w-100 mb-2" type="button" disabled>Solicitar viaje con esta tarifa</button>
                    @endif

                    @if (auth()->user()->role === 'driver')
                      <div id="incomingRides" class="incoming-rides" aria-live="polite"></div>
                    @endif

                    <div id="activeRidePanel" class="active-ride-panel d-none">
                      <div id="activeRideSummary" class="active-ride-summary"></div>
                      <section id="rideOffersPanel" class="ride-offers d-none" aria-labelledby="rideOffersHeading">
                        <div class="ride-offers-header">
                          <h3 id="rideOffersHeading" class="h6 mb-0">Ofertas de conductores</h3>
                          <span id="rideOffersMeta" class="small text-muted"></span>
                        </div>
                        <div id="rideOfferList" class="ride-offer-list" aria-live="polite"></div>
                        <form id="passengerOfferForm" class="ride-offer-form">
                          <label for="passengerOfferSelect" class="form-label small mb-1">Tu precio</label>
                          <div class="input-group input-group-sm">
                            <select id="passengerOfferSelect" class="form-select"></select>
                            <button class="btn btn-outline-primary" type="submit">Enviar oferta</button>
                          </div>
                          <div id="passengerOfferCustomWrap" class="input-group input-group-sm mt-2" hidden>
                            <span class="input-group-text">S/</span>
                            <input id="passengerOfferInput" class="form-control" type="number" step="0.01" min="0" inputmode="decimal" aria-label="Otro precio" />
                          </div>
                          <p id="passengerOfferHint" class="small text-muted mb-0 mt-1"></p>
                        </form>
                      </section>
                      <ol id="activeCircuitStops" class="circuit-ride-stops d-none" aria-label="Paradas del circuito"></ol>
                      <div class="d-flex flex-wrap gap-2 mb-3">
                        <button id="startRideBtn" class="btn btn-primary btn-sm d-none" type="button">Iniciar viaje</button>
                        <button id="completeRideBtn" class="btn btn-success btn-sm d-none" type="button">Completar viaje</button>
                        <button id="cancelRideBtn" class="btn btn-outline-danger btn-sm" type="button">Cancelar</button>
                      </div>
                      <div id="rideChat" class="ride-chat d-none">
                        <h3 class="h6">Chat del viaje</h3>
                        <div id="rideMessages" class="ride-messages" aria-live="polite"></div>
                        <form id="rideMessageForm" class="ride-message-form">
                          <label for="rideMessageInput" class="visually-hidden">Mensaje</label>
                          <input id="rideMessageInput" class="form-control" type="text" maxlength="1000" autocomplete="off" placeholder="Escribe un mensaje" required />
                          <button class="btn btn-primary" type="submit">Enviar</button>
                        </form>
                      </div>
                    </div>
                    <section class="mt-4" aria-labelledby="tripHistoryHeading">
                      <h3 id="tripHistoryHeading" class="h6 mb-2">Historial de viajes</h3>
                      <div id="tripHistoryList" class="trip-history-list" aria-live="polite"><p class="small text-muted mb-0">Cargando viajes...</p></div>
                    </section>
                  </section>
                @endauth

                @auth
                  <section id="friendsPanel" class="app-menu-panel" data-menu-content="friends" hidden>
                    <div id="friendsListView" class="friends-list-view">
                      <div class="friends-intro">
                        <div>
                          <p class="friends-eyebrow">ALTOQUE CHAT</p>
                          <h2>Conversaciones</h2>
                          <p>Conecta con tus amigos y compañeros de viaje.</p>
                        </div>
                        <span class="friends-intro-icon" aria-hidden="true"><i class="bi bi-chat-dots"></i></span>
                      </div>
                      <p id="friendsMessage" class="small text-muted" role="status" aria-live="polite"></p>
                      <form id="friendSearchForm" class="friend-search-form">
                        <label for="friendSearchInput" class="visually-hidden">Buscar usuario por nombre</label>
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input id="friendSearchInput" class="form-control" type="search" minlength="2" maxlength="60" autocomplete="off" placeholder="Buscar por nombre" required />
                        <button class="btn" type="submit">Buscar</button>
                      </form>
                      <div class="friend-quick-actions">
                        <button id="friendShowQrBtn" class="btn" type="button"><i class="bi bi-qr-code" aria-hidden="true"></i>Mi código QR</button>
                        <button id="friendScanBtn" class="btn" type="button"><i class="bi bi-camera" aria-hidden="true"></i>Escanear QR</button>
                      </div>
                      <div id="friendQrBox" class="text-center mb-2" hidden>
                        <div id="friendQrCode" class="d-inline-block"></div>
                        <p class="small text-muted mt-2 mb-0">Pídele que escanee este código.</p>
                      </div>
                      <div id="friendScanBox" class="mb-2" hidden>
                        <video id="friendScanVideo" class="w-100 rounded" playsinline muted></video>
                        <button id="friendScanCancel" class="btn btn-link btn-sm p-0" type="button">Cancelar escaneo</button>
                      </div>
                      <div id="friendSearchResults"></div>
                      <div id="friendsList" class="friends-list"></div>
                    </div>
                    <div id="friendChatView" class="friend-chat-view d-none">
                      <div class="friend-chat-header">
                        <button id="friendChatBack" class="friend-chat-back" type="button" aria-label="Volver a conversaciones"><i class="bi bi-arrow-left" aria-hidden="true"></i></button>
                        <span id="friendChatAvatar" class="friend-avatar" aria-hidden="true"></span>
                        <div class="friend-chat-identity">
                          <strong id="friendChatName"></strong>
                          <span>Conversación en AlToque</span>
                        </div>
                      </div>
                      <div id="friendMessages" class="friend-messages" aria-live="polite" aria-label="Mensajes de la conversación"></div>
                      <p id="friendChatStatus" class="friend-chat-status" role="status" aria-live="polite"></p>
                      <form id="friendMessageForm" class="friend-message-form">
                        <label for="friendMessageInput" class="visually-hidden">Mensaje</label>
                        <input id="friendMessageInput" class="form-control" type="text" maxlength="1000" autocomplete="off" placeholder="Escribe un mensaje" required />
                        <button class="friend-send-button" type="submit" aria-label="Enviar mensaje"><i class="bi bi-send-fill" aria-hidden="true"></i></button>
                      </form>
                    </div>
                  </section>
                @endauth

                <section class="app-menu-panel" data-menu-content="help" hidden>
                  <h2 class="h6 mb-2">Ayuda</h2>
                  <div class="help-list small">
                    <p><strong>Ubicación:</strong> permite el acceso a la ubicación para usarla como punto de partida.</p>
                    <p><strong>Destino:</strong> escribe o dicta el destino y elige una sugerencia para trazar la ruta.</p>
                    <p class="mb-0"><strong>Tarifa:</strong> revisa los ajustes del viaje antes de iniciar.</p>
                  </div>
                </section>

                @auth
                  <form method="post" action="{{ route('logout') }}" class="app-menu-logout">
                    @csrf
                    <button class="btn btn-outline-secondary btn-sm w-100" type="submit"><i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Cerrar sesión</button>
                  </form>
                @endauth
              </div>
            </div>
          </div>
        </nav>
        @if ($driverView && ! auth()->user()->driverSettings?->hasVehicleDetails())
          <div class="alert alert-warning mx-2 mt-2 mb-0" role="status">
            Completa los datos de tu vehículo para estar disponible y recibir viajes.
            <a href="{{ route('altoque.vehicle.edit') }}" class="alert-link">Completar vehículo</a>
          </div>
        @endif
        @if ($driverView && ! auth()->user()->hasSubmittedLicense())
          <div class="alert alert-warning mx-2 mt-2 mb-0" role="status">
            Sube tu licencia de conducir para estar disponible y aceptar nuevos viajes.
            <a href="{{ route('altoque.documents') }}" class="alert-link">Subir licencia</a>
          </div>
        @endif
        @if (auth()->check() && ! $driverView && ($pendingDriverRequests = auth()->user()->driverLinks()->where('status', 'pending')->count()) > 0)
          <div class="alert alert-info mx-2 mt-2 mb-0" role="status">
            Tienes {{ $pendingDriverRequests }} solicitud(es) de conductores que quieren agregarte a su libro.
            <a href="{{ route('altoque.drivers') }}" class="alert-link">Revisar</a>
          </div>
        @endif
        <button id="showTopBarBtn" class="show-topbar-btn" type="button" aria-label="Mostrar menú de cuenta" aria-controls="topBar">
          <i class="bi bi-chevron-down" aria-hidden="true"></i>
        </button>

        <section id="tripPlanner" class="trip-planner" aria-labelledby="tripHeading">
          <div class="trip-heading">
            <p class="eyebrow mb-1">MODO TAXI · CUSCO</p>
            <h1 id="tripHeading" class="h3 mb-1">Nuevo viaje</h1>
            <p class="text-muted mb-0">Tu ubicación es el punto de partida.</p>
          </div>

          <div class="trip-layout">
            <form id="routeForm" class="route-form">
              <input id="distance" type="hidden" value="" />
              <div class="route-fields">
                <div class="route-field pickup-field d-none d-md-block">
                  <span class="route-point pickup-point" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
                  <label for="originInput" class="form-label">Punto de partida</label>
                  <input
                    id="originInput"
                    class="form-control"
                    type="text"
                    placeholder="Esperando ubicación..."
                    autocomplete="street-address"
                    readonly
                  />
                </div>

                <div class="route-field destination-field">
                  <span class="route-point destination-point" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
                  <div class="destination-label-row">
                    <label for="destinationInput" class="form-label">Destino del cliente</label>
                    <button class="btn btn-link btn-sm px-0 origin-toggle" id="useLocationBtn" type="button">
                      <i class="bi bi-arrow-down-up" aria-hidden="true"></i>
                      Cambiar origen
                    </button>
                  </div>
                  <div class="destination-search">
                    <div class="destination-search-control">
                      <input
                        id="destinationInput"
                        class="form-control"
                        type="text"
                        placeholder="Busca una dirección o lugar"
                        autocomplete="off"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-expanded="false"
                        aria-controls="destinationSuggestions"
                        aria-haspopup="listbox"
                        required
                      />
                      <button id="destinationVoiceBtn" class="destination-voice-btn" type="button" aria-label="Buscar destino por voz" title="Buscar destino por voz" aria-pressed="false">
                        <i class="bi bi-mic-fill" aria-hidden="true"></i>
                      </button>
                    </div>
                    <div id="destinationSuggestions" class="destination-suggestions d-none" role="listbox" aria-label="Destinos cercanos"></div>
                    <div id="destinationAttribution" class="destination-attribution d-none"></div>
                  </div>
                  <p id="destinationVoiceStatus" class="destination-voice-status" role="status" aria-live="polite"></p>
                  <div id="destinationSelectedDetail" class="destination-selected-detail d-none" aria-live="polite"></div>
                </div>
              </div>

              @auth
                @if (auth()->user()->role === 'passenger')
                  <section id="circuitRidePicker" class="circuit-ride-picker d-none" aria-labelledby="circuitRideHeading">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <h2 id="circuitRideHeading" class="h6 mb-0">Circuit Ride</h2>
                      <button id="circuitRideCloseBtn" class="btn btn-link btn-sm p-0" type="button">Quitar circuito</button>
                    </div>
                    <div class="form-check">
                      <input id="circuitRideToggle" class="form-check-input" type="checkbox" disabled />
                      <label class="form-check-label fw-semibold" for="circuitRideToggle">Completar un circuito en este viaje</label>
                    </div>
                    <p id="circuitRideJoinPrompt" class="small text-muted mb-2">Activa Taxi Hunt en AlToque Circuit para elegir una ruta con paradas y ganar XP.</p>
                    <button id="circuitRideJoinBtn" class="btn btn-outline-primary btn-sm mb-2" type="button">Activar Taxi Hunt</button>
                    <div id="circuitRideOptions" class="d-none">
                      <label class="form-label small mt-1 mb-1" for="circuitLevelSelect">Ruta arqueológica sugerida · Cusco</label>
                      <select id="circuitLevelSelect" class="form-select form-select-sm"></select>
                      <ol id="circuitStopPreview" class="circuit-stop-preview mb-0" aria-live="polite"></ol>
                      <p class="small text-muted mt-2 mb-0">La tarifa estima todo el recorrido. Tiempo de visita y entradas no incluidos.</p>
                    </div>
                    <p id="circuitRideStatus" class="small text-muted mb-0 mt-2" role="status" aria-live="polite"></p>
                  </section>
                @endif
              @endauth

              <div class="fare-mode-row mt-1{{ $passengerView ? ' fare-mode-row--single' : '' }}">
                <button id="routeButton" class="btn btn-primary py-2" type="submit">
                  <i class="bi bi-sign-turn-right me-2" aria-hidden="true"></i>
                  Calcular tarifa
                </button>
                <button id="meterModeBtn" class="btn btn-warning py-2 fw-semibold {{ $passengerView ? 'd-none' : '' }}" type="button" aria-controls="taxiMeter" aria-expanded="false">
                  <i class="bi bi-speedometer2 me-2" aria-hidden="true"></i>
                  Modo taxímetro
                </button>
              </div>
              <p id="routeStatus" class="route-status small mt-2 mb-0" role="status" aria-live="polite">
                Obteniendo ubicación actual...
              </p>
            </form>

            <div id="tripMapStage" class="trip-map-stage">
              <div id="routeMap" class="route-map" role="application" aria-label="Mapa de la ruta"></div>
              <div class="map-status-chip">
                <span id="locationBadge" class="location-badge">Buscando ubicación</span>
                <span id="nearbyTaxisBadge" class="nearby-taxis-badge">Buscando taxis cercanos...</span>
                <span id="circuitMapBadge" class="circuit-map-badge d-none">TAXI HUNT · CIRCUIT</span>
              </div>
              <section id="taxiMeter" class="taxi-meter d-none" aria-label="Taxímetro">
                <div class="taxi-meter-head">
                  <span class="taxi-meter-title">Taxímetro</span>
                  <span id="meterStatus" class="taxi-meter-status">Listo para iniciar</span>
                  <button id="meterCloseBtn" class="taxi-meter-close" type="button" aria-label="Cerrar taxímetro" title="Cerrar"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                </div>
                <div id="meterFare" class="taxi-meter-fare">S/ 0.00</div>
                <div class="taxi-meter-stats">
                  <span id="meterDistance">0.00 km</span>
                  <span id="meterTime">00:00</span>
                </div>
                <div class="taxi-meter-roles" role="group" aria-label="Quién usa el taxímetro">
                  <button type="button" class="btn btn-sm active" data-meter-role="driver">Conductor</button>
                  <button type="button" class="btn btn-sm" data-meter-role="client">Cliente</button>
                </div>
                <div class="taxi-meter-actions">
                  <button id="meterStartBtn" type="button" class="btn btn-success">Iniciar</button>
                  <button id="meterStopBtn" type="button" class="btn btn-danger" disabled>Detener</button>
                  <button id="meterResetBtn" type="button" class="btn btn-outline-secondary" disabled>Nuevo</button>
                </div>
              </section>
              <button id="centerLocationBtn" class="btn btn-light map-center-btn" type="button" aria-label="Centrar en mi ubicación" title="Centrar en mi ubicación">
                <i class="bi bi-crosshair2" aria-hidden="true"></i>
              </button>
              <div id="tripNavOverlay" class="trip-nav-overlay d-none">
                <div class="trip-nav-card">
                  <div>
                    <span class="active-trip-label">VIAJE EN CURSO</span>
                    <strong id="activeTripDestination">Destino</strong>

                  </div>
                  <button id="endTripBtn" class="btn btn-danger" type="button">Finalizar viaje</button>
                </div>
              </div>
            </div>
          </div>
        </section>

        <section id="fareReview" class="fare-review d-none" aria-labelledby="fareReviewHeading">
          <button id="tripDetailsToggleBtn" class="btn btn-light trip-details-toggle trip-details-toggle-expanded d-flex align-items-center justify-content-center position-absolute top-0 start-50 translate-middle-x" type="button" aria-label="Ocultar tarifa y destino" title="Ocultar tarifa y destino" aria-controls="routeForm fareReview" aria-expanded="true">
            <span class="trip-details-grabber" aria-hidden="true"></span>
            <i class="bi bi-chevron-down d-none d-md-inline" aria-hidden="true"></i>
            <span class="trip-details-toggle-label d-none d-md-inline">Ocultar</span>
          </button>
          <div class="review-topline">
            <div>
              <p class="eyebrow mb-1">PASO 2 · PROPUESTA PARA EL CLIENTE</p>
              <h2 id="fareReviewHeading" class="h4 mb-0">Resumen de tarifa</h2>
            </div>
            <button id="editTripBtn" class="btn btn-outline-secondary btn-sm" type="button">Editar viaje</button>
          </div>

          <div id="routeSummary" class="route-summary d-none" aria-live="polite">
            <span><strong><span id="routeDistance">0.00</span> km</strong></span>
            <span id="routeDuration">0 min estimados</span>
          </div>
          <div id="circuitFareSummary" class="circuit-fare-summary d-none">
            <strong id="circuitFareTitle" class="small"></strong>
            <ol id="circuitFareStops" class="circuit-stop-preview mb-0"></ol>
          </div>

          <div class="review-price-block">
            <span class="currency-badge" aria-hidden="true">S/</span>
            <span class="fare-label">Tarifa sugerida</span>
            <strong id="totalFare">S/ 0.00</strong>
          </div>

          <details class="fare-details">
            <summary>Ver desglose de tarifa</summary>
            <ul class="fare-breakdown">
              <li><span>Base</span><strong id="baseResult">S/ 0.00</strong></li>
              <li><span>Distancia y combustible</span><strong id="distanceResult">S/ 0.00</strong></li>
              <li><span>Recargo por terreno</span><strong id="terrainResult">S/ 0.00</strong></li>
              <li><span>Tiempo de espera</span><strong id="waitingResult">S/ 0.00</strong></li>
              <li><span>Ajustes del viaje</span><strong id="extraResult">S/ 0.00</strong></li>
            </ul>
          </details>

          @auth
            @if (auth()->user()->role === 'passenger')
              <div class="mb-2">
                <label for="passengerFareOfferSelect" class="form-label small mb-1">Tu precio para este viaje (opcional)</label>
                <select id="passengerFareOfferSelect" class="form-select">
                  <option value="">Sin oferta (tarifa sugerida)</option>
                </select>
                <div id="passengerFareCustomWrap" class="input-group mt-2" hidden>
                  <span class="input-group-text">S/</span>
                  <input id="passengerFareOfferInput" class="form-control" type="number" step="0.01" min="0" inputmode="decimal" placeholder="0.00" aria-label="Otro precio" />
                </div>
              </div>
              <button id="fareRequestRideBtn" class="btn btn-primary btn-lg w-100" type="button" disabled>Solicitar viaje con esta tarifa</button>
            @endif
          @endauth
          <button id="startTripBtn" class="btn btn-primary btn-lg w-100{{ $passengerView ? ' d-none' : '' }}" type="button">
            Cliente aceptó · Iniciar viaje
          </button>
          <p class="small text-muted text-center mt-2 mb-0{{ $passengerView ? ' d-none' : '' }}">Confirma con el cliente antes de iniciar.</p>
        </section>
      </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
    <script>
      window.ALTOQUE_CONFIG = {
        csrfToken: @json(csrf_token()),
        destinationSuggestionsUrl: @json(route('altoque.api.destination-suggestions')),
        transcribeDestinationUrl: @json(route('altoque.api.transcribe-destination')),
        tripsUrl: @json(route('altoque.api.trips.store')),
        driverAvailabilityUrl: @json(route('altoque.api.driver.availability')),
        driverAvailabilityUpdateUrl: @json(route('altoque.api.driver.availability.update')),
        driverLocationUrl: @json(route('altoque.api.driver.location')),
        nearbyTaxisUrl: @json(route('altoque.api.taxis.nearby')),
        ridesUrl: @json(route('altoque.api.rides.store')),
        activeRideUrl: @json(route('altoque.api.rides.active')),
        fareQuoteUrl: @json(route('altoque.api.fare-quote')),
        nearbyRidesUrl: @json(route('altoque.api.rides.nearby')),
        friendsUrl: @json(route('altoque.api.friends.index')),
        inviteBaseUrl: @json(route('altoque')),
        circuitUrl: @json(route('altoque.api.circuit.index')),
        walletUrl: @json(route('altoque.api.wallet.show')),
        walletPayoutAccountUrl: @json(route('altoque.api.wallet.payout-account.update')),
        walletAddressUrl: @json(route('altoque.api.wallet.address.update')),
        messagesUrl: @json(route('altoque.api.messages.index')),
        driverDocumentsUrl: @json(route('altoque.api.driver.documents.index')),
        documentsPageUrl: @json(route('altoque.documents')),
        userRole: @json(auth()->check() ? auth()->user()->role : null),
        userId: @json(auth()->id()),
        hasAccountRates: @json($preferences?->driver_rates !== null),
        accountCircuitLevel: @json($preferences?->circuit_level_seen),
        preferenceInitUrl: @json(route('altoque.api.preferences.initialize')),
        preferenceUrl: @json(route('altoque.api.preferences.update')),
        preferenceRatesUrl: @json(route('altoque.api.preferences.rates')),
        meterRecommendationUrl: @json(route('altoque.api.preferences.meter-recommendation')),
        recommendation: @json($recommendation),
      };
    </script>
    <div id="chatPage" class="chat-page" hidden>
      <header class="chat-page-header">
        <button id="chatPageBack" class="btn btn-link p-0" type="button" aria-label="Volver"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></button>
        <h1 id="chatPageTitle" class="h6 mb-0">Viajes</h1>
      </header>
      <div id="chatPageBody" class="chat-page-body"></div>
    </div>
    <div id="profilePage" class="chat-page" hidden>
      <header class="chat-page-header">
        <button id="profilePageBack" class="btn btn-link p-0" type="button" aria-label="Volver"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></button>
        <h1 class="h6 mb-0">Perfil</h1>
      </header>
      <div class="chat-page-body">
        <section>
          @auth
            <dl class="profile-details mb-3">
              <div><dt>Nombre</dt><dd>{{ auth()->user()->name ?: 'Sin nombre' }}</dd></div>
              <div><dt>Correo</dt><dd>{{ auth()->user()->email }}</dd></div>
              <div><dt>Verificación</dt><dd>{{ auth()->user()->hasVerifiedEmail() ? 'Verificado' : 'Pendiente' }}</dd></div>
            </dl>
            <p class="small text-muted mb-0">La edición de datos de perfil todavía no está disponible.</p>
          @else
            <p class="small text-muted">Ingresa para guardar y consultar tus viajes.</p>
            <button id="showLoginBtn" class="btn btn-primary btn-sm w-100" type="button">Ingresar a cuenta</button>
          @endauth
        </section>
      </div>
    </div>
    <div id="walletPage" class="chat-page" hidden>
      <header class="chat-page-header">
        <button id="walletPageBack" class="btn btn-link p-0" type="button" aria-label="Volver"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></button>
        <h1 class="h6 mb-0">Billetera</h1>
      </header>
      <div class="chat-page-body">
        <section>
          <p class="small text-muted">Conecta Phantom para consultar tu dirección pública. Esta pantalla no firma ni envía transacciones.</p>
          <p id="walletConnectionStatus" class="small mb-2" role="status">Billetera no conectada</p>
          <code id="walletPublicAddress" class="wallet-public-address d-none"></code>
          <div class="d-grid gap-2 mt-3">
            <button id="connectWalletBtn" class="btn btn-outline-primary btn-sm" type="button">Conectar Phantom</button>
            <button id="disconnectWalletBtn" class="btn btn-outline-secondary btn-sm d-none" type="button">Desconectar</button>
          </div>
        </section>
        @auth
          <section>
            <h2 class="h6 mb-2">Billetera para recibir ATQ</h2>
            <p class="small text-muted mb-2">Pega la dirección pública de tu billetera Solana (Phantom, Solflare u otra). Nunca compartas tu frase secreta.</p>
            <p id="walletAddressSaved" class="small mb-2"></p>
            <form id="walletAddressForm" class="d-grid gap-2" autocomplete="off">
              <input id="walletAddressInput" class="form-control form-control-sm" name="wallet_address" maxlength="44" required spellcheck="false" placeholder="Dirección Solana">
              <button id="walletAddressSaveBtn" class="btn btn-primary btn-sm" type="submit">Guardar dirección</button>
              <button id="walletAddressRemoveBtn" class="btn btn-outline-secondary btn-sm d-none" type="button">Quitar dirección</button>
              <p id="walletAddressMessage" class="small mb-0" role="status" aria-live="polite"></p>
            </form>
          </section>
          <section>
            <h2 class="h6 mb-2">XP</h2>
            <p class="fs-4 fw-semibold mb-1"><span id="walletXpTotal">0</span> XP</p>
            <p class="small text-muted mb-1">Pasajero: 10 XP por cada viaje completado. Conductor: 1 XP por cada viaje completado.</p>
            <p id="walletXpMessage" class="small text-danger mb-0" role="status"></p>
          </section>
          <section id="walletEarningsSection" class="d-none">
            <h2 class="h6 mb-2">Ganancias</h2>
            <ul class="list-unstyled small mb-0">
              <li class="d-flex justify-content-between"><span>Viajes completados</span><span id="walletEarningsRides">0</span></li>
              <li class="d-flex justify-content-between"><span>Tarifa bruta</span><span id="walletEarningsGross">S/ 0.00</span></li>
              <li class="d-flex justify-content-between"><span>Comisión AlToque (<span id="walletCommissionPercent">8</span>%)</span><span id="walletEarningsCommission">S/ 0.00</span></li>
              <li class="d-flex justify-content-between fw-semibold"><span>Neto para ti</span><span id="walletEarningsNet">S/ 0.00</span></li>
            </ul>
            <p id="walletFreeCommissionNote" class="small text-success mt-2 mb-0 d-none"></p>
          </section>
          <section id="walletPayoutSection" class="d-none">
            <h2 class="h6 mb-2">Datos de cobro</h2>
            <div class="wallet-payout-note small mb-2">
              <p class="mb-1"><strong>Para qué usamos estos datos:</strong> solo para depositar tus ganancias de los viajes completados.</p>
              <p class="mb-0">Se guardan cifrados. Solo mostramos los últimos 4 dígitos. No pedimos datos de tarjetas. Deja un campo vacío para conservar el valor guardado.</p>
            </div>
            <p id="walletPayoutSaved" class="small mb-2"></p>
            <form id="walletPayoutForm" class="d-grid gap-2 wallet-payout-form" autocomplete="off">
              <div>
                <label class="form-label small mb-1" for="walletHolderName">Titular de la cuenta</label>
                <input id="walletHolderName" class="form-control form-control-sm" name="holder_name" maxlength="120" required spellcheck="false">
              </div>
              <div>
                <label class="form-label small mb-1" for="walletBankName">Banco</label>
                <input id="walletBankName" class="form-control form-control-sm" name="bank_name" maxlength="80">
              </div>
              <div>
                <label class="form-label small mb-1" for="walletAccountNumber">Número de cuenta</label>
                <input id="walletAccountNumber" class="form-control form-control-sm" name="account_number" inputmode="numeric" pattern="[0-9]{8,20}" maxlength="20" spellcheck="false">
              </div>
              <div>
                <label class="form-label small mb-1" for="walletCci">CCI (20 dígitos)</label>
                <input id="walletCci" class="form-control form-control-sm" name="cci" inputmode="numeric" pattern="[0-9]{20}" maxlength="20" spellcheck="false">
              </div>
              <div>
                <label class="form-label small mb-1" for="walletYapePhone">Celular Yape</label>
                <input id="walletYapePhone" class="form-control form-control-sm" name="yape_phone" inputmode="numeric" pattern="[0-9]{9}" maxlength="9" spellcheck="false">
              </div>
              <div>
                <label class="form-label small mb-1" for="walletPlinPhone">Celular Plin</label>
                <input id="walletPlinPhone" class="form-control form-control-sm" name="plin_phone" inputmode="numeric" pattern="[0-9]{9}" maxlength="9" spellcheck="false">
              </div>
              <button id="walletPayoutSaveBtn" class="btn btn-primary btn-sm" type="submit">Guardar datos de cobro</button>
              <p id="walletPayoutMessage" class="small mb-0" role="status" aria-live="polite"></p>
            </form>
          </section>
        @endauth
      </div>
    </div>
    @auth
      @if (auth()->user()->role === 'passenger')
        <div class="modal fade" id="circuitQualifyModal" tabindex="-1" aria-labelledby="circuitQualifyTitle">
          <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
              <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h5" id="circuitQualifyTitle">¡Felicidades!</h2>
              </div>
              <div class="modal-body">
                <p id="circuitQualifyText" class="mb-3"></p>
                <div class="d-grid gap-2">
                  <button id="circuitQualifyPlanBtn" class="btn btn-primary" type="button" data-bs-dismiss="modal">Planear circuito</button>
                  <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Después</button>
                </div>
              </div>
            </div>
          </div>
        </div>
      @endif
      <div id="circuitPage" class="chat-page" hidden>
        <header class="chat-page-header">
          <button id="circuitPageBack" class="btn btn-link p-0" type="button" aria-label="Volver"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></button>
          <h1 class="h6 mb-0">AlToque Circuit</h1>
        </header>
        <div class="chat-page-body">
          <section id="circuitPanel">
            <p class="small text-muted mb-2">Cada viaje completado suma XP automáticamente: pasajero 10 XP, conductor 1 XP.</p>
            <p class="small mb-2" id="circuitMessage" role="status" aria-live="polite"></p>
            <div id="circuitBoardGrid" class="circuit-board-grid" aria-live="polite"></div>
            <div class="d-grid gap-2 mt-3">
              <button id="circuitJoinBtn" class="btn btn-primary btn-sm" type="button" disabled>Unirme a Taxi Hunt</button>
              <button id="circuitLeaveBtn" class="btn btn-outline-secondary btn-sm d-none" type="button">Salir de Circuit</button>
              @if (auth()->user()->role === 'passenger')
                <button id="circuitMenuPlanBtn" class="btn btn-warning btn-sm d-none" type="button">Planear Circuit Ride</button>
              @endif
            </div>
            <p class="small text-muted mt-2 mb-0">City Control y Circuit Time Trials se habilitarán más adelante. Los XP actuales no son criptomoneda.</p>
          </section>
        </div>
      </div>
    @endauth
    @auth
      @if (auth()->user()->role === 'driver')
        <section id="driverRequestSheet" class="driver-request-sheet" hidden aria-labelledby="driverRequestHeading">
          <div class="driver-request-sheet-head">
            <h2 id="driverRequestHeading" class="h6 mb-0">Nueva solicitud de viaje</h2>
            <button id="driverRequestSheetClose" class="btn btn-link p-0" type="button" aria-label="Cerrar"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
          </div>
          <div id="driverRequestSheetBody" class="driver-request-sheet-body" aria-live="polite"></div>
        </section>
      @endif
    @endauth
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
    <script src="{{ asset('altoque-assets/script.js') }}?v=vehicle-76"></script>
@include('altoque.legal-modal')
  </body>
</html>
