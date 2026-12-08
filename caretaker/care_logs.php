<?php
$role_wajib = 'caretaker';
require_once __DIR__ . '/../includes/auth_check.php';

$caretaker_id    = (int)$_SESSION['user_id'];
$aktivitas_valid = ['feeding', 'walking', 'medication', 'grooming', 'health_check', 'other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $booking_id    = (int)($_POST['booking_id'] ?? 0);
        $log_date      = $_POST['log_date'] ?? '';
        $log_time      = $_POST['log_time'] ?? '';
        $activity_type = $_POST['activity_type'] ?? '';
        $description   = trim($_POST['description'] ?? '');

        if ($booking_id <= 0 || $log_date === '' || $log_time === '' || !in_array($activity_type, $aktivitas_valid, true) || $description === '') {
            set_flash('danger', 'Semua kolom log aktivitas wajib diisi dengan benar.');
            redirect('caretaker/care_logs.php');
        }

        // Verifikasi booking benar ditugaskan ke caretaker ini dan berstatus confirmed/ongoing
        $stmt_cek = mysqli_prepare($koneksi, "SELECT id FROM bookings WHERE id = ? AND caretaker_id = ? AND status IN ('confirmed', 'ongoing') LIMIT 1");
        mysqli_stmt_bind_param($stmt_cek, 'ii', $booking_id, $caretaker_id);
        mysqli_stmt_execute($stmt_cek);
        $booking_valid = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek));
        mysqli_stmt_close($stmt_cek);

        if (!$booking_valid) {
            set_flash('danger', 'Booking tidak valid atau tidak berstatus confirmed/ongoing.');
            redirect('caretaker/care_logs.php');
        }

        $upload = upload_foto($_FILES['photo'] ?? null, 'logs');
        if (!$upload['ok']) {
            set_flash('danger', $upload['pesan']);
            redirect('caretaker/care_logs.php?booking_id=' . $booking_id);
        }
        $photo_url = $upload['path'];

        // === CREATE ===
        // Menambah log aktivitas perawatan harian ke tabel daily_care_logs
        $stmt = mysqli_prepare(
            $koneksi,
            'INSERT INTO daily_care_logs (booking_id, caretaker_id, log_date, log_time, activity_type, description, photo_url) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'iisssss', $booking_id, $caretaker_id, $log_date, $log_time, $activity_type, $description, $photo_url);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('success', 'Log aktivitas perawatan berhasil dicatat.');
        redirect('caretaker/care_logs.php?booking_id=' . $booking_id);
    }

    if ($aksi === 'edit') {
        $id            = (int)($_POST['id'] ?? 0);
        $log_date      = $_POST['log_date'] ?? '';
        $log_time      = $_POST['log_time'] ?? '';
        $activity_type = $_POST['activity_type'] ?? '';
        $description   = trim($_POST['description'] ?? '');

        if ($id <= 0 || $log_date === '' || $log_time === '' || !in_array($activity_type, $aktivitas_valid, true) || $description === '') {
            set_flash('danger', 'Data log tidak valid untuk diperbarui.');
            redirect('caretaker/care_logs.php');
        }

        // Ambil foto lama sekaligus verifikasi log milik caretaker login
        $stmt_lama = mysqli_prepare($koneksi, 'SELECT booking_id, photo_url FROM daily_care_logs WHERE id = ? AND caretaker_id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt_lama, 'ii', $id, $caretaker_id);
        mysqli_stmt_execute($stmt_lama);
        $log_lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_lama));
        mysqli_stmt_close($stmt_lama);

        if (!$log_lama) {
            set_flash('danger', 'Data log tidak ditemukan atau bukan milik Anda.');
            redirect('caretaker/care_logs.php');
        }

        $photo_url = $log_lama['photo_url'];
        $upload    = upload_foto($_FILES['photo'] ?? null, 'logs');
        if (!$upload['ok']) {
            set_flash('danger', $upload['pesan']);
            redirect('caretaker/care_logs.php?edit=' . $id);
        }
        if ($upload['path'] !== null) {
            hapus_foto($log_lama['photo_url']);
            $photo_url = $upload['path'];
        }

        // === UPDATE ===
        // Memperbarui data log aktivitas milik caretaker yang login
        $stmt = mysqli_prepare(
            $koneksi,
            'UPDATE daily_care_logs SET log_date = ?, log_time = ?, activity_type = ?, description = ?, photo_url = ? WHERE id = ? AND caretaker_id = ?'
        );
        mysqli_stmt_bind_param($stmt, 'sssssii', $log_date, $log_time, $activity_type, $description, $photo_url, $id, $caretaker_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('success', 'Log aktivitas berhasil diperbarui.');
        redirect('caretaker/care_logs.php?booking_id=' . (int)$log_lama['booking_id']);
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);

        $stmt_lama = mysqli_prepare($koneksi, 'SELECT photo_url FROM daily_care_logs WHERE id = ? AND caretaker_id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt_lama, 'ii', $id, $caretaker_id);
        mysqli_stmt_execute($stmt_lama);
        $log_lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_lama));
        mysqli_stmt_close($stmt_lama);

        if ($log_lama) {
            hapus_foto($log_lama['photo_url']);

            // === DELETE ===
            // Menghapus log aktivitas milik caretaker yang login
            $stmt = mysqli_prepare($koneksi, 'DELETE FROM daily_care_logs WHERE id = ? AND caretaker_id = ?');
            mysqli_stmt_bind_param($stmt, 'ii', $id, $caretaker_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            set_flash('success', 'Log aktivitas berhasil dihapus.');
        } else {
            set_flash('danger', 'Log aktivitas tidak ditemukan.');
        }
        redirect('caretaker/care_logs.php');
    }
}

