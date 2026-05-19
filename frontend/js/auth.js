/**
 * auth.js - API helpers, session check, login/register/logout, sidebar UI
 */

const API_BASE = '../backend/';

let currentUser = null;

async function apiFetch(endpoint, options = {}) {
  const config = {
    credentials: 'include',
    headers: {
      ...(options.body && !(options.body instanceof FormData)
        ? { 'Content-Type': 'application/json' }
        : {}),
      ...options.headers,
    },
    ...options,
  };

  if (config.body && typeof config.body === 'object' && !(config.body instanceof FormData)) {
    config.body = JSON.stringify(config.body);
  }

  const response = await fetch(API_BASE + endpoint, config);
  const data = await response.json().catch(() => ({}));
  return { response, data };
}

function showAlert(message, type = 'error') {
  const el = document.getElementById('alert');
  if (!el) return;
  el.textContent = message;
  el.className = `alert show alert-${type}`;
}

function isLoginPage() {
  const path = window.location.pathname;
  return /index\.html$/i.test(path) || /\/frontend\/?$/i.test(path);
}

async function checkSession(redirectOnFail = true) {
  const { response, data } = await apiFetch('check_session.php');
  if (!response.ok || !data.logged_in) {
    if (redirectOnFail && !isLoginPage()) {
      window.location.href = 'index.html';
    }
    return null;
  }
  currentUser = data.user;
  return data.user;
}

function renderUserUI(user) {
  const nameEl = document.getElementById('user-name');
  const roleEl = document.getElementById('user-role');
  const avatarEl = document.getElementById('user-avatar');
  if (!user) return;

  if (nameEl) nameEl.textContent = user.username;
  if (roleEl) roleEl.textContent = user.role;
  if (avatarEl) avatarEl.textContent = (user.username || '?').charAt(0).toUpperCase();
}

function initSidebar() {
  const toggle = document.getElementById('sidebar-toggle');
  const sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  }

  const logoutBtn = document.getElementById('logout-btn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', async () => {
      await apiFetch('logout.php', { method: 'POST' });
      window.location.href = 'index.html';
    });
  }
}

function initAuthPage() {
  const loginForm = document.getElementById('login-form');
  const registerForm = document.getElementById('register-form');
  const tabBtns = document.querySelectorAll('.tab-btn');

  tabBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      tabBtns.forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      const tab = btn.dataset.tab;
      if (tab === 'login') {
        loginForm.classList.remove('hidden');
        registerForm.classList.add('hidden');
      } else {
        registerForm.classList.remove('hidden');
        loginForm.classList.add('hidden');
      }
    });
  });

  loginForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const email = document.getElementById('login-email').value.trim();
    const password = document.getElementById('login-password').value;

    const { data } = await apiFetch('login.php', {
      method: 'POST',
      body: { email, password },
    });

    if (data.success) {
      showAlert('Giriş başarılı, yönlendiriliyorsunuz...', 'success');
      setTimeout(() => { window.location.href = 'dashboard.html'; }, 600);
    } else {
      showAlert(data.message || 'Giriş başarısız.');
    }
  });

  registerForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
      username: document.getElementById('reg-username').value.trim(),
      email: document.getElementById('reg-email').value.trim(),
      password: document.getElementById('reg-password').value,
      role: document.getElementById('reg-role').value,
    };

    const { data } = await apiFetch('register.php', {
      method: 'POST',
      body: payload,
    });

    if (data.success) {
      showAlert('Kayıt tamam. Giriş sekmesine geçin.', 'success');
      document.querySelector('.tab-btn[data-tab="login"]')?.click();
    } else {
      showAlert(data.message || 'Kayıt başarısız.');
    }
  });

  checkSession(false).then((user) => {
    if (user) window.location.href = 'dashboard.html';
  });
}

async function initProtectedPage() {
  initSidebar();
  const user = await checkSession(true);
  if (user) renderUserUI(user);
  return user;
}

document.addEventListener('DOMContentLoaded', () => {
  if (document.getElementById('login-form')) {
    initAuthPage();
  }
});
