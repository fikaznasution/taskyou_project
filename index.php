<?php
require_once __DIR__ . '/auth.php';
requireLoginPage();

$name      = currentUserName();
$email     = currentUserEmail();
$initials  = userInitials($name);
$firstName = trim(explode(' ', $name)[0]);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TaskYou</title>
  <link rel="icon" type="image/png" href="assets/img/mascot.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
  <div class="app-shell">

    <!-- ================= SIDEBAR ================= -->
    <aside class="sidebar">
      <div class="sidebar-brand">
        <span>TaskYou</span>
      </div>

      <div class="sidebar-mascot">
        <img src="assets/img/mascot.png" alt="Maskot TaskYou">
      </div>

      <p class="sidebar-greeting">Semangat ya, <strong><?= htmlspecialchars($firstName) ?></strong>! Kerjain tugasnya.</p>

      <div class="filter-section">
        <p class="filter-section-title">Filter</p>
        <div class="quick-filters" id="quick-filters">
          <button class="quick-filter active" data-status="semua">
            <span class="qf-left"><svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7z" />
              </svg> Semua Tugas</span>
            <span class="count" id="qf-semua">0</span>
          </button>
          <button class="quick-filter" data-status="belum">
            <span class="qf-left"><svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9" />
                <path d="M12 7v5l3.5 2" />
              </svg> Belum Dikerjakan</span>
            <span class="count" id="qf-belum">0</span>
          </button>
          <button class="quick-filter" data-status="proses">
            <span class="qf-left"><svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 20a8 8 0 1 0-8-8" />
                <path d="M4 12H2M12 2v2" />
              </svg> Sedang Dikerjakan</span>
            <span class="count" id="qf-proses">0</span>
          </button>
          <button class="quick-filter" data-status="selesai">
            <span class="qf-left"><svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9" />
                <path d="M8.5 12.5l2.5 2.5 5-5.5" />
              </svg> Selesai</span>
            <span class="count" id="qf-selesai">0</span>
          </button>
        </div>
      </div>

      <div class="sidebar-spacer"></div>

      <div class="sidebar-footer">
        <div class="user-chip">
          <div class="avatar"><?= htmlspecialchars($initials) ?></div>
          <div>
            <div class="user-name"><?= htmlspecialchars($name) ?></div>
            <div class="user-email"><?= htmlspecialchars($email) ?></div>
          </div>
        </div>
        <a href="logout.php" class="logout-link">
          <svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <path d="M16 17l5-5-5-5" />
            <path d="M21 12H9" />
          </svg>
          <span class="txt">Keluar</span>
        </a>
      </div>
    </aside>

    <!-- ================= MAIN CONTENT ================= -->
    <main class="main-content">

      <header class="topbar">
        <div>
          <h1>Halo, <?= htmlspecialchars($firstName) ?></h1>
          <p>Lihat progres tugasmu sekarang!</p>
        </div>
      </header>

      <section class="stats-grid">
        <div class="stat-card total">
          <div class="stat-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7z" />
            </svg></div>
          <div class="stat-num" id="stat-total">0</div>
          <div class="stat-label">Total Tugas</div>
        </div>
        <div class="stat-card proses">
          <div class="stat-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 20a8 8 0 1 0-8-8" />
              <path d="M4 12H2M12 2v2" />
            </svg></div>
          <div class="stat-num" id="stat-proses">0</div>
          <div class="stat-label">Sedang Dikerjakan</div>
        </div>
        <div class="stat-card selesai">
          <div class="stat-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="9" />
              <path d="M8.5 12.5l2.5 2.5 5-5.5" />
            </svg></div>
          <div class="stat-num" id="stat-selesai">0</div>
          <div class="stat-label">Selesai</div>
        </div>
        <div class="stat-card overdue">
          <div class="stat-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M10.3 4.3L2.6 18a1.8 1.8 0 0 0 1.6 2.7h15.6a1.8 1.8 0 0 0 1.6-2.7L13.7 4.3a1.8 1.8 0 0 0-3.4 0z" />
              <path d="M12 9v4M12 17h.01" />
            </svg></div>
          <div class="stat-num" id="stat-overdue">0</div>
          <div class="stat-label">Lewat Deadline</div>
        </div>
      </section>

      <div class="progress-card">
        <span class="progress-label">Progres Keseluruhan</span>
        <div class="progress-wrap">
          <div class="progress-bar" id="progress-bar" style="width:0%"></div>
        </div>
        <span class="progress-percent" id="progress-percent">0%</span>
      </div>

      <!-- ================= DASHBOARD ================= -->
      <div class="dashboard-layout">

        <div class="primary-col">
          <section class="toolbar">
            <div class="search-wrap">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="7" />
                <path d="M21 21l-4.3-4.3" />
              </svg>
              <input type="text" id="search-input" placeholder="Cari judul atau mata pelajaran...">
            </div>

            <select id="filter-subject">
              <option value="semua">Semua Mapel</option>
            </select>

            <select id="filter-status">
              <option value="semua">Semua Status</option>
              <option value="belum">Belum Dikerjakan</option>
              <option value="proses">Sedang Dikerjakan</option>
              <option value="selesai">Selesai</option>
            </select>

            <select id="filter-priority">
              <option value="semua">Semua Prioritas</option>
              <option value="tinggi">Prioritas Tinggi</option>
              <option value="sedang">Prioritas Sedang</option>
              <option value="rendah">Prioritas Rendah</option>
            </select>

            <button class="btn btn-primary desktop-only" id="btn-add">
              <svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 5v14M5 12h14" />
              </svg>
              Tambah Tugas
            </button>
          </section>

          <section class="task-grid" id="task-grid">
          </section>
        </div>

        <aside class="insights-col">

          <div class="calendar-card">
            <div class="calendar-head">
              <span class="cal-month" id="cal-month-label">—</span>
              <div class="calendar-nav">
                <button class="calendar-nav-btn" id="cal-prev" aria-label="Bulan sebelumnya">
                  <svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 18l-6-6 6-6" />
                  </svg>
                </button>
                <button class="calendar-nav-btn" id="cal-next" aria-label="Bulan berikutnya">
                  <svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 18l6-6-6-6" />
                  </svg>
                </button>
              </div>
            </div>
            <div class="calendar-grid" id="calendar-grid">
            </div>
            <button class="calendar-clear" id="cal-clear" style="display:none">
              <svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 6L6 18M6 6l12 12" />
              </svg>
              Tampilkan semua tanggal
            </button>
          </div>

          <div class="chart-card">
            <h3>
              <svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12a9 9 0 1 1-9-9" />
                <path d="M21 12A9 9 0 0 0 12 3v9z" />
              </svg>
              Status
            </h3>
            <div class="chart-canvas-wrap"><canvas id="chart-status"></canvas></div>
            <div class="chart-legend" id="chart-status-legend"></div>
          </div>

          <div class="chart-card">
            <h3>
              <svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 3v18h18" />
                <path d="M7 15l4-5 3 3 5-7" />
              </svg>
              Tugas per Mapel
            </h3>
            <div class="chart-canvas-wrap"><canvas id="chart-subject"></canvas></div>
          </div>

        </aside>
      </div>

    </main>
  </div>

  <button class="fab" id="btn-add-fab" aria-label="Tambah tugas">
    <svg class="icon icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M12 5v14M5 12h14" />
    </svg>
  </button>

  <div class="modal-overlay" id="modal-overlay">
    <div class="modal">
      <h2 id="modal-title">Tambah Tugas Baru</h2>
      <form id="task-form">
        <input type="hidden" id="task-id">

        <div class="form-row">
          <label for="input-title">Judul Tugas</label>
          <input type="text" id="input-title" placeholder="Masukkan judul tugas" required>
        </div>

        <div class="form-row">
          <label for="input-subject">Mata Pelajaran</label>
          <input type="text" id="input-subject" list="subject-list" placeholder="Masukkan mata pelajaran" required>
          <datalist id="subject-list">
            <option value="Matematika">
            <option value="Bahasa Indonesia">
            <option value="Bahasa Inggris">
            <option value="RPL/Basis Data">
            <option value="Pemrograman Web">
            <option value="Sejarah">
            <option value="PJOK">
          </datalist>
        </div>

        <div class="form-row">
          <label for="input-deadline">Deadline</label>
          <input type="datetime-local" id="input-deadline" required>
        </div>

        <div class="form-row">
          <label for="input-priority">Prioritas</label>
          <select id="input-priority">
            <option value="rendah">Rendah</option>
            <option value="sedang" selected>Sedang</option>
            <option value="tinggi">Tinggi</option>
          </select>
        </div>

        <div class="form-row">
          <label for="input-status">Status</label>
          <select id="input-status">
            <option value="belum">Belum Dikerjakan</option>
            <option value="proses">Sedang Dikerjakan</option>
            <option value="selesai">Selesai</option>
          </select>
        </div>

        <div class="form-row">
          <label for="input-notes">Catatan (opsional)</label>
          <textarea id="input-notes" placeholder="Tambahkan catatan..."></textarea>
        </div>

        <div class="form-actions">
          <button type="button" class="btn btn-ghost" id="btn-cancel">Batal</button>
          <button type="submit" class="btn btn-primary" id="btn-save">Simpan Tugas</button>
        </div>
      </form>
    </div>
  </div>

  <div class="toast" id="toast"></div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.4/chart.umd.min.js"></script>
  <script src="assets/js/icons.js"></script>
  <script src="assets/js/app.js"></script>
</body>

</html>