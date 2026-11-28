/* ═══════════════════════════════════════════════════════════
   REVLO — js/vehicle-documents.js
   Drives the Documents / Insurance / Gallery modal on garage.php.
   No framework — matches the rest of the app's vanilla JS.
   ═══════════════════════════════════════════════════════════ */

(function () {

  const GROUPS = {
    documents: {
      title: 'Documents',
      types: ['rc', 'invoice', 'warranty', 'puc', 'other'],
      typeLabels: {
        rc: 'RC / Registration',
        invoice: 'Invoice',
        warranty: 'Warranty',
        puc: 'PUC Certificate',
        other: 'Other'
      }
    },
    insurance: {
      title: 'Insurance',
      types: ['insurance'],
      typeLabels: { insurance: 'Insurance Policy' }
    },
    gallery: {
      title: 'Gallery',
      types: ['photo'],
      typeLabels: { photo: 'Photo' }
    }
  };

  const overlay      = document.getElementById('docModalOverlay');
  const titleEl       = document.getElementById('docModalTitle');
  const closeBtn      = document.getElementById('docModalClose');
  const typeSelect    = document.getElementById('docTypeSelect');
  const fileInput      = document.getElementById('docFileInput');
  const fileNameEl     = document.getElementById('docFileName');
  const uploadForm     = document.getElementById('docUploadForm');
  const uploadBtn      = document.getElementById('docUploadBtn');
  const statusEl       = document.getElementById('docModalStatus');
  const listEl         = document.getElementById('docList');

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const vehicle   = window.revloVehicle || { id: 0, name: '' };

  let currentGroup = null;

  function openModal(groupKey) {

    const group = GROUPS[groupKey];
    if (!group || !vehicle.id) return;

    currentGroup = groupKey;
    titleEl.textContent = group.title + ' — ' + (vehicle.name || 'Vehicle');

    typeSelect.innerHTML = group.types
      .map(t => `<option value="${t}">${group.typeLabels[t]}</option>`)
      .join('');

    /* Single-type groups (Insurance, Gallery) don't need a picker */
    typeSelect.style.display = group.types.length > 1 ? '' : 'none';

    resetUploadRow();
    hideStatus();

    overlay.classList.remove('hidden');
    loadDocuments(groupKey);
  }

  function closeModal() {
    overlay.classList.add('hidden');
    currentGroup = null;
  }

  function resetUploadRow() {
    fileInput.value = '';
    fileNameEl.textContent = 'No file selected';
  }

  function showStatus(message, isError) {
    statusEl.textContent = message;
    statusEl.className = 'doc-modal-status ' + (isError ? 'error' : 'success');
  }

  function hideStatus() {
    statusEl.classList.add('hidden');
  }

  function formatBytes(bytes) {
    if (!bytes) return '';
    const kb = bytes / 1024;
    return kb < 1024 ? Math.round(kb) + ' KB' : (kb / 1024).toFixed(1) + ' MB';
  }

  function docIcon(docType) {
    if (docType === 'photo') return 'fa-image';
    return 'fa-file-pdf';
  }

  async function loadDocuments(groupKey) {

    listEl.innerHTML = '<p class="doc-list-loading">Loading...</p>';

    const types = GROUPS[groupKey].types.join(',');

    try {
      const res  = await fetch(`api/get-vehicle-documents.php?vehicle_id=${vehicle.id}&types=${encodeURIComponent(types)}`);
      const data = await res.json();

      if (!data.success) {
        listEl.innerHTML = `<p class="doc-list-empty">${data.message || 'Could not load documents.'}</p>`;
        return;
      }

      if (!data.documents.length) {
        listEl.innerHTML = '<p class="doc-list-empty">Nothing uploaded yet.</p>';
        return;
      }

      listEl.innerHTML = data.documents.map(doc => `
        <a class="doc-list-item" href="${doc.file_url}" target="_blank" rel="noopener">
          <i class="fa-solid ${docIcon(doc.doc_type)}"></i>
          <div class="doc-list-item-meta">
            <span class="doc-list-item-type">${GROUPS[groupKey].typeLabels[doc.doc_type] || doc.doc_type}</span>
            <span class="doc-list-item-date">${doc.uploaded_label}${doc.file_size ? ' · ' + formatBytes(doc.file_size) : ''}</span>
          </div>
          <i class="fa-solid fa-arrow-up-right-from-square doc-list-item-open"></i>
        </a>
      `).join('');

    } catch (err) {
      listEl.innerHTML = '<p class="doc-list-empty">Could not load documents. Check your connection.</p>';
    }
  }

  async function handleUpload(e) {

    e.preventDefault();

    if (!fileInput.files.length) {
      showStatus('Choose a file first.', true);
      statusEl.classList.remove('hidden');
      return;
    }

    const docType = GROUPS[currentGroup].types.length > 1
      ? typeSelect.value
      : GROUPS[currentGroup].types[0];

    const formData = new FormData();
    formData.append('vehicle_id', vehicle.id);
    formData.append('doc_type', docType);
    formData.append('csrf_token', csrfToken);
    formData.append('document', fileInput.files[0]);

    uploadBtn.disabled = true;
    uploadBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Uploading...';

    try {
      const res  = await fetch('api/upload-vehicle-document.php', { method: 'POST', body: formData });
      const data = await res.json();

      statusEl.classList.remove('hidden');

      if (data.success) {
        showStatus('Uploaded.', false);
        resetUploadRow();
        loadDocuments(currentGroup);
      } else {
        showStatus(data.message || 'Upload failed.', true);
      }

    } catch (err) {
      statusEl.classList.remove('hidden');
      showStatus('Upload failed. Check your connection.', true);
    } finally {
      uploadBtn.disabled = false;
      uploadBtn.innerHTML = '<i class="fa-solid fa-upload"></i> Upload';
    }
  }

  /* ── EVENTS ── */

  document.querySelectorAll('[data-doc-group]').forEach(btn => {
    btn.addEventListener('click', () => openModal(btn.dataset.docGroup));
  });

  closeBtn?.addEventListener('click', closeModal);

  overlay?.addEventListener('click', (e) => {
    if (e.target === overlay) closeModal();
  });

  fileInput?.addEventListener('change', () => {
    fileNameEl.textContent = fileInput.files.length ? fileInput.files[0].name : 'No file selected';
  });

  uploadForm?.addEventListener('submit', handleUpload);

})();