// State
let state = { 
  tasks: [], 
  stats: {}, 
  filter: { status: '', priority: '', page: 1, limit: 6 },
  total: 0
};

// Router
function showPage(id) {
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  const page = document.getElementById(id);
  if (page) page.classList.add('active');
}

function navigate(to) {
  if (to === 'dashboard') {
    if (!getUser()) { navigate('login'); return; }
    showPage('page-dashboard');
    initDashboard();
  } else if (to === 'login') {
    if (getUser()) { navigate('dashboard'); return; }
    showPage('page-login');
  } else if (to === 'register') {
    showPage('page-register');
  }
}

// Toast Notifications
function showToast(message, type = 'success') {
  const container = document.getElementById('toast-container');
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `
    <span class="toast-icon">${type === 'success' ? '✅' : '❌'}</span>
    <span class="toast-message">${message}</span>
  `;
  container.appendChild(toast);
  setTimeout(() => {
    toast.style.animation = 'fadeOut 0.3s ease-in forwards';
    setTimeout(() => toast.remove(), 300);
  }, 3000);
}

// Login page
document.getElementById('form-login').addEventListener('submit', async e => {
  e.preventDefault();
  const email    = document.getElementById('login-email').value;
  const password = document.getElementById('login-password').value;
  const errEl    = document.getElementById('login-error');
  errEl.style.display = 'none';
  try {
    await apiLogin(email, password);
    showToast('Welcome back!');
    navigate('dashboard');
  } catch (err) {
    errEl.textContent = err.message;
    errEl.style.display = 'block';
  }
});

document.getElementById('go-register').addEventListener('click', () => navigate('register'));

// Register page
document.getElementById('form-register').addEventListener('submit', async e => {
  e.preventDefault();
  const name     = document.getElementById('reg-name').value;
  const email    = document.getElementById('reg-email').value;
  const password = document.getElementById('reg-password').value;
  const confirm  = document.getElementById('reg-confirm').value;
  const errEl    = document.getElementById('reg-error');
  errEl.style.display = 'none';
  if (password !== confirm) { errEl.textContent = 'Passwords do not match'; errEl.style.display = 'block'; return; }
  try {
    await apiRegister(name, email, password);
    showToast('Account created successfully!');
    navigate('dashboard');
  } catch (err) {
    errEl.textContent = err.message;
    errEl.style.display = 'block';
  }
});

document.getElementById('go-login').addEventListener('click', () => navigate('login'));

// Dashboard
async function initDashboard() {
  const user = getUser();
  document.getElementById('user-name').textContent  = user.name;
  document.getElementById('user-email').textContent = user.email;
  document.getElementById('user-avatar').textContent = user.name[0].toUpperCase();
  state.filter.page = 1;
  await Promise.all([loadTasks(), loadStats()]);
}

async function loadTasks() {
  try {
    const data = await apiGetTasks(state.filter);
    state.tasks = data.tasks;
    state.total = data.total;
    renderTasks();
    renderPagination();
    document.getElementById('task-count').textContent = `${data.total} tasks found`;
  } catch (err) { 
    showToast(err.message, 'error');
  }
}

async function loadStats() {
  try {
    const s = await apiGetStats();
    state.stats = s;
    renderStats();
  } catch (err) { console.error(err); }
}

// Sidebar nav
document.querySelectorAll('.nav-btn[data-status]').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    state.filter.status = btn.dataset.status;
    state.filter.page = 1;
    const labels = { '': 'All Tasks', todo: 'Todo', in_progress: 'In Progress', done: 'Done' };
    document.getElementById('main-title').textContent = labels[state.filter.status] || 'All Tasks';
    loadTasks();
  });
});

document.getElementById('filter-priority').addEventListener('change', e => {
  state.filter.priority = e.target.value;
  state.filter.page = 1;
  loadTasks();
});

document.getElementById('btn-logout').addEventListener('click', () => {
  clearAuth();
  showToast('Signed out successfully');
  navigate('login');
});

// Pagination
function renderPagination() {
  const el = document.getElementById('pagination');
  const totalPages = Math.ceil(state.total / state.filter.limit);
  if (totalPages <= 1) {
    el.style.display = 'none';
    return;
  }
  el.style.display = 'flex';
  document.getElementById('page-info').textContent = `Page ${state.filter.page} of ${totalPages}`;
  document.getElementById('btn-prev').disabled = state.filter.page === 1;
  document.getElementById('btn-next').disabled = state.filter.page === totalPages;
}

document.getElementById('btn-prev').addEventListener('click', () => {
  if (state.filter.page > 1) {
    state.filter.page--;
    loadTasks();
  }
});

document.getElementById('btn-next').addEventListener('click', () => {
  const totalPages = Math.ceil(state.total / state.filter.limit);
  if (state.filter.page < totalPages) {
    state.filter.page++;
    loadTasks();
  }
});

