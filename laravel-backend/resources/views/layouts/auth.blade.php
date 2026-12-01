<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Cuenta AlToque')</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body { min-height: 100vh; background: linear-gradient(145deg, #edf7ff, #f6faf8 60%, #e9f6f0); }
    .btn-primary {
      --bs-btn-bg: #0875e1; --bs-btn-border-color: #0875e1;
      --bs-btn-hover-bg: #0754a8; --bs-btn-hover-border-color: #0754a8;
      --bs-btn-active-bg: #0754a8; --bs-btn-active-border-color: #0754a8;
      --bs-btn-disabled-bg: #0875e1; --bs-btn-disabled-border-color: #0875e1;
    }
  </style>
</head>
<body>
  <main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <div class="row w-100 justify-content-center">
      <div class="col-12 col-sm-10 col-md-7 col-lg-5">
        <section class="card border-0 shadow-sm rounded-4">
          <div class="card-body p-4 p-md-5">
            <a class="d-flex align-items-center gap-2 mb-4 fs-5 fw-bold text-decoration-none text-primary" href="{{ route('login') }}">
              <i class="bi bi-geo-alt-fill fs-4" aria-hidden="true"></i><span>AlToque</span>
            </a>
            @yield('content')
          </div>
        </section>
      </div>
    </div>
  </main>
</body>
</html>