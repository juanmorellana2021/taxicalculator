<!DOCTYPE html>
<html lang="es">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Mis documentos · AlToque</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
  </head>
  <body class="bg-light">
    <main class="container py-4" style="max-width: 640px;">
      <a class="btn btn-outline-secondary btn-sm mb-3" href="{{ route('altoque') }}">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a AlToque
      </a>

      <div class="card shadow-sm border-0">
        <div class="card-body p-4">
          <h1 class="h4 mb-1">Mis documentos</h1>
          <p class="small text-muted mb-3">Sube tu licencia de conducir para estar disponible y aceptar viajes. Tras enviarla, quedará pendiente de revisión.</p>
          <p class="small text-muted mb-3">Sube también tu DNI. Tienes plazo hasta <strong id="driverDocumentsDue">—</strong>.</p>

          <ul id="driverDocumentsList" class="list-unstyled small mb-4" aria-live="polite"></ul>

          <form id="driverDocumentForm">
            <div class="mb-2">
              <label for="driverDocumentType" class="form-label small mb-1">Tipo de documento</label>
              <select id="driverDocumentType" class="form-select">
                <option value="license">Licencia de conducir</option>
                <option value="dni">DNI</option>
              </select>
            </div>
            <div class="mb-3">
              <label for="driverDocumentFile" class="form-label small mb-1">Archivo (JPG, PNG o PDF, máximo 5 MB)</label>
              <input id="driverDocumentFile" class="form-control" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required />
            </div>
            <button class="btn btn-primary w-100" type="submit">Subir documento</button>
            <p id="driverDocumentStatus" class="small text-muted mt-2 mb-0" role="status" aria-live="polite"></p>
          </form>
        </div>
      </div>
    </main>

    <script>
      window.ALTOQUE_CONFIG = {
        csrfToken: @json(csrf_token()),
        driverDocumentsUrl: @json(route('altoque.api.driver.documents.index')),
      };
    </script>
    <script src="{{ asset('altoque-assets/documents.js') }}?v=documents-page-1"></script>
  </body>
</html>
