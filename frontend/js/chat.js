/**
 * chat.js - Channel list, message load/send, auto-refresh
 */

let activeChannelId = null;
let pollTimer = null;

function escapeHtml(text) {
  const d = document.createElement('div');
  d.textContent = text;
  return d.innerHTML;
}

function formatTime(dateStr) {
  const d = new Date(dateStr);
  return d.toLocaleString('tr-TR', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
}

function renderMessages(messages) {
  const area = document.getElementById('messages-area');
  if (!messages.length) {
    area.innerHTML = '<p class="empty-state">Henüz mesaj yok. İlk mesajı siz yazın!</p>';
    return;
  }

  area.innerHTML = messages.map((m) => `
    <article class="message">
      <div class="message-avatar">${escapeHtml((m.username || '?').charAt(0).toUpperCase())}</div>
      <div class="message-body">
        <div class="meta">
          <span class="username">${escapeHtml(m.username)}</span>
          <span class="role-tag">${escapeHtml(m.role)}</span>
          <span class="time">${formatTime(m.created_at)}</span>
        </div>
        <p class="text">${escapeHtml(m.content)}</p>
      </div>
    </article>
  `).join('');

  area.scrollTop = area.scrollHeight;
}

async function loadMessages(channelId) {
  const { data } = await apiFetch(`messages.php?channel_id=${channelId}`);
  if (data.success) renderMessages(data.messages || []);
}

async function selectChannel(channel) {
  activeChannelId = channel.id;
  document.querySelectorAll('.channel-item').forEach((el) => {
    el.classList.toggle('active', Number(el.dataset.id) === channel.id);
  });
  document.getElementById('chat-header').textContent = `# ${channel.name}`;
  document.getElementById('message-input').disabled = false;
  document.getElementById('send-btn').disabled = false;
  await loadMessages(channel.id);

  if (pollTimer) clearInterval(pollTimer);
  pollTimer = setInterval(() => loadMessages(channel.id), 4000);
}

async function loadChannels() {
  const list = document.getElementById('channel-list');
  const { data } = await apiFetch('channels.php');

  if (!data.success) {
    list.innerHTML = '<p class="empty-state">Kanallar yüklenemedi.</p>';
    return;
  }

  const channels = data.channels || [];
  list.innerHTML = '<h4>Kanallar</h4>' + channels.map((c) => `
    <div class="channel-item" data-id="${c.id}" data-name="${escapeHtml(c.name)}">
      <span>#</span> ${escapeHtml(c.name)}
    </div>
  `).join('');

  list.querySelectorAll('.channel-item').forEach((el) => {
    el.addEventListener('click', () => {
      selectChannel({ id: Number(el.dataset.id), name: el.dataset.name });
    });
  });

  if (channels.length) {
    selectChannel(channels[0]);
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  const user = await initProtectedPage();
  if (!user) return;

  await loadChannels();

  document.getElementById('message-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!activeChannelId) return;

    const input = document.getElementById('message-input');
    const content = input.value.trim();
    if (!content) return;

    const { data } = await apiFetch('messages.php', {
      method: 'POST',
      body: { channel_id: activeChannelId, content },
    });

    if (data.success) {
      input.value = '';
      await loadMessages(activeChannelId);
    }
  });
});
