<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mis conductores · AlToque</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
  <main class="container py-4" style="max-width: 640px;">
    <a class="btn btn-outline-secondary btn-sm mb-3" href="{{ route('altoque') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a AlToque</a>
    <h1 class="h4">Mis conductores</h1>
    <p class="small text-muted">Los conductores que te piden agregarte a su libro de clientes. Tú decides y puedes salir cuando quieras.</p>
    @if (session('status'))
      <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($pending->isNotEmpty())
      <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
          <h2 class="h6">Solicitudes</h2>
          @foreach ($pending as $link)
            <div class="py-2 border-bottom">
              <p class="mb-2"><strong>{{ $link->driver->name }}</strong> quiere agregarte como cliente de confianza.</p>
              <div class="d-flex gap-2">
                <form method="post" action="{{ route('altoque.drivers.respond', [$link, 'accept']) }}">@csrf<button class="btn btn-sm btn-primary" type="submit">Aceptar</button></form>
                <form method="post" action="{{ route('altoque.drivers.respond', [$link, 'decline']) }}">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Rechazar</button></form>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    @endif

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h2 class="h6">Conductores de confianza</h2>
        @forelse ($active as $link)
          <div class="d-flex justify-content-between align-items-center py-1">
            <span>{{ $link->driver->name }}</span>
            <form method="post" action="{{ route('altoque.drivers.respond', [$link, 'leave']) }}" onsubmit="return confirm('¿Salir del libro de este conductor?')">
              @csrf
              <button class="btn btn-sm btn-outline-danger" type="submit">Salir</button>
            </form>
          </div>
        @empty
          <p class="small text-muted mb-0">Todavía no tienes conductores de confianza.</p>
        @endforelse
      </div>
    </div>
  </main>
</body>
</html>
