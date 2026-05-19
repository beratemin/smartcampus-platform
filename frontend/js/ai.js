/**
 * ai.js - Send questions to rule-based AI assistant endpoint
 */

function appendBubble(text, type) {
  const container = document.getElementById('ai-messages');
  const bubble = document.createElement('div');
  bubble.className = `ai-bubble ${type}`;
  bubble.textContent = text;
  container.appendChild(bubble);
  container.scrollTop = container.scrollHeight;
}

async function askQuestion(question) {
  if (!question.trim()) return;

  appendBubble(question, 'user');
  const input = document.getElementById('ai-input');
  if (input) input.value = '';

  const { data } = await apiFetch('ai_assistant.php', {
    method: 'POST',
    body: { question },
  });

  appendBubble(data.answer || data.message || 'Yanıt alınamadı.', 'bot');
}

document.addEventListener('DOMContentLoaded', async () => {
  const user = await initProtectedPage();
  if (!user) return;

  document.getElementById('ai-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const q = document.getElementById('ai-input').value;
    await askQuestion(q);
  });

  document.querySelectorAll('#ai-suggestions .chip').forEach((chip) => {
    chip.addEventListener('click', () => askQuestion(chip.dataset.q || chip.textContent));
  });
});
