@extends('admin.layout')

@section('title', $user->name)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('admin.users.index') }}" class="small">&larr; Usuarios</a>
            <h1 class="h3 mb-0">{{ $user->name }}</h1>
        </div>
        <span class="badge fs-6 text-bg-{{ $user->role === 'driver' ? 'primary' : 'secondary' }}">{{ $user->role }}</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted">Perfil</h2>
                    <dl class="row small mb-0">
                        <dt class="col-5">Email</dt>
                        <dd class="col-7">{{ $user->email }}</dd>
                        <dt class="col-5">Teléfono</dt>
                        <dd class="col-7">{{ $user->phone ?: '—' }}</dd>
                        <dt class="col-5">Registro</dt>
                        <dd class="col-7">{{ $user->created_at->timezone('America/Lima')->format('d/m/Y H:i') }}</dd>
                        <dt class="col-5">Viajes (taxi meter)</dt>
                        <dd class="col-7">{{ $tripsCount }}</dd>
                        <dt class="col-5">Viajes como pasajero</dt>
                        <dd class="col-7">{{ $ridesAsPassenger }}</dd>
                        <dt class="col-5">Viajes como conductor</dt>
                        <dd class="col-7">{{ $ridesAsDriver }}</dd>
                        @if ($user->role === 'driver')
                            <dt class="col-5">Disponible</dt>
                            <dd class="col-7">{{ $user->driverSettings?->is_available ? 'Sí' : 'No' }}</dd>
                            <dt class="col-5">Plazo documentos</dt>
                            <dd class="col-7">{{ $user->driver_documents_due_at?->timezone('America/Lima')->format('d/m/Y H:i') ?? '—' }}</dd>
                        @endif
                        @if ($user->role === 'driver' || $user->driverSettings?->hasVehicleDetails())
                            <dt class="col-5">Vehículo</dt>
                            <dd class="col-7">
                                @if ($user->driverSettings?->hasVehicleDetails())
                                    {{ $user->driverSettings->vehicle_type }} · {{ $user->driverSettings->vehicle_make }} {{ $user->driverSettings->vehicle_model }} · {{ $user->driverSettings->vehicle_year }} · {{ $user->driverSettings->vehicle_color }}
                                @else
                                    Datos pendientes
                                @endif
                            </dd>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted">Enviar mensaje</h2>
                    <form method="post" action="{{ route('admin.users.messages', $user) }}">
                        @csrf
                        <div class="mb-2">
                            <input type="text" name="subject" class="form-control form-control-sm" placeholder="Asunto" maxlength="120" required>
                        </div>
                        <div class="mb-2">
                            <textarea name="body" rows="4" class="form-control form-control-sm" placeholder="Mensaje" maxlength="2000" required></textarea>
                        </div>
                        <button class="btn btn-sm btn-dark">Enviar</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            @if ($user->role === 'driver')
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h6 text-uppercase text-muted">Documentos</h2>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                <tr>
                                    <th>Documento</th>
                                    <th>Estado</th>
                                    <th>Archivo</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach (\App\Models\DriverDocument::LABELS as $type => $label)
                                    @php($document = $user->driverDocuments->firstWhere('type', $type))
                                    <tr>
                                        <td>{{ $label }}</td>
                                        <td>
                                            @if (! $document)
                                                <span class="badge text-bg-light border">No subido</span>
                                            @elseif ($document->status === 'approved')
                                                <span class="badge text-bg-success">Aprobado</span>
                                            @elseif ($document->status === 'rejected')
                                                <span class="badge text-bg-danger">Rechazado</span>
                                                <div class="small text-muted">{{ $document->rejection_reason }}</div>
                                            @else
                                                <span class="badge text-bg-warning">Pendiente</span>
                                            @endif
                                        </td>
                                        <td class="small">
                                            @if ($document)
                                                {{ $document->original_name }}<br>
                                                <span class="text-muted">{{ $document->created_at->timezone('America/Lima')->format('d/m/Y H:i') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if ($document)
                                                <a class="btn btn-sm btn-outline-secondary" target="_blank" href="{{ route('admin.documents.file', $document) }}">Ver</a>
                                                @if ($document->status !== 'approved')
                                                    <form method="post" action="{{ route('admin.documents.approve', $document) }}" class="d-inline">
                                                        @csrf
                                                        <button class="btn btn-sm btn-success">Aprobar</button>
                                                    </form>
                                                @endif
                                                @if ($document->status !== 'rejected')
                                                    <form method="post" action="{{ route('admin.documents.reject', $document) }}" class="d-inline-flex gap-1">
                                                        @csrf
                                                        <input type="text" name="reason" class="form-control form-control-sm" style="width: 160px" placeholder="Motivo" required maxlength="255">
                                                        <button class="btn btn-sm btn-danger">Rechazar</button>
                                                    </form>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted">Mensajes enviados al usuario</h2>
                    @forelse ($messages as $message)
                        <div class="border-bottom py-2">
                            <div class="d-flex justify-content-between small">
                                <strong>{{ $message->subject }}</strong>
                                <span class="text-muted">{{ $message->created_at->timezone('America/Lima')->format('d/m/Y H:i') }}</span>
                            </div>
                            <div class="small">{{ $message->body }}</div>
                            <div class="small text-muted">
                                {{ $message->sender_type === 'admin' ? 'Administración' : 'Sistema' }}
                                · {{ $message->read_at ? 'Leído' : 'No leído' }}
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Sin mensajes.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
