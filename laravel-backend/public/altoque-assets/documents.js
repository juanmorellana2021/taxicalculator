const documentsConfig = window.ALTOQUE_CONFIG;
const documentForm = document.getElementById('driverDocumentForm');
const documentType = document.getElementById('driverDocumentType');
const documentFile = document.getElementById('driverDocumentFile');
const documentStatus = document.getElementById('driverDocumentStatus');
const documentsList = document.getElementById('driverDocumentsList');
const documentsDue = document.getElementById('driverDocumentsDue');
const documentSubmit = documentForm.querySelector('button[type="submit"]');
const documentStatusLabels = {
  pending: 'Pendiente de revisión',
  approved: 'Aprobado',
  rejected: 'Rechazado',
};

function formatDocumentDate(value) {
  if (!value) return '';
  return new Date(value).toLocaleString('es-PE', { dateStyle: 'short', timeStyle: 'short' });
}

function setDocumentStatus(message, isError = false) {
  documentStatus.textContent = message;
  documentStatus.classList.toggle('text-danger', isError);
  documentStatus.classList.toggle('text-muted', !isError);
}

function renderDocuments(result) {
  documentsDue.textContent = result.due_at ? formatDocumentDate(result.due_at) : 'sin fecha';

  documentsList.replaceChildren(...Object.values(result.documents).map((doc) => {
    const item = document.createElement('li');
    item.className = 'mb-2 p-2 border rounded bg-white';

    const label = document.createElement('strong');
    label.textContent = `${doc.label}: `;
    const state = document.createElement('span');
    state.textContent = doc.status ? documentStatusLabels[doc.status] : 'No subido';
    state.className = doc.status === 'approved'
      ? 'text-success'
      : doc.status === 'rejected' ? 'text-danger' : 'text-muted';
    item.append(label, state);

    if (doc.status === 'rejected' && doc.rejection_reason) {
      const reason = document.createElement('div');
      reason.className = 'text-danger';
      reason.textContent = `Motivo: ${doc.rejection_reason}`;
      item.append(reason);
    }
    return item;
  }));
}

async function loadDocuments() {
  try {
    const response = await fetch(documentsConfig.driverDocumentsUrl, {
      headers: { Accept: 'application/json' },
    });
    if (!response.ok) throw new Error('No se pudieron cargar los documentos.');
    renderDocuments(await response.json());
  } catch (error) {
    setDocumentStatus(error.message, true);
  }
}

async function uploadDocument(event) {
  event.preventDefault();
  const file = documentFile.files[0];
  if (!file) {
    setDocumentStatus('Selecciona un archivo.', true);
    return;
  }

  const body = new FormData();
  body.append('type', documentType.value);
  body.append('file', file);

  documentSubmit.disabled = true;
  setDocumentStatus('Subiendo documento...');

  try {
    const response = await fetch(documentsConfig.driverDocumentsUrl, {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': documentsConfig.csrfToken },
      body,
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) {
      const firstError = result.errors ? Object.values(result.errors)[0][0] : null;
      throw new Error(firstError || result.message || 'No se pudo subir el documento.');
    }

    renderDocuments(result);
    documentFile.value = '';
    setDocumentStatus('Documento enviado. Quedó pendiente de revisión.');
  } catch (error) {
    setDocumentStatus(error.message, true);
  } finally {
    documentSubmit.disabled = false;
  }
}

documentForm.addEventListener('submit', uploadDocument);
loadDocuments();