$filter_booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

// === READ ===
// Ambil daftar booking aktif milik caretaker untuk dropdown input log
$sql_bk = "SELECT b.id, b.start_date, b.end_date, b.status, p.name AS pet_name, p.species
           FROM bookings b
           JOIN pets p ON b.pet_id = p.id
           WHERE b.caretaker_id = ? AND b.status IN ('confirmed', 'ongoing')
           ORDER BY b.id DESC";
$stmt_bk = mysqli_prepare($koneksi, $sql_bk);
mysqli_stmt_bind_param($stmt_bk, 'i', $caretaker_id);
mysqli_stmt_execute($stmt_bk);
$daftar_booking_aktif = mysqli_fetch_all(mysqli_stmt_get_result($stmt_bk), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_bk);

// === READ ===
// Ambil seluruh booking yang pernah ditugaskan ke caretaker untuk filter riwayat log
$sql_bk_all = "SELECT b.id, p.name AS pet_name, b.start_date
               FROM bookings b
               JOIN pets p ON b.pet_id = p.id
               WHERE b.caretaker_id = ?
               ORDER BY b.id DESC";
$stmt_bk_all = mysqli_prepare($koneksi, $sql_bk_all);
mysqli_stmt_bind_param($stmt_bk_all, 'i', $caretaker_id);
mysqli_stmt_execute($stmt_bk_all);
$daftar_semua_booking = mysqli_fetch_all(mysqli_stmt_get_result($stmt_bk_all), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_bk_all);

// === READ ===
// Ambil log untuk mode edit jika ?edit=ID tersedia
$data_edit = null;
if (isset($_GET['edit'])) {
    $edit_id   = (int)$_GET['edit'];
    $stmt_edit = mysqli_prepare($koneksi, 'SELECT * FROM daily_care_logs WHERE id = ? AND caretaker_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt_edit, 'ii', $edit_id, $caretaker_id);
    mysqli_stmt_execute($stmt_edit);
    $data_edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_edit));
    mysqli_stmt_close($stmt_edit);
}

