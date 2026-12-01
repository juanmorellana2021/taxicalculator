<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') · AlToque</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('altoque-assets/admin.css') }}?v=1">
</head>
<body class="admin-body">
<header class="admin-header">
    <div class="admin-header-inner">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}">
            <span class="admin-brand-icon"><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i></span>
            <span><strong>AlToque</strong><small>ADMINISTRACIÓN</small></span>
        </a>
        <nav class="admin-nav" aria-label="Navegación de administración">
            <a class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif><i class="bi bi-grid-1x2" aria-hidden="true"></i> Panel</a>
            <a class="admin-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif><i class="bi bi-people" aria-hidden="true"></i> Usuarios</a>
            <a class="admin-nav-link {{ request()->routeIs('admin.fares.*') ? 'active' : '' }}" href="{{ route('admin.fares.edit') }}" @if(request()->routeIs('admin.fares.*')) aria-current="page" @endif><i class="bi bi-sliders2" aria-hidden="true"></i> Tarifas</a>
        </nav>
        <form method="post" action="{{ route('logout') }}" class="admin-account">
            @csrf
            <span class="admin-account-email">{{ auth()->user()->email }}</span>
            <button type="submit" class="btn admin-logout"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Salir</button>
        </form>
    </div>
</header>

<main class="admin-main">
    @if (session('status'))
        <div class="alert alert-success py-2">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
    @endif

    @yield('content')
</main>
</body>
</html>
