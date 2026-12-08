<?php
$role_wajib = 'owner';
require_once __DIR__ . '/../includes/auth_check.php';

$owner_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $pet_id     = (int)($_POST['pet_id'] ?? 0);
        $package_id = (int)($_POST['package_id'] ?? 0);
        $start_date = $_POST['start_date'] ?? '';
        $end_date   = $_POST['end_date'] ?? '';
        $notes      = trim($_POST['notes'] ?? '');

        if ($pet_id <= 0 || $package_id <= 0 || $start_date === '' || $end_date === '') {
            set_flash('danger', 'Hewan, paket, tanggal mulai, dan tanggal selesai wajib diisi.');
            redirect('owner/bookings.php');
        }

        // Validasi tanggal & hitung selisih hari (minimal 1 hari) di backend
        $dt_start = DateTime::createFromFormat('Y-m-d', $start_date);
        $dt_end   = DateTime::createFromFormat('Y-m-d', $end_date);
        if (!$dt_start || !$dt_end || $dt_end < $dt_start) {
            set_flash('danger', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
            redirect('owner/bookings.php');
        }
        $jumlah_hari = max(1, (int)$dt_start->diff($dt_end)->days);

        // Pastikan hewan milik owner
        $stmt_pet = mysqli_prepare($koneksi, 'SELECT id FROM pets WHERE id = ? AND owner_id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt_pet, 'ii', $pet_id, $owner_id);
        mysqli_stmt_execute($stmt_pet);
        $pet_valid = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_pet));
        mysqli_stmt_close($stmt_pet);

        if (!$pet_valid) {
            set_flash('danger', 'Hewan yang dipilih tidak valid.');
            redirect('owner/bookings.php');
        }

        // Ambil harga paket langsung dari database (anti manipulasi form)
        $stmt_pkg = mysqli_prepare($koneksi, 'SELECT price_per_day FROM packages WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt_pkg, 'i', $package_id);
        mysqli_stmt_execute($stmt_pkg);
        $pkg = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_pkg));
        mysqli_stmt_close($stmt_pkg);

        if (!$pkg) {
            set_flash('danger', 'Paket penitipan tidak ditemukan.');
            redirect('owner/bookings.php');
        }

        $total_price = $jumlah_hari * (float)$pkg['price_per_day'];
        $status      = 'pending';

        // === CREATE ===
        // Membuat transaksi booking baru dengan total_price dihitung otomatis di backend
        $stmt = mysqli_prepare(
            $koneksi,
            'INSERT INTO bookings (owner_id, pet_id, package_id, start_date, end_date, total_price, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'iiissdss', $owner_id, $pet_id, $package_id, $start_date, $end_date, $total_price, $status, $notes);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('success', 'Booking berhasil diajukan (' . $jumlah_hari . ' hari, total ' . rupiah($total_price) . '). Menunggu konfirmasi Admin.');
        redirect('owner/bookings.php');
    }

    if ($aksi === 'batalkan') {
        $id = (int)($_POST['id'] ?? 0);

        // === UPDATE ===
        // Membatalkan booking milik owner hanya jika statusnya masih 'pending'
        $stmt = mysqli_prepare($koneksi, "UPDATE bookings SET status = 'cancelled' WHERE id = ? AND owner_id = ? AND status = 'pending'");
        mysqli_stmt_bind_param($stmt, 'ii', $id, $owner_id);
        mysqli_stmt_execute($stmt);
        $terubah = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($terubah > 0) {
            set_flash('info', 'Booking #' . $id . ' berhasil dibatalkan.');
        } else {
            set_flash('danger', 'Booking tidak dapat dibatalkan karena statusnya bukan pending.');
        }
        redirect('owner/bookings.php');
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);

        // === DELETE ===
        // Menghapus pengajuan booking milik owner hanya jika status masih 'pending'
        $stmt = mysqli_prepare($koneksi, "DELETE FROM bookings WHERE id = ? AND owner_id = ? AND status = 'pending'");
        mysqli_stmt_bind_param($stmt, 'ii', $id, $owner_id);
        mysqli_stmt_execute($stmt);
        $terhapus = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($terhapus > 0) {
            set_flash('success', 'Pengajuan booking #' . $id . ' berhasil dihapus.');
        } else {
            set_flash('danger', 'Booking tidak dapat dihapus karena sudah diproses.');
        }
        redirect('owner/bookings.php');
    }
}

$selected_pkg_id = isset($_GET['package_id']) ? (int)$_GET['package_id'] : 0;

// === READ ===
// Daftar hewan milik owner
$stmt_pets = mysqli_prepare($koneksi, 'SELECT id, name, species FROM pets WHERE owner_id = ? ORDER BY name ASC');
mysqli_stmt_bind_param($stmt_pets, 'i', $owner_id);
mysqli_stmt_execute($stmt_pets);
$daftar_hewan = mysqli_fetch_all(mysqli_stmt_get_result($stmt_pets), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_pets);

// Daftar paket penitipan
$stmt_pkgs = mysqli_prepare($koneksi, 'SELECT id, name, price_per_day FROM packages ORDER BY price_per_day ASC');
mysqli_stmt_execute($stmt_pkgs);
$daftar_paket = mysqli_fetch_all(mysqli_stmt_get_result($stmt_pkgs), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_pkgs);

// Riwayat booking milik owner
$sql_riwayat = "SELECT b.*, p.name AS pet_name, pk.name AS package_name, c.name AS caretaker_name
                FROM bookings b
                JOIN pets p ON b.pet_id = p.id
                JOIN packages pk ON b.package_id = pk.id
                LEFT JOIN users c ON b.caretaker_id = c.id
                WHERE b.owner_id = ?
                ORDER BY b.id DESC";
