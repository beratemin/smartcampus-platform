/**
 * assignments.js - List/create/delete assignments with deadline display
 */

function escapeHtml(text) {
  const d = document.createElement('div');
  d.textContent = text;
  return d.innerHTML;
}

function formatDeadline(dateStr) {
  return new Date(dateStr).toLocaleString('tr-TR');
}

function deadlineClass(dateStr) {
  const now = Date.now();
  const deadline = new Date(dateStr).getTime();
  if (deadline < now) return 'deadline-passed';
  if (deadline - now < 3 * 24 * 60 * 60 * 1000) return 'deadline-soon';
  return '';
}

async function loadAssignments() {
  const list = document.getElementById('assignments-list');
  const { data } = await apiFetch('assignments.php');

  if (!data.success) {
    list.innerHTML = '<p class="empty-state">Ödevler yüklenemedi.</p>';
    return;
  }

  const createPanel = document.getElementById('create-panel');
  if (createPanel && data.can_create) createPanel.classList.remove('hidden');

  const items = data.assignments || [];
  if (!items.length) {
    list.innerHTML = '<p class="empty-state">Henüz ödev yok.</p>';
    return;
  }

  list.innerHTML = items.map((a) => `
    <article class="list-item">
      <h4>${escapeHtml(a.title)}</h4>
      <div class="meta">${escapeHtml(a.teacher_name)} · Oluşturulma: ${formatDeadline(a.created_at)}</div>
      <p>${escapeHtml(a.description)}</p>
      <p class="meta ${deadlineClass(a.deadline)}"><strong>Son teslim:</strong> ${formatDeadline(a.deadline)}</p>
      ${data.can_create ? `<div class="list-actions"><button class="btn btn-danger btn-sm delete-btn" data-id="${a.id}">Sil</button></div>` : ''}
    </article>
  `).join('');

  list.querySelectorAll('.delete-btn').forEach((btn) => {
    btn.addEventListener('click', async () => {
      if (!confirm('Bu ödevi silmek istiyor musunuz?')) return;
      await apiFetch(`assignments.php?id=${btn.dataset.id}`, { method: 'DELETE' });
      loadAssignments();
    });
  });
}

document.addEventListener('DOMContentLoaded', async () => {
  const user = await initProtectedPage();
  if (!user) return;

  await loadAssignments();

  document.getElementById('assignment-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const title = document.getElementById('asg-title').value.trim();
    const description = document.getElementById('asg-desc').value.trim();
    const deadline = document.getElementById('asg-deadline').value;

    const { data } = await apiFetch('assignments.php', {
      method: 'POST',
      body: { title, description, deadline },
    });

    if (data.success) {
      e.target.reset();
      loadAssignments();
    } else {
      alert(data.message || 'Eklenemedi.');
    }
  });
});
