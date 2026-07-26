<?php
require_once __DIR__ . '/auth.php';

if (isLoggedIn()) {
  header('Location: index.php');
  exit;
}

$errors = [];
$old = ['email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email    = normalizeEmail($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $old['email'] = $email;

  if ($email === '' || $password === '') {
    $errors[] = 'Email dan password wajib diisi.';
  } else {
    $pdo  = getConnection();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
      $errors[] = 'Email atau password salah. Coba cek lagi, ya.';
    } else {
      $_SESSION['user_id']    = $user['id'];
      $_SESSION['user_name']  = $user['name'];
      $_SESSION['user_email'] = $user['email'];
      header('Location: index.php');
      exit;
    }
  }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login</title>
  <link rel="icon" type="image/png" href="assets/img/mascot.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/auth.css">
</head>

<body>
  <div class="auth-shell">

    <div class="auth-brand">
      <div class="auth-brand-mark">
        <span>TaskYou</span>
      </div>

      <div class="auth-hero">
        <div class="mascot-wrap">
          <div class="mascot-glow"></div>
          <img src="assets/img/mascot.png" alt="Maskot TaskYou" class="mascot">
        </div>
        <h2>Selamat datang!</h2>
        <p>Atur semua deadline dan prioritas tugas kamu. Yuk lanjutkan!</p>
      </div>

      <div class="auth-features">
        <div><span class="dot"></span> Pengingat deadline</div>
        <div><span class="dot"></span> Kalender progres</div>
        <div><span class="dot"></span> Prioritas Tugas</div>
      </div>
    </div>

    <div class="auth-form-panel">
      <div class="auth-card">

        <div class="auth-card-mobile-brand">
          <img src="assets/img/mascot.png" alt="TaskYou">
          <span>TaskYou</span>
        </div>

        <h1>Login</h1>
        <br>

        <?php if (!empty($errors)): ?>
          <div class="alert">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M10.3 4.3L2.6 18a1.8 1.8 0 0 0 1.6 2.7h15.6a1.8 1.8 0 0 0 1.6-2.7L13.7 4.3a1.8 1.8 0 0 0-3.4 0z" />
              <path d="M12 9v4M12 17h.01" />
            </svg>
            <span><?= htmlspecialchars(implode(' ', $errors)) ?></span>
          </div>
        <?php endif; ?>

        <form method="POST" action="login.php" novalidate>
          <div class="field-group">
            <label for="email">Email</label>
            <div class="input-wrap">
              <span class="field-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="5" width="18" height="14" rx="2.5" />
                  <path d="M3.5 6.5L12 13l8.5-6.5" />
                </svg></span>
              <input type="email" id="email" name="email" placeholder="nama@email.com"
                value="<?= htmlspecialchars($old['email']) ?>" required autofocus>
            </div>
          </div>

          <div class="field-group">
            <label for="password">Password</label>
            <div class="input-wrap has-toggle">
              <span class="field-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="4.5" y="10.5" width="15" height="10" rx="2.5" />
                  <path d="M8 10.5V7.5a4 4 0 0 1 8 0v3" />
                </svg></span>
              <input type="password" id="password" name="password" placeholder="Masukkan password" required>
              <button type="button" class="toggle-password" data-target="password" aria-label="Tampilkan password">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M2 12s3.8-7 10-7 10 7 10 7-3.8 7-10 7-10-7-10-7z" />
                  <circle cx="12" cy="12" r="3" />
                </svg>
              </button>
            </div>
          </div>

          <button type="submit" class="btn-block">Masuk</button>
        </form>

        <div class="auth-divider">atau</div>

        <p class="auth-switch">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
      </div>
    </div>

  </div>

  <script src="assets/js/icons.js"></script>
  <script src="assets/js/auth.js"></script>
</body>

</html>