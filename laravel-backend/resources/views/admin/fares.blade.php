@extends('admin.layout')

@section('title', 'Tarifas recomendadas')

@section('content')
    <div class="admin-page-heading">
        <div>
            <div class="admin-eyebrow"><span></span> CONFIGURACIÓN DE PRECIOS</div>
            <h1>Tarifas recomendadas</h1>
            <p>Define la referencia para los próximos viajes de AlToque.</p>
        </div>
        <div class="admin-version"><i class="bi bi-layers" aria-hidden="true"></i> Versión {{ $recommendation->version }}</div>
    </div>

    <div class="fare-layout">
        <form method="post" action="{{ route('admin.fares.update') }}" class="fare-form">
            @csrf
            @method('PUT')

            <section class="admin-panel fare-section" aria-labelledby="fare-base-title">
                <div class="fare-section-heading">
                    <div class="fare-section-icon"><i class="bi bi-speedometer2" aria-hidden="true"></i></div>
                    <div><span class="fare-section-number">01 / TARIFA PRINCIPAL</span><h2 id="fare-base-title">Base y distancia</h2><p>También se recomiendan para el taxímetro.</p></div>
                </div>
                <div class="fare-fields">
                    @foreach (['baseFare' => ['Tarifa base', 'S/'], 'perKmRate' => ['Precio por kilómetro', 'S/ / km']] as $field => [$label, $unit])
                        <div class="fare-field">
                            <label for="{{ $field }}">{{ $label }}</label>
                            <div class="fare-input-wrap"><input class="form-control" id="{{ $field }}" name="{{ $field }}" type="number" step="0.01" min="0" value="{{ old($field, $recommendation->rates[$field]) }}" required><span>{{ $unit }}</span></div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="admin-panel fare-section" aria-labelledby="fare-extra-title">
                <div class="fare-section-heading">
                    <div class="fare-section-icon fare-section-icon-blue"><i class="bi bi-plus-circle" aria-hidden="true"></i></div>
                    <div><span class="fare-section-number">02 / AJUSTES DEL VIAJE</span><h2 id="fare-extra-title">Espera y extras</h2><p>Componentes adicionales de la tarifa sugerida.</p></div>
                </div>
                <div class="fare-fields fare-fields-three">
                    @foreach (['waitingRate' => ['Espera por minuto', 'S/'], 'waitingMinutes' => ['Minutos de espera', 'min'], 'airportFee' => ['Extra aeropuerto', 'S/']] as $field => [$label, $unit])
                        <div class="fare-field">
                            <label for="{{ $field }}">{{ $label }}</label>
                            <div class="fare-input-wrap"><input class="form-control" id="{{ $field }}" name="{{ $field }}" type="number" step="{{ $field === 'waitingMinutes' ? '1' : '0.01' }}" min="0" value="{{ old($field, $recommendation->rates[$field]) }}" required><span>{{ $unit }}</span></div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="admin-panel fare-section" aria-labelledby="fare-factors-title">
                <div class="fare-section-heading">
                    <div class="fare-section-icon fare-section-icon-purple"><i class="bi bi-bezier2" aria-hidden="true"></i></div>
                    <div><span class="fare-section-number">03 / FACTORES DE CÁLCULO</span><h2 id="fare-factors-title">Condiciones de la ruta</h2><p>Factores usados en la recomendación de viaje.</p></div>
                </div>
                <div class="fare-fields">
                    <div class="fare-field">
                        <label for="terrainFactor">Terreno</label>
                        <select class="form-select" id="terrainFactor" name="terrainFactor">
                            @foreach (['1' => 'Plano', '1.2' => 'Pendiente moderada', '1.5' => 'Cuesta empinada', '1.8' => 'Ruta muy difícil'] as $value => $label)
                                <option value="{{ $value }}" @selected((string) old('terrainFactor', $recommendation->rates['terrainFactor']) === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="fare-field">
                        <label for="tripType">Tipo de viaje</label>
                        <select class="form-select" id="tripType" name="tripType">
                            @foreach (['standard' => 'Estándar', 'airport' => 'Aeropuerto', 'night' => 'Nocturno', 'long' => 'Ruta larga'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('tripType', $recommendation->rates['tripType']) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @foreach (['fuelFactor' => ['Factor de combustible', '0.01'], 'nightMultiplier' => ['Multiplicador nocturno', '1']] as $field => [$label, $min])
                        <div class="fare-field">
                            <label for="{{ $field }}">{{ $label }}</label>
                            <div class="fare-input-wrap"><input class="form-control" id="{{ $field }}" name="{{ $field }}" type="number" step="0.01" min="{{ $min }}" value="{{ old($field, $recommendation->rates[$field]) }}" required><span>×</span></div>
                        </div>
                    @endforeach
                </div>
            </section>

            <div class="fare-actions">
                <p><i class="bi bi-shield-check" aria-hidden="true"></i> Los viajes ya solicitados no cambian.</p>
                <button class="btn admin-primary-btn" type="submit">Guardar tarifas recomendadas <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </div>
        </form>

        <aside class="admin-panel fare-guide">
            <div class="fare-guide-icon"><i class="bi bi-lightbulb" aria-hidden="true"></i></div>
            <div class="admin-eyebrow">GUÍA RÁPIDA</div>
            <h2>Una referencia,<br>más flexibilidad.</h2>
            <p>Estas tarifas calculan la sugerencia para viajes nuevos. Los pasajeros y conductores pueden negociar sus ofertas.</p>
            <div class="fare-guide-divider"></div>
            <div class="fare-guide-item"><i class="bi bi-speedometer2" aria-hidden="true"></i><div><strong>Taxímetro</strong><p>La base y el precio por km también se recomiendan a los conductores. Ellos deciden si los usan.</p></div></div>
            <div class="fare-guide-item"><i class="bi bi-signpost-split" aria-hidden="true"></i><div><strong>Terreno manual</strong><p>El terreno se configura aquí; no se detecta automáticamente.</p></div></div>
            <div class="fare-guide-item"><i class="bi bi-moon-stars" aria-hidden="true"></i><div><strong>Multiplicador nocturno</strong><p>Actualmente se aplica a todas las sugerencias, no solo por la noche.</p></div></div>
        </aside>
    </div>
@endsection
