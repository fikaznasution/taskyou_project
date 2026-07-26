const API_URL = 'api/tasks.php';

const el = (id) => document.getElementById(id);

const taskGrid = el('task-grid');
const modalOverlay = el('modal-overlay');
const taskForm = el('task-form');
const modalTitle = el('modal-title');
const toastEl = el('toast');

const filterSubject = el('filter-subject');
const filterStatus = el('filter-status');
const filterPriority = el('filter-priority');
const searchInput = el('search-input');
const quickFilters = document.querySelectorAll('.quick-filter');

let allTasksCache = [];
let selectedDate = null;
let calViewDate = new Date();

let statusChart = null;
let subjectChart = null;
function showToast(message, isError = false) {
  toastEl.innerHTML = `${isError ? ICONS.alert : ICONS.checkCircle} <span>${message}</span>`;
  toastEl.classList.add('show');
  clearTimeout(showToast._t);
  showToast._t = setTimeout(() => toastEl.classList.remove('show'), 2400);
}

function pad(n) { return String(n).padStart(2, '0'); }

function toDateKey(d) {
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

function formatDeadline(dateStr) {
  const d = new Date(dateStr.replace(' ', 'T'));
  return d.toLocaleString('id-ID', {
    weekday: 'short', day: 'numeric', month: 'short',
    hour: '2-digit', minute: '2-digit',
  });
}

function deadlineState(dateStr) {
  const now = new Date();
  const d = new Date(dateStr.replace(' ', 'T'));
  const diffHours = (d - now) / 36e5;
  if (diffHours < 0) return 'overdue';
  if (diffHours < 24) return 'today';
  return 'normal';
}

function priorityLabel(p) {
  return { rendah: 'Rendah', sedang: 'Sedang', tinggi: 'Tinggi' }[p] || p;
}

function subjectChipClass(subject) {
  let hash = 0;
  for (let i = 0; i < subject.length; i++) hash = (hash * 31 + subject.charCodeAt(i)) >>> 0;
  return 'chip-' + (hash % 6);
}

function escapeHTML(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

async function apiGet(action, params = {}) {
  const query = new URLSearchParams({ action, ...params }).toString();
  const res = await fetch(`${API_URL}?${query}`);
  if (res.status === 401) { window.location.href = 'login.php'; return { success: false, data: [] }; }
  return res.json();
}

async function apiPost(action, body = {}) {
  const res = await fetch(`${API_URL}?action=${action}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body),
  });
  if (res.status === 401) { window.location.href = 'login.php'; return { success: false }; }
  return res.json();
}

function renderSubjectOptions(tasks) {
  const current = filterSubject.value;
  const subjects = [...new Set(tasks.map((t) => t.subject))].sort();

  filterSubject.innerHTML = '<option value="semua">Semua Mapel</option>' +
    subjects.map((s) => `<option value="${s}">${s}</option>`).join('');

  if (subjects.includes(current)) filterSubject.value = current;
}

function taskCardHTML(t) {
  const state = deadlineState(t.deadline);
  const stateClass = state === 'overdue' ? 'overdue' : state === 'today' ? 'today' : '';
  const stateIcon = state === 'overdue' ? ICONS.alert : state === 'today' ? ICONS.clock : ICONS.calendar;
  const stateText = state === 'overdue' ? 'Lewat deadline' : state === 'today' ? 'Deadline hari ini' : formatDeadline(t.deadline);

  return `
    <div class="task-card priority-${t.priority} status-${t.status}" data-id="${t.id}">
      <div class="task-top">
        <div>
          <p class="task-title">${escapeHTML(t.title)}</p>
          <span class="subject-chip ${subjectChipClass(t.subject)}">${escapeHTML(t.subject)}</span>
        </div>
        <span class="badge badge-${t.priority}">${priorityLabel(t.priority)}</span>
      </div>

      <div class="task-deadline ${stateClass}">${stateIcon}<span>${stateText}</span></div>

      ${t.notes ? `<div class="task-notes">${escapeHTML(t.notes)}</div>` : ''}

      <div class="task-actions">
        <select class="status-select" data-id="${t.id}">
          <option value="belum" ${t.status === 'belum' ? 'selected' : ''}>Belum Dikerjakan</option>
          <option value="proses" ${t.status === 'proses' ? 'selected' : ''}>Sedang Dikerjakan</option>
          <option value="selesai" ${t.status === 'selesai' ? 'selected' : ''}>Selesai</option>
        </select>
        <button class="icon-btn edit" title="Edit tugas" data-id="${t.id}">${ICONS.edit}</button>
        <button class="icon-btn delete" title="Hapus tugas" data-id="${t.id}">${ICONS.trash}</button>
      </div>
    </div>
  `;
}

function renderTasks(tasks) {
  if (tasks.length === 0) {
    const msg = selectedDate
      ? 'Nggak ada tugas di tanggal ini. Coba pilih tanggal lain, atau tampilkan semua.'
      : 'Belum ada tugas di sini. Yuk tambahkan tugas pertamamu.';
    taskGrid.innerHTML = `
      <div class="empty-state">
        <img src="assets/img/mascot.png" alt="Belum ada tugas">
        <p>${msg}</p>
      </div>`;
    return;
  }
  taskGrid.innerHTML = tasks.map(taskCardHTML).join('');
}

async function loadStats() {
  const res = await apiGet('stats');
  if (!res.success) return;
  const s = res.data;
  el('stat-total').textContent = s.total;
  el('stat-proses').textContent = s.proses;
  el('stat-selesai').textContent = s.selesai;
  el('stat-overdue').textContent = s.overdue;
  el('progress-bar').style.width = `${s.progress}%`;
  el('progress-percent').textContent = `${s.progress}%`;

  el('qf-semua').textContent = s.total;
  el('qf-belum').textContent = s.belum;
  el('qf-proses').textContent = s.proses;
  el('qf-selesai').textContent = s.selesai;

  renderStatusChart(s);
}

async function loadTasks() {
  const allRes = await apiGet('list');
  if (allRes.success) {
    allTasksCache = allRes.data;
    renderSubjectOptions(allTasksCache);
    renderSubjectChart(allTasksCache);
    renderCalendar();
  }

  const res = await apiGet('list', {
    subject: filterSubject.value,
    status: filterStatus.value,
    priority: filterPriority.value,
    q: searchInput.value,
  });

  if (res.success) {
    let tasks = res.data;
    if (selectedDate) {
      tasks = tasks.filter((t) => t.deadline.slice(0, 10) === selectedDate);
    }
    renderTasks(tasks);
  }
  loadStats();
}

const MONTH_NAMES = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const WEEKDAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

function renderCalendar() {
  const grid = el('calendar-grid');
  const year = calViewDate.getFullYear();
  const month = calViewDate.getMonth();

  el('cal-month-label').textContent = `${MONTH_NAMES[month]} ${year}`;

  const taskDates = new Set(allTasksCache.map((t) => t.deadline.slice(0, 10)));
  const todayKey = toDateKey(new Date());

  const firstDay = new Date(year, month, 1);
  const startOffset = (firstDay.getDay() + 6) % 7; // Senin = 0
  const daysInMonth = new Date(year, month + 1, 0).getDate();

  let html = WEEKDAYS.map((w) => `<div class="calendar-weekday">${w}</div>`).join('');

  for (let i = 0; i < startOffset; i++) {
    html += `<div class="calendar-day muted"></div>`;
  }

  for (let day = 1; day <= daysInMonth; day++) {
    const dateObj = new Date(year, month, day);
    const key = toDateKey(dateObj);
    const hasTask = taskDates.has(key);
    const classes = ['calendar-day'];
    if (key === todayKey) classes.push('today');
    if (key === selectedDate) classes.push('selected');

    html += `<div class="${classes.join(' ')}" data-date="${key}">${day}${hasTask ? '<span class="dot"></span>' : ''}</div>`;
  }

  grid.innerHTML = html;

  grid.querySelectorAll('.calendar-day:not(.muted)').forEach((cell) => {
    cell.addEventListener('click', () => {
      const key = cell.dataset.date;
      selectedDate = selectedDate === key ? null : key;
      el('cal-clear').style.display = selectedDate ? 'flex' : 'none';
      renderCalendar();
      loadTasks();
    });
  });
}

el('cal-prev').addEventListener('click', () => {
  calViewDate.setMonth(calViewDate.getMonth() - 1);
  renderCalendar();
});
el('cal-next').addEventListener('click', () => {
  calViewDate.setMonth(calViewDate.getMonth() + 1);
  renderCalendar();
});
el('cal-clear').addEventListener('click', () => {
  selectedDate = null;
  el('cal-clear').style.display = 'none';
  renderCalendar();
  loadTasks();
});

function renderStatusChart(stats) {
  const ctx = el('chart-status');
  if (!ctx || typeof Chart === 'undefined') return;

  const data = [stats.belum, stats.proses, stats.selesai];
  const colors = ['#B8B8FF', '#FFB37B', '#37B983'];
  const labels = ['Belum Dikerjakan', 'Sedang Dikerjakan', 'Selesai'];

  if (statusChart) statusChart.destroy();
  statusChart = new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{ data, backgroundColor: colors, borderWidth: 0, hoverOffset: 6 }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '68%',
      plugins: { legend: { display: false }, tooltip: { padding: 10, cornerRadius: 8 } },
    },
  });

  const legendEl = el('chart-status-legend');
  legendEl.innerHTML = labels.map((l, i) =>
    `<span class="legend-item"><span class="legend-dot" style="background:${colors[i]}"></span>${l} (${data[i]})</span>`
  ).join('');
}

function renderSubjectChart(tasks) {
  const ctx = el('chart-subject');
  if (!ctx || typeof Chart === 'undefined') return;

  const counts = {};
  tasks.forEach((t) => { counts[t.subject] = (counts[t.subject] || 0) + 1; });
  const labels = Object.keys(counts);
  const data = Object.values(counts);

  if (subjectChart) subjectChart.destroy();
  subjectChart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        data,
        backgroundColor: '#9381FF',
        hoverBackgroundColor: '#7A63F0',
        borderRadius: 6,
        maxBarThickness: 26,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      indexAxis: labels.length > 4 ? 'y' : 'x',
      plugins: { legend: { display: false }, tooltip: { padding: 10, cornerRadius: 8 } },
      scales: {
        x: { grid: { display: false }, ticks: { font: { family: 'Plus Jakarta Sans', size: 10 } } },
        y: { grid: { color: 'rgba(147,129,255,0.08)' }, ticks: { font: { family: 'Plus Jakarta Sans', size: 10 }, precision: 0 } },
      },
    },
  });
}

function openModal(task = null) {
  taskForm.reset();
  el('task-id').value = '';

  if (task) {
    modalTitle.textContent = 'Edit Tugas';
    el('task-id').value = task.id;
    el('input-title').value = task.title;
    el('input-subject').value = task.subject;
    el('input-deadline').value = task.deadline.replace(' ', 'T').slice(0, 16);
    el('input-priority').value = task.priority;
    el('input-status').value = task.status;
    el('input-notes').value = task.notes || '';
  } else {
    modalTitle.textContent = 'Tambah Tugas Baru';
  }

  modalOverlay.classList.add('open');
}

function closeModal() {
  modalOverlay.classList.remove('open');
}

el('btn-add').addEventListener('click', () => openModal());
el('btn-add-fab').addEventListener('click', () => openModal());
el('btn-cancel').addEventListener('click', closeModal);
modalOverlay.addEventListener('click', (e) => { if (e.target === modalOverlay) closeModal(); });

taskForm.addEventListener('submit', async (e) => {
  e.preventDefault();

  const id = el('task-id').value;
  const payload = {
    title: el('input-title').value.trim(),
    subject: el('input-subject').value.trim(),
    deadline: el('input-deadline').value.replace('T', ' '),
    priority: el('input-priority').value,
    status: el('input-status').value,
    notes: el('input-notes').value.trim(),
  };

  let res;
  if (id) {
    payload.id = id;
    res = await apiPost('update', payload);
  } else {
    res = await apiPost('create', payload);
  }

  if (res.success) {
    showToast(res.message || 'Tersimpan!');
    closeModal();
    loadTasks();
  } else {
    showToast(res.message || 'Gagal menyimpan tugas.', true);
  }
});

taskGrid.addEventListener('click', async (e) => {
  const editBtn = e.target.closest('.icon-btn.edit');
  const delBtn = e.target.closest('.icon-btn.delete');

  if (editBtn) {
    const id = editBtn.dataset.id;
    const task = allTasksCache.find((t) => String(t.id) === id);
    if (task) openModal(task);
  }

  if (delBtn) {
    const id = delBtn.dataset.id;
    if (confirm('Yakin mau hapus tugas ini?')) {
      const res = await apiPost('delete', { id });
      showToast(res.message || 'Tugas dihapus.');
      loadTasks();
    }
  }
});

taskGrid.addEventListener('change', async (e) => {
  if (e.target.classList.contains('status-select')) {
    const id = e.target.dataset.id;
    const status = e.target.value;
    const res = await apiPost('status', { id, status });
    showToast(res.message || 'Status diperbarui.');
    loadTasks();
  }
});

function syncQuickFilterActive() {
  quickFilters.forEach((btn) => {
    btn.classList.toggle('active', btn.dataset.status === filterStatus.value);
  });
}

[filterSubject, filterStatus, filterPriority].forEach((elm) =>
  elm.addEventListener('change', () => {
    syncQuickFilterActive();
    loadTasks();
  })
);

quickFilters.forEach((btn) => {
  btn.addEventListener('click', () => {
    filterStatus.value = btn.dataset.status;
    syncQuickFilterActive();
    loadTasks();
  });
});

let searchTimeout;
searchInput.addEventListener('input', () => {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(loadTasks, 300);
});

loadTasks();
setInterval(loadTasks, 60000); 
