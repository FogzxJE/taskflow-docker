//API base URL (proxied through nginx) 
const API = '/api';

function getToken() { return localStorage.getItem('token'); }
function getUser()  { return JSON.parse(localStorage.getItem('user') || 'null'); }
function setAuth(token, user) {
  localStorage.setItem('token', token);
  localStorage.setItem('user', JSON.stringify(user));
}
function clearAuth() {
  localStorage.removeItem('token');
  localStorage.removeItem('user');
}

async function apiFetch(path, options = {}) {
  const token = getToken();
  const res = await fetch(API + path, {
    headers: {
      'Content-Type': 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
      ...(options.headers || {}),
    },
    ...options,
  });
  const data = await res.json();
  if (!res.ok) throw new Error(data.error || 'Request failed');
  return data;
}

// ── Auth ──────────────────────────────────────────────────────────────────
async function apiLogin(email, password) {
  const data = await apiFetch('/auth/login', { method: 'POST', body: JSON.stringify({ email, password }) });
  setAuth(data.token, data.user);
  return data;
}
async function apiRegister(name, email, password) {
  const data = await apiFetch('/auth/register', { method: 'POST', body: JSON.stringify({ name, email, password }) });
  setAuth(data.token, data.user);
  return data;
}

// ── Tasks ─────────────────────────────────────────────────────────────────
async function apiGetTasks(params = {}) {
  const qs = new URLSearchParams(Object.entries(params).filter(([,v]) => v)).toString();
  return apiFetch('/tasks' + (qs ? '?' + qs : ''));
}
async function apiCreateTask(data)     { return apiFetch('/tasks',        { method: 'POST',   body: JSON.stringify(data) }); }
async function apiUpdateTask(id, data) { return apiFetch(`/tasks/${id}`,  { method: 'PUT',    body: JSON.stringify(data) }); }
async function apiDeleteTask(id)       { return apiFetch(`/tasks/${id}`,  { method: 'DELETE' }); }
async function apiGetStats()           { return apiFetch('/stats'); }
