<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mi libro de clientes · AlToque</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
  <main class="container py-4" style="max-width: 640px;">
    <a class="btn btn-outline-secondary btn-sm mb-3" href="{{ route('altoque') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a AlToque</a>
    <h1 class="h4">Mi libro de clientes</h1>
    <p class="small text-muted">Tus pasajeros de confianza. Solo entran a tu libro si ellos aceptan, y pueden salir cuando quieran.</p>
    <p class="small">Si estás lejos, envía el viaje de un cliente a la red: ganas el {{ rtrim(rtrim(number_format($referralPercent, 2), '0'), '.') }}% del viaje cuando otro conductor lo completa. Ganado hasta ahora: <strong>{{ number_format($referralEarned, 2) }}</strong></p>
    @if (session('status'))
      <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow-sm border-0 mb-3">
      <div class="card-body">
        <h2 class="h6">Clientes ({{ $active->count() }})</h2>
        @forelse ($active as $client)
          <div class="border-bottom py-2">
            <div class="d-flex justify-content-between align-items-center">
              <strong>{{ $client->passenger->name }}</strong>
              <form method="post" action="{{ route('altoque.book.destroy', $client) }}" onsubmit="return confirm('¿Quitar a este cliente de tu libro?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-outline-danger" type="submit">Quitar</button>
              </form>
            </div>
            <form method="post" action="{{ route('altoque.book.update', $client) }}" class="d-flex gap-2 mt-2">
              @csrf
              @method('PATCH')
              <input name="note" value="{{ $client->note }}" maxlength="255" placeholder="Nota (ej. va al aeropuerto los lunes)" class="form-control form-control-sm" aria-label="Nota">
              <button class="btn btn-sm btn-outline-secondary" type="submit">Guardar</button>
            </form>
            <details class="mt-2">
              <summary class="small text-primary">Enviar viaje a la red</summary>
              <form method="post" action="{{ route('altoque.book.ride', $client) }}" class="mt-2" autocomplete="off">
                @csrf
                @foreach (['pickup' => 'Recoger en', 'destination' => 'Destino'] as $key => $label)
                  <div class="mb-2 position-relative">
                    <input class="form-control form-control-sm place-input" name="{{ $key }}_label" placeholder="{{ $label }} (escribe 3+ letras y elige)" required maxlength="255" aria-label="{{ $label }}">
                    <input type="hidden" name="{{ $key }}_latitude">
                    <input type="hidden" name="{{ $key }}_longitude">
                    <div class="list-group position-absolute w-100 shadow-sm place-list" style="z-index:5" hidden></div>
                  </div>
                @endforeach
                <button class="btn btn-sm btn-success" type="submit">Enviar a conductores cercanos</button>
              </form>
            </details>
          </div>
        @empty
          <p class="small text-muted mb-0">Aún no tienes clientes. Agrega pasajeros de tus viajes completados.</p>
        @endforelse
      </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
      <div class="card-body">
        <h2 class="h6">Transferir o vender clientes</h2>
        <p class="small text-muted">El otro conductor debe aceptar. El precio es solo un acuerdo entre ustedes; AlToque no mueve el dinero. Los pasajeros pueden salir del libro cuando quieran.</p>
        <form method="post" action="{{ route('altoque.book.transfer') }}" class="row g-2">
          @csrf
          <div class="col-12"><input type="email" name="email" class="form-control form-control-sm" placeholder="Correo del otro conductor" required aria-label="Correo del otro conductor"></div>
          <div class="col-7">
            <select name="client_id" class="form-select form-select-sm" aria-label="Cliente">
              <option value="">Todo mi libro</option>
              @foreach ($active as $client)<option value="{{ $client->id }}">{{ $client->passenger->name }}</option>@endforeach
            </select>
          </div>
          <div class="col-5"><input type="number" step="0.01" min="0" name="price" class="form-control form-control-sm" placeholder="Precio (opcional)" aria-label="Precio"></div>
          <div class="col-12"><button class="btn btn-sm btn-primary" type="submit">Enviar oferta</button></div>
        </form>
        @foreach ($outgoing as $t)
          <form method="post" action="{{ route('altoque.book.transfer.respond', [$t, 'cancel']) }}" class="d-flex justify-content-between align-items-center mt-2 small">
            @csrf
            <span>{{ $t->link->passenger->name }} → {{ $t->toDriver->name }}@if ($t->price) · {{ number_format($t->price, 2) }}@endif</span>
            <button class="btn btn-sm btn-outline-secondary" type="submit">Cancelar</button>
          </form>
        @endforeach
      </div>
    </div>

    @if ($incoming->isNotEmpty())
      <div class="card shadow-sm border-warning mb-3">
        <div class="card-body">
          <h2 class="h6">Ofertas de clientes recibidas</h2>
          @foreach ($incoming as $t)
            <div class="d-flex justify-content-between align-items-center py-1 small">
              <span>{{ $t->fromDriver->name }} te ofrece a <strong>{{ $t->link->passenger->name }}</strong>@if ($t->price) por {{ number_format($t->price, 2) }}@endif</span>
              <span class="d-flex gap-1">
                <form method="post" action="{{ route('altoque.book.transfer.respond', [$t, 'accept']) }}">@csrf<button class="btn btn-sm btn-success" type="submit">Aceptar</button></form>
                <form method="post" action="{{ route('altoque.book.transfer.respond', [$t, 'decline']) }}">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Rechazar</button></form>
              </span>
            </div>
          @endforeach
        </div>
      </div>
    @endif

    @if ($pending->isNotEmpty())
      <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
          <h2 class="h6">Esperando respuesta</h2>
          @foreach ($pending as $client)
            <div class="d-flex justify-content-between align-items-center py-1">
              <span>{{ $client->passenger->name }}</span>
              <form method="post" action="{{ route('altoque.book.destroy', $client) }}">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-outline-secondary" type="submit">Cancelar</button>
              </form>
            </div>
          @endforeach
        </div>
      </div>
    @endif

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h2 class="h6">Agregar de mis viajes recientes</h2>
        @forelse ($recentRides as $ride)
          <div class="d-flex justify-content-between align-items-center py-1">
            <span>{{ $ride->passenger->name }} <small class="text-muted">· {{ $ride->completed_at?->diffForHumans() }}</small></span>
            <form method="post" action="{{ route('altoque.book.store') }}">
              @csrf
              <input type="hidden" name="ride_request_id" value="{{ $ride->id }}">
              <button class="btn btn-sm btn-primary" type="submit">Agregar a mi libro</button>
            </form>
          </div>
        @empty
          <p class="small text-muted mb-0">No hay pasajeros nuevos de viajes completados.</p>
        @endforelse
      </div>
    </div>
  </main>
  <script>
    document.querySelectorAll('.place-input').forEach((input) => {
      const wrap = input.parentElement;
      const list = wrap.querySelector('.place-list');
      const [lat, lon] = wrap.querySelectorAll('input[type=hidden]');
      let timer;
      input.addEventListener('input', () => {
        lat.value = lon.value = '';
        clearTimeout(timer);
        if (input.value.trim().length < 3) { list.hidden = true; return; }
        timer = setTimeout(async () => {
          const res = await fetch('{{ route('altoque.api.destination-suggestions') }}?q=' + encodeURIComponent(input.value.trim()), { headers: { Accept: 'application/json' } });
          const items = (await res.json()).suggestions || [];
          list.replaceChildren(...items.map((s) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'list-group-item list-group-item-action small';
            b.textContent = s.title + (s.detail ? ' · ' + s.detail : '');
            b.addEventListener('click', () => { input.value = s.title; lat.value = s.lat; lon.value = s.lon; list.hidden = true; });
            return b;
          }));
          list.hidden = !items.length;
        }, 300);
      });
    });
  </script>
</body>
</html>