// Stats render
function renderStats() {
  const s = state.stats;
  const items = [
    { id: 'stat-total',       val: s.total || 0,       color: '#6366f1' },
    { id: 'stat-todo',        val: s.todo || 0,        color: '#64748b' },
    { id: 'stat-inprogress',  val: s.in_progress || 0, color: '#1d4ed8' },
    { id: 'stat-done',        val: s.done || 0,        color: '#065f46' },
    { id: 'stat-urgent',      val: s.urgent || 0,      color: '#b91c1c' },
  ];
  items.forEach(({ id, val, color }) => {
    const el = document.getElementById(id);
    if (el) { el.textContent = val; el.style.color = color; }
  });
}

// Tasks render
const statusLabel  = { todo: 'Todo', in_progress: 'In Progress', done: 'Done' };
const priorityIcon = { low: '🟢', medium: '🟡', high: '🔴' };
const borderColor  = { todo: '#6366f1', in_progress: '#f59e0b', done: '#10b981' };

function renderTasks() {
  const grid = document.getElementById('task-grid');
  const empty = document.getElementById('empty-state');
  grid.innerHTML = '';
  if (state.tasks.length === 0) {
    empty.style.display = 'flex';
    return;
  }
  empty.style.display = 'none';
  grid.innerHTML = state.tasks.map((task, index) => {
    const overdue = task.due_date && new Date(task.due_date) < new Date() && task.status !== 'done';
    const dueStr  = task.due_date ? new Date(task.due_date).toLocaleDateString() : '';
    return `
      <div class="task-card" style="border-left: 4px solid ${borderColor[task.status] || '#6366f1'}; opacity:${task.status==='done'?.75:1}; animation-delay: ${index * 0.05}s">
        <div class="task-card-top">
          <span class="badge badge-${task.status}">${statusLabel[task.status]}</span>
          <span>${priorityIcon[task.priority]}</span>
        </div>
        <div class="task-title ${task.status === 'done' ? 'done' : ''}">${escHtml(task.title)}</div>
        ${task.description ? `<div class="task-desc">${escHtml(task.description)}</div>` : ''}
        <div class="task-meta">
          ${dueStr ? `<span class="${overdue ? 'overdue' : ''}">${overdue ? '⚠️' : '📅'} ${dueStr}</span>` : '<span></span>'}
          <span>${new Date(task.created_at).toLocaleDateString()}</span>
        </div>
        <div class="task-actions">
          <button class="btn btn-ghost" style="font-size:13px;padding:6px 12px" onclick="openEditModal(${task.id})">✏️ Edit</button>
          <button class="btn btn-danger" style="font-size:13px;padding:6px 12px" onclick="deleteTask(${task.id})">🗑️ Delete</button>
        </div>
      </div>`;
  }).join('');
}

function escHtml(str) {
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// Delete task
async function deleteTask(id) {
  if (!confirm('Delete this task?')) return;
  try {
    await apiDeleteTask(id);
    showToast('Task deleted');
    await Promise.all([loadTasks(), loadStats()]);
  } catch (err) { showToast(err.message, 'error'); }
}

// Modal
let editingId = null;

document.getElementById('btn-new-task').addEventListener('click', () => openModal(null));

function openModal(task) {
  editingId = task ? task.id : null;
  document.getElementById('modal-title').textContent   = task ? 'Edit Task' : 'New Task';
  document.getElementById('task-title').value          = task?.title       || '';
  document.getElementById('task-desc').value           = task?.description || '';
  document.getElementById('task-status').value         = task?.status      || 'todo';
  document.getElementById('task-priority').value       = task?.priority    || 'medium';
  document.getElementById('task-due').value            = task?.due_date ? task.due_date.slice(0,10) : '';
  document.getElementById('modal').style.display      = 'flex';
}

function openEditModal(id) {
  const task = state.tasks.find(t => t.id === id);
  if (task) openModal(task);
}

document.getElementById('modal-close').addEventListener('click',  closeModal);
document.getElementById('btn-cancel').addEventListener('click',   closeModal);
document.getElementById('modal').addEventListener('click', e => { if (e.target === e.currentTarget) closeModal(); });

function closeModal() { document.getElementById('modal').style.display = 'none'; }

document.getElementById('form-task').addEventListener('submit', async e => {
  e.preventDefault();
  const payload = {
    title:       document.getElementById('task-title').value,
    description: document.getElementById('task-desc').value || null,
    status:      document.getElementById('task-status').value,
    priority:    document.getElementById('task-priority').value,
    due_date:    document.getElementById('task-due').value || null,
  };
  try {
    if (editingId) {
      await apiUpdateTask(editingId, payload);
      showToast('Task updated');
    } else {
      await apiCreateTask(payload);
      showToast('Task created');
    }
    closeModal();
    await Promise.all([loadTasks(), loadStats()]);
  } catch (err) { showToast(err.message, 'error'); }
});

// Boot
navigate(getUser() ? 'dashboard' : 'login');
