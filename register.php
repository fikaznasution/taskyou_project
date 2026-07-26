<?php
require_once __DIR__ . '/auth.php';

if (isLoggedIn()) {
  header('Location: index.php');
  exit;
}

$errors = [];
$old = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name     = trim($_POST['name'] ?? '');
  $email    = normalizeEmail($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $confirm  = $_POST['confirm_password'] ?? '';

  $old['name']  = $name;
  $old['email'] = $email;

  if ($name === '') {
    $errors[] = 'Nama lengkap wajib diisi.';
  }
  if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Masukkan alamat email yang valid.';
  }
  if (!isStrongPassword($password)) {
    $errors[] = 'Password minimal 8 karakter dan harus mengandung huruf kapital, angka, serta simbol.';
  }
  if ($password !== $confirm) {
    $errors[] = 'Konfirmasi password tidak cocok.';
  }

  if (empty($errors)) {
    $pdo = getConnection();
    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $check->execute([':email' => $email]);

    if ($check->fetch()) {
      $errors[] = 'Email ini sudah terdaftar. Coba masuk saja.';
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, password) VALUES (:name, :email, :password)'
      );
      $stmt->execute([
        ':name'     => $name,
        ':email'    => $email,
        ':password' => $hash,
      ]);

      $_SESSION['user_id']    = $pdo->lastInsertId();
      $_SESSION['user_name']  = $name;
      $_SESSION['user_email'] = $email;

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
  <title>Sign In</title>
  <link rel="icon" type="image/png" href="assets/img/mascot.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/auth.css">
</head>

<body>
  <div class="auth-shell">

    <div class="auth-brand">
      <div class="auth-brand-mark">
        <img src="assets/img/mascot.png" alt="TaskYou">
        <span>TaskYou</span>
      </div>

      <div class="auth-hero">
        <div class="mascot-wrap">
          <div class="mascot-glow"></div>
          <img src="assets/img/mascot.png" alt="Maskot TaskYou" class="mascot">
        </div>
        <h2>Yuk, mulai lebih rapi.</h2>
        <p>Buat akun gratis dan biarkan TaskYou bantu kamu mengatur semua tugas sekolah tanpa drama telat deadline.</p>
      </div>

      <div class="auth-features">
        <div><span class="dot"></span> Gratis selamanya</div>
        <div><span class="dot"></span> Data tersimpan aman</div>
        <div><span class="dot"></span> Siap di HP & laptop</div>
      </div>
    </div>

    <div class="auth-form-panel">
      <div class="auth-card">

        <div class="auth-card-mobile-brand">
          <img src="assets/img/mascot.png" alt="TaskYou">
          <span>TaskYou</span>
        </div>

        <h1>Buat akun baru</h1>
        <p class="subtitle">Sudah punya akun? Langsung masuk saja.</p>

        <?php if (!empty($errors)): ?>
          <div class="alert">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M10.3 4.3L2.6 18a1.8 1.8 0 0 0 1.6 2.7h15.6a1.8 1.8 0 0 0 1.6-2.7L13.7 4.3a1.8 1.8 0 0 0-3.4 0z" />
              <path d="M12 9v4M12 17h.01" />
            </svg>
            <span><?= htmlspecialchars(implode(' ', $errors)) ?></span>
          </div>
        <?php endif; ?>

        <form method="POST" action="register.php" novalidate id="register-form">
          <div class="field-group">
            <label for="name">Nama Lengkap</label>
            <div class="input-wrap">
              <span class="field-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="8" r="3.6" />
                  <path d="M4.5 20a7.5 7.5 0 0 1 15 0" />
                </svg></span>
              <input type="text" id="name" name="name" placeholder="Nama kamu"
                value="<?= htmlspecialchars($old['name']) ?>" required autofocus>
            </div>
          </div>

          <div class="field-group">
            <label for="email">Email</label>
            <div class="input-wrap">
              <span class="field-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="5" width="18" height="14" rx="2.5" />
                  <path d="M3.5 6.5L12 13l8.5-6.5" />
                </svg></span>
              <input type="email" id="email" name="email" placeholder="nama@email.com"
                value="<?= htmlspecialchars($old['email']) ?>" required>
            </div>
          </div>

          <div class="field-group">
            <label for="password">Password</label>
            <div class="input-wrap has-toggle">
              <span class="field-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="4.5" y="10.5" width="15" height="10" rx="2.5" />
                  <path d="M8 10.5V7.5a4 4 0 0 1 8 0v3" />
                </svg></span>
              <input type="password" id="password" name="password" placeholder="Buat password baru"
                required minlength="8"
                pattern="(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}">
              <button type="button" class="toggle-password" data-target="password" aria-label="Tampilkan password">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M2 12s3.8-7 10-7 10 7 10 7-3.8 7-10 7-10-7-10-7z" />
                  <circle cx="12" cy="12" r="3" />
                </svg>
              </button>
            </div>

            <ul class="password-rules" id="password-rules">
              <li data-rule="length"><span class="rule-icon"></span> Minimal 8 karakter</li>
              <li data-rule="upper"><span class="rule-icon"></span> Ada huruf kapital (A-Z)</li>
              <li data-rule="number"><span class="rule-icon"></span> Ada angka (0-9)</li>
              <li data-rule="symbol"><span class="rule-icon"></span> Ada simbol (! @ # $ %)</li>
            </ul>
          </div>

          <div class="field-group">
            <label for="confirm_password">Konfirmasi Password</label>
            <div class="input-wrap has-toggle">
              <span class="field-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="4.5" y="10.5" width="15" height="10" rx="2.5" />
                  <path d="M8 10.5V7.5a4 4 0 0 1 8 0v3" />
                </svg></span>
              <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password" required minlength="8">
              <button type="button" class="toggle-password" data-target="confirm_password" aria-label="Tampilkan password">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M2 12s3.8-7 10-7 10 7 10 7-3.8 7-10 7-10-7-10-7z" />
                  <circle cx="12" cy="12" r="3" />
                </svg>
              </button>
            </div>
            <p class="field-hint" id="confirm-hint"></p>
          </div>

          <button type="submit" class="btn-block">Buat Akun</button>
        </form>

        <div class="auth-divider">atau</div>

        <p class="auth-switch">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
      </div>
    </div>

  </div>

  <script src="assets/js/icons.js"></script>
  <script src="assets/js/auth.js"></script>
</body>

</html>