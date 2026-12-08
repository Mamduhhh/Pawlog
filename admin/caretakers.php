<?php
$role_wajib = 'admin';
require_once __DIR__ . '/../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name === '' || $email === '' || strlen($password) < 6) {
            set_flash('danger', 'Nama, email, dan password minimal 6 karakter wajib diisi.');
            redirect('admin/caretakers.php');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Format email tidak valid.');
            redirect('admin/caretakers.php');
        }

        // === CREATE ===
        // Menambah akun user baru dengan role 'caretaker'
        $role = 'caretaker';
        $hash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = mysqli_prepare($koneksi, 'INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sssss', $name, $email, $hash, $phone, $role);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            set_flash('success', 'Akun caretaker berhasil ditambahkan.');
        } catch (mysqli_sql_exception $e) {
            set_flash('danger', 'Email sudah terdaftar di sistem. Gunakan email lain.');
        }
        redirect('admin/caretakers.php');
    }

    if ($aksi === 'edit') {
        $id       = (int)($_POST['id'] ?? 0);
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($id <= 0 || $name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Data caretaker tidak valid.');
            redirect('admin/caretakers.php');
        }

        // === UPDATE ===
        // Memperbarui profil caretaker; password hanya diubah jika field diisi
        try {
            if ($password !== '') {
                if (strlen($password) < 6) {
                    set_flash('danger', 'Password baru minimal harus 6 karakter.');
                    redirect('admin/caretakers.php?edit=' . $id);
                }
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($koneksi, "UPDATE users SET name = ?, email = ?, phone = ?, password = ? WHERE id = ? AND role = 'caretaker'");
                mysqli_stmt_bind_param($stmt, 'ssssi', $name, $email, $phone, $hash, $id);
            } else {
                $stmt = mysqli_prepare($koneksi, "UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ? AND role = 'caretaker'");
                mysqli_stmt_bind_param($stmt, 'sssi', $name, $email, $phone, $id);
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            set_flash('success', 'Data akun caretaker berhasil diperbarui.');
        } catch (mysqli_sql_exception $e) {
            set_flash('danger', 'Gagal memperbarui caretaker. Email mungkin sudah digunakan user lain.');
        }
        redirect('admin/caretakers.php');
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);

        // === DELETE ===
        // Menghapus akun caretaker (booking terkait otomatis caretaker_id = NULL)
        $stmt = mysqli_prepare($koneksi, "DELETE FROM users WHERE id = ? AND role = 'caretaker'");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('success', 'Akun caretaker berhasil dihapus.');
        redirect('admin/caretakers.php');
    }
}

// === READ ===
// Ambil data caretaker untuk mode edit jika ?edit=ID tersedia
$data_edit = null;
if (isset($_GET['edit'])) {
    $edit_id   = (int)$_GET['edit'];
    $stmt_edit = mysqli_prepare($koneksi, "SELECT id, name, email, phone FROM users WHERE id = ? AND role = 'caretaker' LIMIT 1");
    mysqli_stmt_bind_param($stmt_edit, 'i', $edit_id);
    mysqli_stmt_execute($stmt_edit);
    $data_edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_edit));
    mysqli_stmt_close($stmt_edit);
}

// === READ ===
// Ambil daftar seluruh akun caretaker beserta jumlah booking aktif yang ditangani
$sql_list = "SELECT u.id, u.name, u.email, u.phone, u.created_at,
                    COUNT(b.id) AS total_tugas
             FROM users u
             LEFT JOIN bookings b ON u.id = b.caretaker_id AND b.status IN ('confirmed', 'ongoing')
             WHERE u.role = 'caretaker'
             GROUP BY u.id, u.name, u.email, u.phone, u.created_at
             ORDER BY u.id ASC";
$stmt_list = mysqli_prepare($koneksi, $sql_list);
mysqli_stmt_execute($stmt_list);
$daftar_caretaker = mysqli_fetch_all(mysqli_stmt_get_result($stmt_list), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_list);

$judul_halaman = 'Kelola Akun Caretaker';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
  <h1 class="h3 fw-bold mb-1">Kelola Akun Caretaker</h1>
  <p class="text-muted mb-0">Manajemen petugas perawatan hewan yang bertugas mengisi log aktivitas harian.</p>
</div>

<div class="row g-4">
  <!-- Form Tambah / Edit Caretaker -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header py-3">
        <i class="bi bi-person-badge me-2"></i><?= $data_edit ? 'Edit Caretaker' : 'Tambah Caretaker Baru' ?>
      </div>
      <div class="card-body">
        <form method="POST" action="">
          <input type="hidden" name="aksi" value="<?= $data_edit ? 'edit' : 'tambah' ?>">
          <?php if ($data_edit): ?>
            <input type="hidden" name="id" value="<?= (int)$data_edit['id'] ?>">
          <?php endif; ?>

          <div class="mb-3">
            <label for="name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" value="<?= e($data_edit['name'] ?? '') ?>" required>
          </div>

          <div class="mb-3">
            <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
            <input type="email" class="form-control" id="email" name="email" value="<?= e($data_edit['email'] ?? '') ?>" required>
          </div>

          <div class="mb-3">
            <label for="phone" class="form-label fw-semibold">No. Telepon</label>
            <input type="text" class="form-control" id="phone" name="phone" value="<?= e($data_edit['phone'] ?? '') ?>" placeholder="0812xxxxxxxx">
          </div>

          <div class="mb-3">
            <label for="password" class="form-label fw-semibold">
              Password <?= $data_edit ? '<span class="text-muted fw-normal">(kosongkan jika tidak diubah)</span>' : '<span class="text-danger">*</span>' ?>
            </label>
            <input type="password" class="form-control" id="password" name="password" minlength="6" <?= $data_edit ? '' : 'required' ?>>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
              <i class="bi bi-save me-1"></i><?= $data_edit ? 'Simpan Perubahan' : 'Tambah Caretaker' ?>
            </button>
            <?php if ($data_edit): ?>
              <a href="<?= BASE_URL ?>admin/caretakers.php" class="btn btn-outline-secondary">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Tabel Daftar Caretaker -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header py-3">
        <i class="bi bi-people me-2"></i>Daftar Caretaker (<?= count($daftar_caretaker) ?>)
      </div>
      <div class="card-body p-0">
        <?php if (empty($daftar_caretaker)): ?>
          <div class="p-4 text-center text-muted">Belum ada akun caretaker terdaftar.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-dark">
                <tr>
                  <th>ID</th>
                  <th>Nama</th>
                  <th>Email</th>
                  <th>Telepon</th>
                  <th>Tugas Aktif</th>
                  <th class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftar_caretaker as $c): ?>
                  <tr>
                    <td>#<?= (int)$c['id'] ?></td>
                    <td class="fw-semibold"><?= e($c['name']) ?></td>
                    <td><?= e($c['email']) ?></td>
                    <td><?= e($c['phone'] ?: '-') ?></td>
                    <td><span class="badge bg-info-soft"><?= (int)$c['total_tugas'] ?> booking</span></td>
                    <td class="text-end text-nowrap">
                      <a href="<?= BASE_URL ?>admin/caretakers.php?edit=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-pencil"></i>
                      </a>
                      <form method="POST" action="" class="d-inline" onsubmit="return confirm('Hapus akun caretaker <?= e($c['name']) ?>?');">
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
