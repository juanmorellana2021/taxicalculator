<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mi vehículo · AlToque</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
  <main class="container py-4" style="max-width: 640px;">
    <a class="btn btn-outline-secondary btn-sm mb-3" href="{{ route('altoque') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a AlToque</a>
    <div class="card shadow-sm border-0">
      <div class="card-body p-4">
        <h1 class="h4">Mi vehículo</h1>
        <p class="small text-muted">Completa estos datos para recibir viajes. El pasajero los verá cuando se te asigne un viaje.</p>
        @if (session('status'))
          <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
          <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="post" action="{{ route('altoque.vehicle.update') }}" class="d-grid gap-3">
          @csrf
          @method('PUT')
          @include('altoque.vehicle-fields')
          <button type="submit" class="btn btn-primary">Guardar vehículo</button>
        </form>
      </div>
    </div>
  </main>
</body>
</html>
