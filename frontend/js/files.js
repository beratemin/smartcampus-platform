/**
 * files.js - File upload form and downloadable file list
 */

function escapeHtml(text) {
  const d = document.createElement('div');
  d.textContent = text;
  return d.innerHTML;
}

function formatSize(bytes) {
  if (bytes < 1024) return bytes + ' B';
  if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
  return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
}

async function loadFiles() {
  const list = document.getElementById('files-list');
  const { data } = await apiFetch('upload_file.php');

  if (!data.success) {
    list.innerHTML = '<p class="empty-state">Dosyalar yüklenemedi.</p>';
    return;
  }

  const files = data.files || [];
  if (!files.length) {
    list.innerHTML = '<p class="empty-state">Henüz dosya yok.</p>';
    return;
  }

  list.innerHTML = files.map((f) => `
    <article class="list-item">
      <h4>${escapeHtml(f.original_name)}</h4>
      <div class="meta">
        ${escapeHtml(f.uploader_name)} (${escapeHtml(f.uploader_role)}) ·
        ${formatSize(Number(f.file_size))} ·
        ${new Date(f.uploaded_at).toLocaleString('tr-TR')}
      </div>
      <div class="list-actions">
        <a class="btn btn-secondary btn-sm" href="${API_BASE}upload_file.php?download=${f.id}">İndir</a>
      </div>
    </article>
  `).join('');
}

document.addEventListener('DOMContentLoaded', async () => {
  const user = await initProtectedPage();
  if (!user) return;

  await loadFiles();

  document.getElementById('upload-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const input = document.getElementById('file-input');
    const status = document.getElementById('upload-status');

    if (!input.files?.length) return;

    const formData = new FormData();
    formData.append('file', input.files[0]);

    status.textContent = 'Yükleniyor...';

    const response = await fetch(API_BASE + 'upload_file.php', {
      method: 'POST',
      credentials: 'include',
      body: formData,
    });
    const data = await response.json();

    if (data.success) {
      status.textContent = 'Dosya yüklendi.';
      e.target.reset();
      loadFiles();
    } else {
      status.textContent = data.message || 'Yükleme başarısız.';
    }
  });
});