$stmt_riwayat = mysqli_prepare($koneksi, $sql_riwayat);
mysqli_stmt_bind_param($stmt_riwayat, 'i', $owner_id);
mysqli_stmt_execute($stmt_riwayat);
$riwayat_booking = mysqli_fetch_all(mysqli_stmt_get_result($stmt_riwayat), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_riwayat);

$judul_halaman = 'Booking Penitipan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
  <h1 class="h3 fw-bold mb-1">Booking Penitipan Hewan</h1>
  <p class="text-muted mb-0">Ajukan jadwal penitipan baru dan pantau status konfirmasi dari admin.</p>
</div>

<div class="row g-4">
  <!-- Form Pengajuan Booking -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header py-3">
        <i class="bi bi-calendar2-plus me-2"></i>Ajukan Booking Baru
      </div>
      <div class="card-body">
        <?php if (empty($daftar_hewan)): ?>
          <div class="alert alert-warning mb-0">
            Tambahkan profil hewan terlebih dahulu di menu <a href="<?= BASE_URL ?>owner/pets.php" class="alert-link">Hewan Saya</a>.
          </div>
        <?php else: ?>
          <form method="POST" action="">
            <input type="hidden" name="aksi" value="tambah">

            <div class="mb-3">
              <label for="pet_id" class="form-label fw-semibold">Pilih Hewan <span class="text-danger">*</span></label>
              <select name="pet_id" id="pet_id" class="form-select" required>
                <option value="">-- Pilih Hewan --</option>
                <?php foreach ($daftar_hewan as $h): ?>
                  <option value="<?= (int)$h['id'] ?>"><?= e($h['name']) ?> (<?= e($h['species']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="mb-3">
              <label for="package_id" class="form-label fw-semibold">Pilih Paket <span class="text-danger">*</span></label>
              <select name="package_id" id="package_id" class="form-select" required>
                <option value="">-- Pilih Paket --</option>
                <?php foreach ($daftar_paket as $pk): ?>
                  <option value="<?= (int)$pk['id'] ?>" <?= $selected_pkg_id === (int)$pk['id'] ? 'selected' : '' ?>>
                    <?= e($pk['name']) ?> (<?= rupiah($pk['price_per_day']) ?>/hari)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="start_date" class="form-label fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
                <input type="date" class="form-control" id="start_date" name="start_date" value="<?= date('Y-m-d') ?>" required>
              </div>
              <div class="col-6">
                <label for="end_date" class="form-label fw-semibold">Tanggal Selesai <span class="text-danger">*</span></label>
                <input type="date" class="form-control" id="end_date" name="end_date" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
              </div>
            </div>

            <div class="mb-3">
              <label for="notes" class="form-label fw-semibold">Catatan Tambahan</label>
              <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Pesan khusus saat penitipan..."></textarea>
            </div>

            <div class="small text-muted mb-3">
              <i class="bi bi-calculator me-1"></i>Total biaya dihitung otomatis oleh sistem (minimal 1 hari &times; tarif harian paket).
            </div>

            <button type="submit" class="btn btn-primary w-100">
              <i class="bi bi-send me-1"></i>Ajukan Booking
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Riwayat Booking Owner -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header py-3">
        <i class="bi bi-list-check me-2"></i>Riwayat Booking Saya (<?= count($riwayat_booking) ?>)
      </div>
      <div class="card-body p-0">
        <?php if (empty($riwayat_booking)): ?>
          <div class="p-4 text-center text-muted">Belum ada riwayat booking penitipan.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-dark">
                <tr>
                  <th>ID</th>
                  <th>Hewan &amp; Paket</th>
                  <th>Periode</th>
                  <th>Caretaker</th>
                  <th>Total</th>
                  <th>Status</th>
                  <th class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($riwayat_booking as $b): ?>
                  <tr>
                    <td>#<?= (int)$b['id'] ?></td>
                    <td>
                      <div class="fw-semibold"><?= e($b['pet_name']) ?></div>
                      <div class="small text-muted"><?= e($b['package_name']) ?></div>
                    </td>
                    <td class="small"><?= e($b['start_date']) ?><br>s/d <?= e($b['end_date']) ?></td>
                    <td><?= $b['caretaker_name'] ? e($b['caretaker_name']) : '<span class="text-muted small fst-italic">Menunggu</span>' ?></td>
                    <td class="fw-semibold text-nowrap"><?= rupiah($b['total_price']) ?></td>
                    <td><?= badge_status($b['status']) ?></td>
                    <td class="text-end text-nowrap">
                      <a href="<?= BASE_URL ?>owner/view_logs.php?booking_id=<?= (int)$b['id'] ?>" class="btn btn-sm btn-outline-primary" title="Pantau Log">
                        <i class="bi bi-clock-history"></i>
                      </a>
                      <?php if ($b['status'] === 'pending'): ?>
                        <form method="POST" action="" class="d-inline" onsubmit="return confirm('Batalkan pengajuan booking #<?= (int)$b['id'] ?>?');">
                          <input type="hidden" name="aksi" value="batalkan">
                          <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-outline-warning text-dark" title="Batalkan">
                            <i class="bi bi-x-circle"></i>
                          </button>
                        </form>
                        <form method="POST" action="" class="d-inline" onsubmit="return confirm('Hapus permanen booking #<?= (int)$b['id'] ?>?');">
                          <input type="hidden" name="aksi" value="hapus">
                          <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      <?php endif; ?>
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