// === READ ===
// Ambil daftar log aktivitas harian yang ditulis caretaker (bisa difilter per booking)
$sql_logs = "SELECT l.*, p.name AS pet_name, u.name AS owner_name
             FROM daily_care_logs l
             JOIN bookings b ON l.booking_id = b.id
             JOIN pets p ON b.pet_id = p.id
             JOIN users u ON b.owner_id = u.id
             WHERE l.caretaker_id = ?";
if ($filter_booking_id > 0) {
    $sql_logs .= ' AND l.booking_id = ? ORDER BY l.log_date DESC, l.log_time DESC, l.id DESC';
    $stmt_logs = mysqli_prepare($koneksi, $sql_logs);
    mysqli_stmt_bind_param($stmt_logs, 'ii', $caretaker_id, $filter_booking_id);
} else {
    $sql_logs .= ' ORDER BY l.log_date DESC, l.log_time DESC, l.id DESC';
    $stmt_logs = mysqli_prepare($koneksi, $sql_logs);
    mysqli_stmt_bind_param($stmt_logs, 'i', $caretaker_id);
}
mysqli_stmt_execute($stmt_logs);
$daftar_log = mysqli_fetch_all(mysqli_stmt_get_result($stmt_logs), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_logs);

$judul_halaman = 'Daily Care Log';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
  <div>
    <h1 class="h3 fw-bold mb-1">Daily Care Log (Log Aktivitas Harian)</h1>
    <p class="text-muted mb-0">Catat aktivitas makan, jalan, obat, grooming, dan cek kesehatan disertai foto bukti.</p>
  </div>
  <?php if (!empty($daftar_semua_booking)): ?>
    <form method="GET" action="" class="d-flex align-items-center gap-2">
      <label for="filter_bk" class="small fw-semibold text-nowrap mb-0">Filter Booking:</label>
      <select name="booking_id" id="filter_bk" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="0">Semua Tugas Saya</option>
        <?php foreach ($daftar_semua_booking as $bk): ?>
          <option value="<?= (int)$bk['id'] ?>" <?= $filter_booking_id === (int)$bk['id'] ? 'selected' : '' ?>>
            #<?= (int)$bk['id'] ?> &mdash; <?= e($bk['pet_name']) ?> (<?= e($bk['start_date']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </form>
  <?php endif; ?>
</div>

