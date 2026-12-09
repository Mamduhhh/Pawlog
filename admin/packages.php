<?php
$role_wajib = 'admin';
require_once __DIR__ . '/../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $name          = trim($_POST['name'] ?? '');
        $description   = trim($_POST['description'] ?? '');
        $price_per_day = (float)($_POST['price_per_day'] ?? 0);

        if ($name === '' || $description === '' || $price_per_day <= 0) {
            set_flash('danger', 'Nama paket, deskripsi, dan harga per hari (lebih dari 0) wajib diisi.');
            redirect('admin/packages.php');
        }

        // === CREATE ===
        // Menambah paket penitipan baru ke tabel packages
        $stmt = mysqli_prepare($koneksi, 'INSERT INTO packages (name, description, price_per_day) VALUES (?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'ssd', $name, $description, $price_per_day);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('success', 'Paket penitipan baru berhasil ditambahkan.');
        redirect('admin/packages.php');
    }

    if ($aksi === 'edit') {
        $id            = (int)($_POST['id'] ?? 0);
        $name          = trim($_POST['name'] ?? '');
        $description   = trim($_POST['description'] ?? '');
        $price_per_day = (float)($_POST['price_per_day'] ?? 0);

        if ($id <= 0 || $name === '' || $description === '' || $price_per_day <= 0) {
            set_flash('danger', 'Data paket tidak valid untuk diperbarui.');
            redirect('admin/packages.php');
        }

        // === UPDATE ===
        // Memperbarui data paket penitipan sekaligus menyesuaikan total_price pada booking yang masih berstatus 'pending'
        // (Booking yang sudah confirmed/ongoing/completed tetap terkunci agar riwayat transaksi akurat)
        mysqli_begin_transaction($koneksi);
        try {
            $stmt = mysqli_prepare($koneksi, 'UPDATE packages SET name = ?, description = ?, price_per_day = ? WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'ssdi', $name, $description, $price_per_day, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $sql_sync = "UPDATE bookings
                         SET total_price = GREATEST(1, DATEDIFF(end_date, start_date)) * ?
                         WHERE package_id = ? AND status = 'pending'";
            $stmt_sync = mysqli_prepare($koneksi, $sql_sync);
            mysqli_stmt_bind_param($stmt_sync, 'di', $price_per_day, $id);
            mysqli_stmt_execute($stmt_sync);
            $booking_terdampak = mysqli_stmt_affected_rows($stmt_sync);
            mysqli_stmt_close($stmt_sync);

            mysqli_commit($koneksi);

            $info_sync = $booking_terdampak > 0
                ? ' (' . $booking_terdampak . ' booking berstatus pending ikut disesuaikan dengan harga baru.)'
                : '';
            set_flash('success', 'Data paket penitipan berhasil diperbarui.' . $info_sync);
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($koneksi);
            set_flash('danger', 'Gagal memperbarui data paket penitipan.');
        }
        redirect('admin/packages.php');
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);

        // === DELETE ===
        // Menghapus paket; Foreign Key ON DELETE RESTRICT mencegah hapus jika masih dipakai booking
        try {
            $stmt = mysqli_prepare($koneksi, 'DELETE FROM packages WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            set_flash('success', 'Paket penitipan berhasil dihapus.');
        } catch (mysqli_sql_exception $e) {
            set_flash('danger', 'Paket tidak dapat dihapus karena masih digunakan oleh data booking (Foreign Key RESTRICT).');
        }
        redirect('admin/packages.php');
    }
}

// === READ ===
// Mengambil data paket untuk mode edit (jika ada parameter ?edit=ID)
$data_edit = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt_edit = mysqli_prepare($koneksi, 'SELECT id, name, description, price_per_day FROM packages WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt_edit, 'i', $edit_id);
    mysqli_stmt_execute($stmt_edit);
    $data_edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_edit));
    mysqli_stmt_close($stmt_edit);
}

// === READ ===
// Mengambil seluruh daftar paket penitipan
$stmt_list = mysqli_prepare($koneksi, 'SELECT id, name, description, price_per_day, created_at FROM packages ORDER BY id ASC');
mysqli_stmt_execute($stmt_list);
$daftar_paket = mysqli_fetch_all(mysqli_stmt_get_result($stmt_list), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_list);

$judul_halaman = 'Kelola Paket Penitipan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
  <h1 class="h3 fw-bold mb-1">Kelola Paket Penitipan</h1>
  <p class="text-muted mb-0">Tambah, ubah, atau hapus katalog paket layanan yang tersedia untuk pemilik hewan.</p>
</div>

<div class="row g-4">
  <!-- Form Tambah / Edit Paket -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header py-3">
        <i class="bi bi-box-seam me-2"></i><?= $data_edit ? 'Edit Paket' : 'Tambah Paket Baru' ?>
      </div>
      <div class="card-body">
        <form method="POST" action="">
          <input type="hidden" name="aksi" value="<?= $data_edit ? 'edit' : 'tambah' ?>">
          <?php if ($data_edit): ?>
            <input type="hidden" name="id" value="<?= (int)$data_edit['id'] ?>">
          <?php endif; ?>

          <div class="mb-3">
            <label for="name" class="form-label fw-semibold">Nama Paket <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" value="<?= e($data_edit['name'] ?? '') ?>" placeholder="Contoh: Premium Care" required>
          </div>

          <div class="mb-3">
            <label for="price_per_day" class="form-label fw-semibold">Harga per Hari (Rp) <span class="text-danger">*</span></label>
            <input type="number" class="form-control" id="price_per_day" name="price_per_day" min="1000" step="500" value="<?= e($data_edit['price_per_day'] ?? '') ?>" placeholder="150000" required>
          </div>

          <div class="mb-3">
            <label for="description" class="form-label fw-semibold">Deskripsi Layanan <span class="text-danger">*</span></label>
            <textarea class="form-control" id="description" name="description" rows="4" placeholder="Jelaskan fasilitas yang didapat..." required><?= e($data_edit['description'] ?? '') ?></textarea>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
              <i class="bi bi-save me-1"></i><?= $data_edit ? 'Simpan Perubahan' : 'Tambah Paket' ?>
            </button>
            <?php if ($data_edit): ?>
              <a href="<?= BASE_URL ?>admin/packages.php" class="btn btn-outline-secondary">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Daftar Paket -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header py-3">
        <i class="bi bi-list-ul me-2"></i>Daftar Paket Tersedia (<?= count($daftar_paket) ?>)
      </div>
      <div class="card-body p-0">
        <?php if (empty($daftar_paket)): ?>
          <div class="p-4 text-center text-muted">Belum ada paket penitipan.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-dark">
                <tr>
                  <th>ID</th>
                  <th>Nama Paket</th>
                  <th>Deskripsi</th>
                  <th>Harga/Hari</th>
                  <th class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftar_paket as $p): ?>
                  <tr>
                    <td>#<?= (int)$p['id'] ?></td>
                    <td class="fw-semibold"><?= e($p['name']) ?></td>
                    <td class="small text-muted"><?= e($p['description']) ?></td>
                    <td class="fw-semibold text-nowrap"><?= rupiah($p['price_per_day']) ?></td>
                    <td class="text-end text-nowrap">
                      <a href="<?= BASE_URL ?>admin/packages.php?edit=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-pencil"></i>
                      </a>
                      <form method="POST" action="" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus paket <?= e($p['name']) ?>?');">
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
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
