<?php
require_once __DIR__ . '/config/koneksi.php';

// Jika sudah login, arahkan langsung ke dashboard masing-masing role
if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    redirect($_SESSION['role'] . '/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        set_flash('danger', 'Email dan password wajib diisi.');
        redirect('login.php');
    }

    // === READ ===
    // Mencari data user berdasarkan email untuk proses autentikasi
    $stmt = mysqli_prepare($koneksi, 'SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $user  = mysqli_fetch_assoc($hasil);
    mysqli_stmt_close($stmt);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];

        set_flash('success', 'Selamat datang kembali, ' . $user['name'] . '!');
        redirect($user['role'] . '/dashboard.php');
    }

    set_flash('danger', 'Email atau password salah. Silakan coba lagi.');
    redirect('login.php');
}

$judul_halaman = 'Login';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center my-4">
  <div class="col-md-6 col-lg-5">
    <div class="card p-3 p-md-4">
      <div class="card-body">
        <div class="text-center mb-4">
          <div class="stat-card-icon mb-2">
            <img src="<?= BASE_URL ?>assets/img/logo.png" alt="Logo PawLog" width="32" height="32" class="brand-logo-login">
          </div>
          <h1 class="h4 fw-bold mb-1">Login ke PawLog</h1>
          <p class="text-muted small mb-0">Masuk sebagai Admin, Caretaker, atau Owner.</p>
        </div>

        <form method="POST" action="">
          <div class="mb-3">
            <label for="email" class="form-label fw-semibold">Alamat Email</label>
            <input type="email" class="form-control" id="email" name="email" placeholder="contoh@pawlog.test" required autofocus>
          </div>
          <div class="mb-4">
            <label for="password" class="form-label fw-semibold">Password</label>
            <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
          </div>
          <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
          </button>
        </form>

        <hr class="my-4">
        <p class="text-center small mb-3">
          Belum punya akun Owner? <a href="<?= BASE_URL ?>register.php" class="fw-semibold">Daftar sekarang</a>
        </p>

        <div class="p-3 rounded-3 small" style="background-color: var(--color-bg-light);">
          <div class="fw-bold mb-1"><i class="bi bi-info-circle me-1"></i>Akun Demo (Password: <code>password123</code>)</div>
          <ul class="mb-0 ps-3">
            <li>Admin: <code>admin@pawlog.test</code></li>
            <li>Caretaker: <code>budi@pawlog.test</code> / <code>sari@pawlog.test</code></li>
            <li>Owner: <code>andi@pawlog.test</code> / <code>rina@pawlog.test</code></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
