<?php
require_once __DIR__ . '/config/koneksi.php';

if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    redirect($_SESSION['role'] . '/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name             = trim($_POST['name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $phone            = trim($_POST['phone'] ?? '');
    $password         = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        set_flash('danger', 'Nama lengkap, email, dan password wajib diisi.');
        redirect('register.php');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', 'Format alamat email tidak valid.');
        redirect('register.php');
    }

    if (strlen($password) < 6) {
        set_flash('danger', 'Password minimal harus terdiri dari 6 karakter.');
        redirect('register.php');
    }

    if ($password !== $password_confirm) {
        set_flash('danger', 'Konfirmasi password tidak cocok.');
        redirect('register.php');
    }

    // === READ ===
    // Cek apakah email sudah terdaftar
    $stmt_cek = mysqli_prepare($koneksi, 'SELECT id FROM users WHERE email = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt_cek, 's', $email);
    mysqli_stmt_execute($stmt_cek);
    $sudah_ada = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek));
    mysqli_stmt_close($stmt_cek);

    if ($sudah_ada) {
        set_flash('danger', 'Email tersebut sudah terdaftar. Silakan gunakan email lain atau login.');
        redirect('register.php');
    }

    // === CREATE ===
    // Registrasi akun baru dengan role dipaksa menjadi 'owner'
    $role          = 'owner';
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt_insert = mysqli_prepare($koneksi, 'INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)');
        mysqli_stmt_bind_param($stmt_insert, 'sssss', $name, $email, $password_hash, $phone, $role);
        mysqli_stmt_execute($stmt_insert);
        mysqli_stmt_close($stmt_insert);

        set_flash('success', 'Pendaftaran akun Owner berhasil! Silakan login menggunakan email dan password Anda.');
        redirect('login.php');
    } catch (mysqli_sql_exception $e) {
        set_flash('danger', 'Gagal mendaftarkan akun. Email mungkin sudah digunakan.');
        redirect('register.php');
    }
}

$judul_halaman = 'Daftar Akun Owner';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center my-4">
  <div class="col-md-7 col-lg-5">
    <div class="card p-3 p-md-4">
      <div class="card-body">
        <div class="text-center mb-4">
          <div class="stat-card-icon mb-2">
            <i class="bi bi-person-plus-fill"></i>
          </div>
          <h1 class="h4 fw-bold mb-1">Daftar Akun Owner</h1>
          <p class="text-muted small mb-0">Buat akun pemilik hewan untuk mulai menitipkan &amp; memantau hewan Anda.</p>
        </div>

        <form method="POST" action="">
          <div class="mb-3">
            <label for="name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" placeholder="Nama lengkap Anda" required>
          </div>
          <div class="mb-3">
            <label for="email" class="form-label fw-semibold">Alamat Email <span class="text-danger">*</span></label>
            <input type="email" class="form-control" id="email" name="email" placeholder="nama@email.com" required>
          </div>
          <div class="mb-3">
            <label for="phone" class="form-label fw-semibold">Nomor Telepon / WhatsApp</label>
            <input type="text" class="form-control" id="phone" name="phone" placeholder="0812xxxxxxxx">
          </div>
          <div class="mb-3">
            <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
            <input type="password" class="form-control" id="password" name="password" minlength="6" placeholder="Minimal 6 karakter" required>
          </div>
          <div class="mb-4">
            <label for="password_confirm" class="form-label fw-semibold">Konfirmasi Password <span class="text-danger">*</span></label>
            <input type="password" class="form-control" id="password_confirm" name="password_confirm" minlength="6" placeholder="Ulangi password" required>
          </div>
          <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
            <i class="bi bi-check-circle me-1"></i> Daftar Sekarang
          </button>
        </form>

        <hr class="my-4">
        <p class="text-center small mb-0">
          Sudah memiliki akun? <a href="<?= BASE_URL ?>login.php" class="fw-semibold">Login di sini</a>
        </p>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
