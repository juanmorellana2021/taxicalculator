<div>
  <label for="vehicle_type" class="form-label">Tipo de vehículo</label>
  <input id="vehicle_type" name="vehicle_type" type="text" maxlength="40" value="{{ old('vehicle_type', $vehicle?->vehicle_type) }}" placeholder="Ej. sedán, SUV" required class="form-control">
</div>
<div>
  <label for="vehicle_make" class="form-label">Marca</label>
  <input id="vehicle_make" name="vehicle_make" type="text" maxlength="60" value="{{ old('vehicle_make', $vehicle?->vehicle_make) }}" placeholder="Ej. Toyota" required class="form-control">
</div>
<div>
  <label for="vehicle_model" class="form-label">Modelo</label>
  <input id="vehicle_model" name="vehicle_model" type="text" maxlength="60" value="{{ old('vehicle_model', $vehicle?->vehicle_model) }}" placeholder="Ej. Corolla" required class="form-control">
</div>
<div>
  <label for="vehicle_year" class="form-label">Año</label>
  <input id="vehicle_year" name="vehicle_year" type="number" min="1900" max="{{ now()->year + 1 }}" step="1" value="{{ old('vehicle_year', $vehicle?->vehicle_year) }}" required class="form-control">
</div>
<div>
  <label for="vehicle_color" class="form-label">Color</label>
  <input id="vehicle_color" name="vehicle_color" type="text" maxlength="40" value="{{ old('vehicle_color', $vehicle?->vehicle_color) }}" placeholder="Ej. blanco" required class="form-control">
</div>
