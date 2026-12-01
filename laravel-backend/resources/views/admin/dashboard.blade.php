@extends('admin.layout')

@section('title', 'Panel')

@section('content')
    <div class="admin-page-heading">
        <div>
            <div class="admin-eyebrow"><span></span> CENTRO DE CONTROL</div>
            <h1>Panel general</h1>
            <p>Un vistazo a la actividad de AlToque.</p>
        </div>
        <a href="{{ route('admin.fares.edit') }}" class="btn admin-secondary-btn"><i class="bi bi-sliders2" aria-hidden="true"></i> Gestionar tarifas</a>
    </div>

    @php
        $cards = [
            ['label' => 'Conductores', 'value' => $stats['drivers'], 'icon' => 'bi-car-front'],
            ['label' => 'Pasajeros', 'value' => $stats['passengers'], 'icon' => 'bi-person'],
            ['label' => 'Nuevos (7 días)', 'value' => $stats['new_users_7d'], 'icon' => 'bi-person-plus'],
            ['label' => 'Conductores en línea', 'value' => $stats['online_drivers'], 'icon' => 'bi-broadcast'],
            ['label' => 'Viajes activos', 'value' => $stats['active_rides'], 'icon' => 'bi-geo-alt'],
            ['label' => 'Viajes hoy', 'value' => $stats['rides_today'], 'icon' => 'bi-calendar-day'],
            ['label' => 'Viajes completados', 'value' => $stats['completed_rides'], 'icon' => 'bi-check2-circle'],
            ['label' => 'Documentos pendientes', 'value' => $stats['pending_reviews'], 'icon' => 'bi-hourglass-split'],
            ['label' => 'Conductores con plazo vencido', 'value' => $stats['overdue_drivers'], 'icon' => 'bi-exclamation-triangle'],
        ];
    @endphp

    <div class="row g-3 mb-5">
        @foreach ($cards as $card)
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card admin-stat-card h-100">
                    <div class="card-body">
                        <div class="admin-stat-icon"><i class="bi {{ $card['icon'] }}" aria-hidden="true"></i></div>
                        <div class="admin-stat-value">{{ number_format($card['value']) }}</div>
                        <div class="admin-stat-label">{{ $card['label'] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="admin-section-heading">
        <div><div class="admin-eyebrow">REVISIÓN</div><h2>Solicitudes de documentos pendientes</h2></div>
        <a href="{{ route('admin.users.index') }}">Ver usuarios <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th>Conductor</th>
                    <th>Contacto</th>
                    <th>Documento</th>
                    <th>Subido</th>
                    <th class="text-end">Acciones</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($pendingDocuments as $document)
                    <tr>
                        <td>
                            <a href="{{ route('admin.users.show', $document->user) }}">{{ $document->user->name }}</a>
                        </td>
                        <td class="small">
                            {{ $document->user->email }}<br>
                            {{ $document->user->phone }}
                        </td>
                        <td>
                            {{ \App\Models\DriverDocument::LABELS[$document->type] ?? $document->type }}<br>
                            <span class="small text-muted">{{ $document->original_name }}</span>
                        </td>
                        <td class="small">{{ $document->created_at->timezone('America/Lima')->format('d/m/Y H:i') }}</td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-secondary" target="_blank" href="{{ route('admin.documents.file', $document) }}">Ver</a>
                            <form method="post" action="{{ route('admin.documents.approve', $document) }}" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-success">Aprobar</button>
                            </form>
                            <form method="post" action="{{ route('admin.documents.reject', $document) }}" class="d-inline-flex gap-1">
                                @csrf
                                <input type="text" name="reason" class="form-control form-control-sm" style="width: 180px" placeholder="Motivo" required maxlength="255">
                                <button class="btn btn-sm btn-danger">Rechazar</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No hay documentos pendientes.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
