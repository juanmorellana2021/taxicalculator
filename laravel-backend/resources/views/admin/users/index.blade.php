@extends('admin.layout')

@section('title', 'Usuarios')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Usuarios</h1>
    </div>

    <form method="get" action="{{ route('admin.users.index') }}" class="row g-2 mb-3">
        <div class="col-md-5">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Buscar por nombre, email o teléfono">
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select">
                <option value="">Todos los roles</option>
                <option value="driver" @selected(($filters['role'] ?? '') === 'driver')>Conductores</option>
                <option value="passenger" @selected(($filters['role'] ?? '') === 'passenger')>Pasajeros</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-dark w-100">Filtrar</button>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th>Rol</th>
                    <th>Documentos</th>
                    <th>Registro</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td><a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a></td>
                        <td class="small">{{ $user->email }}</td>
                        <td class="small">{{ $user->phone }}</td>
                        <td><span class="badge text-bg-{{ $user->role === 'driver' ? 'primary' : 'secondary' }}">{{ $user->role }}</span></td>
                        <td class="small">
                            @if ($user->role === 'driver')
                                {{ $user->driverDocuments()->where('status', 'approved')->count() }}/{{ count(\App\Models\DriverDocument::TYPES) }} aprobados
                            @else
                                —
                            @endif
                        </td>
                        <td class="small">{{ $user->created_at->timezone('America/Lima')->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Sin resultados.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $users->links('pagination::bootstrap-5') }}
    </div>
@endsection