<div class="row g-4">
  <!-- Form Tambah / Edit Log -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header py-3">
        <i class="bi bi-journal-plus me-2"></i><?= $data_edit ? 'Edit Log Aktivitas' : 'Catat Log Baru' ?>
      </div>
      <div class="card-body">
        <?php if (!$data_edit && empty($daftar_booking_aktif)): ?>
          <div class="alert alert-warning mb-0">
            Tidak ada booking aktif (confirmed/ongoing) yang ditugaskan kepada Anda saat ini.
          </div>
        <?php else: ?>
          <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="aksi" value="<?= $data_edit ? 'edit' : 'tambah' ?>">
            <?php if ($data_edit): ?>
              <input type="hidden" name="id" value="<?= (int)$data_edit['id'] ?>">
            <?php else: ?>
              <?php $selected_bk = $filter_booking_id; ?>
              <div class="mb-3">
                <label for="booking_id" class="form-label fw-semibold">Booking &amp; Hewan <span class="text-danger">*</span></label>
                <select name="booking_id" id="booking_id" class="form-select" required>
                  <option value="">-- Pilih Booking --</option>
                  <?php foreach ($daftar_booking_aktif as $bk): ?>
                    <option value="<?= (int)$bk['id'] ?>" <?= $selected_bk === (int)$bk['id'] ? 'selected' : '' ?>>
                      #<?= (int)$bk['id'] ?> &mdash; <?= e($bk['pet_name']) ?> (<?= e($bk['species']) ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            <?php endif; ?>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="log_date" class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
                <input type="date" class="form-control" id="log_date" name="log_date" value="<?= e($data_edit['log_date'] ?? date('Y-m-d')) ?>" required>
              </div>
              <div class="col-6">
                <label for="log_time" class="form-label fw-semibold">Jam <span class="text-danger">*</span></label>
                <input type="time" class="form-control" id="log_time" name="log_time" value="<?= e(isset($data_edit['log_time']) ? substr($data_edit['log_time'], 0, 5) : date('H:i')) ?>" required>
              </div>
            </div>

            <div class="mb-3">
              <label for="activity_type" class="form-label fw-semibold">Jenis Aktivitas <span class="text-danger">*</span></label>
              <select name="activity_type" id="activity_type" class="form-select" required>
                <?php foreach ($aktivitas_valid as $akt): ?>
                  <?php [$label_akt] = label_aktivitas($akt); ?>
                  <option value="<?= e($akt) ?>" <?= ($data_edit['activity_type'] ?? '') === $akt ? 'selected' : '' ?>>
                    <?= e($label_akt) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="mb-3">
              <label for="description" class="form-label fw-semibold">Deskripsi Aktivitas <span class="text-danger">*</span></label>
              <textarea class="form-control" id="description" name="description" rows="4" placeholder="Catat porsi makan, respons hewan, kondisi fisik, dll..." required><?= e($data_edit['description'] ?? '') ?></textarea>
            </div>

            <div class="mb-3">
              <label for="photo" class="form-label fw-semibold">Foto Bukti (JPG/PNG/WEBP, maks 2MB)</label>
              <input type="file" class="form-control" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp">
              <?php if (!empty($data_edit['photo_url'])): ?>
                <div class="mt-2">
                  <img src="<?= BASE_URL . e($data_edit['photo_url']) ?>" alt="Foto log saat ini" class="pet-thumb">
                  <div class="small text-muted">Foto saat ini (unggah baru untuk mengganti).</div>
                </div>
              <?php endif; ?>
            </div>

            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary flex-grow-1">
                <i class="bi bi-save me-1"></i><?= $data_edit ? 'Simpan Perubahan' : 'Simpan Log' ?>
              </button>
              <?php if ($data_edit): ?>
                <a href="<?= BASE_URL ?>caretaker/care_logs.php" class="btn btn-outline-secondary">Batal</a>
              <?php endif; ?>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Daftar Riwayat Log Caretaker -->
  <div class="col-lg-8">
    <?php if (empty($daftar_log)): ?>
      <div class="card p-5 text-center text-muted">
        <i class="bi bi-journal-text display-4 mb-2"></i>
        <p class="mb-0">Belum ada log aktivitas perawatan yang tercatat.</p>
      </div>
    <?php else: ?>
      <div class="d-flex flex-column gap-3">
        <?php foreach ($daftar_log as $log): ?>
          <?php [$label_akt, $ikon_akt] = label_aktivitas($log['activity_type']); ?>
          <div class="card">
            <div class="card-body">
              <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <div>
                  <span class="badge bg-primary me-2">
                    <i class="bi <?= e($ikon_akt) ?> me-1"></i><?= e($label_akt) ?>
                  </span>
                  <span class="fw-bold">Booking #<?= (int)$log['booking_id'] ?> &mdash; <?= e($log['pet_name']) ?></span>
                  <span class="small text-muted">(Owner: <?= e($log['owner_name']) ?>)</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                  <span class="small text-muted fw-semibold">
                    <?= e($log['log_date']) ?> &bull; <?= e(substr($log['log_time'], 0, 5)) ?> WIB
                  </span>
                  <a href="<?= BASE_URL ?>caretaker/care_logs.php?edit=<?= (int)$log['id'] ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <form method="POST" action="" class="d-inline" onsubmit="return confirm('Hapus log aktivitas ini?');">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= (int)$log['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </div>
              </div>

              <p class="mb-0"><?= nl2br(e($log['description'])) ?></p>

              <?php if (!empty($log['photo_url'])): ?>
                <div class="mt-3">
                  <a href="<?= BASE_URL . e($log['photo_url']) ?>" target="_blank">
                    <img src="<?= BASE_URL . e($log['photo_url']) ?>" alt="Bukti aktivitas" class="log-photo">
                  </a>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
