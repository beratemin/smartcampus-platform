/**
 * announcements.js - List/create/delete announcements (role-based)
 */

function escapeHtml(text) {
  const d = document.createElement('div');
  d.textContent = text;
  return d.innerHTML;
}

function formatDate(dateStr) {
  return new Date(dateStr).toLocaleString('tr-TR');
}

async function loadAnnouncements() {
  const list = document.getElementById('announcements-list');
  const { data } = await apiFetch('announcements.php');

  if (!data.success) {
    list.innerHTML = '<p class="empty-state">Duyurular yüklenemedi.</p>';
    return;
  }

  const createPanel = document.getElementById('create-panel');
  if (createPanel && data.can_create) createPanel.classList.remove('hidden');

  const items = data.announcements || [];
  if (!items.length) {
    list.innerHTML = '<p class="empty-state">Henüz duyuru yok.</p>';
    return;
  }

  list.innerHTML = items.map((a) => `
    <article class="list-item" data-id="${a.id}">
      <h4>${escapeHtml(a.title)}</h4>
      <div class="meta">${escapeHtml(a.author_name)} (${escapeHtml(a.author_role)}) · ${formatDate(a.created_at)}</div>
      <p>${escapeHtml(a.content)}</p>
      ${data.can_create ? `<div class="list-actions"><button class="btn btn-danger btn-sm delete-btn" data-id="${a.id}">Sil</button></div>` : ''}
    </article>
  `).join('');

  list.querySelectorAll('.delete-btn').forEach((btn) => {
    btn.addEventListener('click', async () => {
      if (!confirm('Bu duyuruyu silmek istiyor musunuz?')) return;
      await apiFetch(`announcements.php?id=${btn.dataset.id}`, { method: 'DELETE' });
      loadAnnouncements();
    });
  });
}

document.addEventListener('DOMContentLoaded', async () => {
  const user = await initProtectedPage();
  if (!user) return;

  await loadAnnouncements();

  document.getElementById('announcement-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const title = document.getElementById('ann-title').value.trim();
    const content = document.getElementById('ann-content').value.trim();

    const { data } = await apiFetch('announcements.php', {
      method: 'POST',
      body: { title, content },
    });

    if (data.success) {
      e.target.reset();
      loadAnnouncements();
    } else {
      alert(data.message || 'Eklenemedi.');
    }
  });
});
