<?php
$role_wajib = 'owner';
require_once __DIR__ . '/../includes/auth_check.php';

$owner_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $pet_id           = (int)($_POST['pet_id'] ?? 0);
        $feeding_schedule = trim($_POST['feeding_schedule'] ?? '');
        $food_portion     = trim($_POST['food_portion'] ?? '');
        $medication_notes = trim($_POST['medication_notes'] ?? '');
        $special_notes    = trim($_POST['special_notes'] ?? '');

        if ($pet_id <= 0 || $feeding_schedule === '' || $food_portion === '') {
            set_flash('danger', 'Hewan, jadwal makan, dan takaran porsi wajib diisi.');
            redirect('owner/care_instructions.php');
        }

        // Pastikan hewan memang milik owner login
        $stmt_cek = mysqli_prepare($koneksi, 'SELECT id FROM pets WHERE id = ? AND owner_id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt_cek, 'ii', $pet_id, $owner_id);
        mysqli_stmt_execute($stmt_cek);
        $milik_owner = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek));
        mysqli_stmt_close($stmt_cek);

        if (!$milik_owner) {
            set_flash('danger', 'Hewan tidak valid atau bukan milik Anda.');
            redirect('owner/care_instructions.php');
        }

        // === CREATE ===
        // Menambah instruksi perawatan baru untuk hewan peliharaan
        $stmt = mysqli_prepare(
            $koneksi,
            'INSERT INTO care_instructions (pet_id, feeding_schedule, food_portion, medication_notes, special_notes) VALUES (?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'issss', $pet_id, $feeding_schedule, $food_portion, $medication_notes, $special_notes);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('success', 'Instruksi perawatan berhasil ditambahkan.');
        redirect('owner/care_instructions.php?pet_id=' . $pet_id);
    }

    if ($aksi === 'edit') {
        $id               = (int)($_POST['id'] ?? 0);
        $pet_id           = (int)($_POST['pet_id'] ?? 0);
        $feeding_schedule = trim($_POST['feeding_schedule'] ?? '');
        $food_portion     = trim($_POST['food_portion'] ?? '');
        $medication_notes = trim($_POST['medication_notes'] ?? '');
        $special_notes    = trim($_POST['special_notes'] ?? '');

        if ($id <= 0 || $pet_id <= 0 || $feeding_schedule === '' || $food_portion === '') {
            set_flash('danger', 'Data instruksi perawatan tidak valid.');
            redirect('owner/care_instructions.php');
        }

        // Verifikasi hewan tujuan milik owner
        $stmt_cek = mysqli_prepare($koneksi, 'SELECT id FROM pets WHERE id = ? AND owner_id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt_cek, 'ii', $pet_id, $owner_id);
        mysqli_stmt_execute($stmt_cek);
        $milik_owner = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek));
        mysqli_stmt_close($stmt_cek);

        if (!$milik_owner) {
            set_flash('danger', 'Hewan tidak valid.');
            redirect('owner/care_instructions.php');
        }

        // === UPDATE ===
        // Memperbarui instruksi perawatan sambil memverifikasi kepemilikan via JOIN pets
        $sql_upd = "UPDATE care_instructions ci
                    JOIN pets p ON ci.pet_id = p.id
                    SET ci.pet_id = ?, ci.feeding_schedule = ?, ci.food_portion = ?, ci.medication_notes = ?, ci.special_notes = ?
                    WHERE ci.id = ? AND p.owner_id = ?";
        $stmt = mysqli_prepare($koneksi, $sql_upd);
        mysqli_stmt_bind_param($stmt, 'issssii', $pet_id, $feeding_schedule, $food_portion, $medication_notes, $special_notes, $id, $owner_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('success', 'Instruksi perawatan berhasil diperbarui.');
        redirect('owner/care_instructions.php');
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);

        // === DELETE ===
        // Menghapus instruksi perawatan yang dimiliki oleh owner
        $sql_del = "DELETE ci FROM care_instructions ci
                    JOIN pets p ON ci.pet_id = p.id
                    WHERE ci.id = ? AND p.owner_id = ?";
        $stmt = mysqli_prepare($koneksi, $sql_del);
        mysqli_stmt_bind_param($stmt, 'ii', $id, $owner_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('success', 'Instruksi perawatan berhasil dihapus.');
        redirect('owner/care_instructions.php');
    }
}

$filter_pet_id = isset($_GET['pet_id']) ? (int)$_GET['pet_id'] : 0;

// === READ ===
// Daftar hewan milik owner untuk dropdown form & filter
$stmt_pets = mysqli_prepare($koneksi, 'SELECT id, name, species FROM pets WHERE owner_id = ? ORDER BY name ASC');
mysqli_stmt_bind_param($stmt_pets, 'i', $owner_id);
mysqli_stmt_execute($stmt_pets);
$daftar_hewan = mysqli_fetch_all(mysqli_stmt_get_result($stmt_pets), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_pets);

// === READ ===
// Ambil instruksi untuk mode edit jika ?edit=ID tersedia
$data_edit = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $sql_edit = "SELECT ci.* FROM care_instructions ci
                 JOIN pets p ON ci.pet_id = p.id
                 WHERE ci.id = ? AND p.owner_id = ? LIMIT 1";
    $stmt_edit = mysqli_prepare($koneksi, $sql_edit);
    mysqli_stmt_bind_param($stmt_edit, 'ii', $edit_id, $owner_id);
    mysqli_stmt_execute($stmt_edit);
    $data_edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_edit));
    mysqli_stmt_close($stmt_edit);
}

// === READ ===
// Daftar seluruh instruksi perawatan milik owner (bisa difilter per hewan)
$sql_list = "SELECT ci.*, p.name AS pet_name, p.species AS pet_species
             FROM care_instructions ci
             JOIN pets p ON ci.pet_id = p.id
             WHERE p.owner_id = ?";
if ($filter_pet_id > 0) {
    $sql_list .= ' AND ci.pet_id = ? ORDER BY ci.updated_at DESC';
    $stmt_list = mysqli_prepare($koneksi, $sql_list);
    mysqli_stmt_bind_param($stmt_list, 'ii', $owner_id, $filter_pet_id);
} else {
    $sql_list .= ' ORDER BY p.name ASC, ci.updated_at DESC';
    $stmt_list = mysqli_prepare($koneksi, $sql_list);
    mysqli_stmt_bind_param($stmt_list, 'i', $owner_id);
}
mysqli_stmt_execute($stmt_list);
$daftar_instruksi = mysqli_fetch_all(mysqli_stmt_get_result($stmt_list), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_list);

$judul_halaman = 'Instruksi Perawatan Hewan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
  <div>
    <h1 class="h3 fw-bold mb-1">Instruksi Perawatan Khusus</h1>
    <p class="text-muted mb-0">Atur jadwal makan, takaran porsi, jadwal obat, dan catatan khusus untuk caretaker.</p>
  </div>
  <form method="GET" action="" class="d-flex align-items-center gap-2">
    <label for="filter_pet" class="small fw-semibold text-nowrap mb-0">Filter Hewan:</label>
    <select name="pet_id" id="filter_pet" class="form-select form-select-sm" onchange="this.form.submit()">
      <option value="0">Semua Hewan</option>
      <?php foreach ($daftar_hewan as $h): ?>
        <option value="<?= (int)$h['id'] ?>" <?= $filter_pet_id === (int)$h['id'] ? 'selected' : '' ?>>
          <?= e($h['name']) ?> (<?= e($h['species']) ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<?php if (empty($daftar_hewan)): ?>
  <div class="alert alert-warning">
    Anda belum memiliki data hewan. <a href="<?= BASE_URL ?>owner/pets.php" class="alert-link">Tambahkan hewan terlebih dahulu</a> sebelum membuat instruksi perawatan.
  </div>
<?php else: ?>
<div class="row g-4">
  <!-- Form Tambah / Edit Instruksi -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header py-3">
        <i class="bi bi-clipboard2-pulse me-2"></i><?= $data_edit ? 'Edit Instruksi' : 'Tambah Instruksi Baru' ?>
      </div>
      <div class="card-body">
        <form method="POST" action="">
          <input type="hidden" name="aksi" value="<?= $data_edit ? 'edit' : 'tambah' ?>">
          <?php if ($data_edit): ?>
            <input type="hidden" name="id" value="<?= (int)$data_edit['id'] ?>">
          <?php endif; ?>

          <?php $selected_pet = (int)($data_edit['pet_id'] ?? $filter_pet_id); ?>
          <div class="mb-3">
            <label for="pet_id" class="form-label fw-semibold">Pilih Hewan <span class="text-danger">*</span></label>
            <select name="pet_id" id="pet_id" class="form-select" required>
              <option value="">-- Pilih Hewan --</option>
              <?php foreach ($daftar_hewan as $h): ?>
                <option value="<?= (int)$h['id'] ?>" <?= $selected_pet === (int)$h['id'] ? 'selected' : '' ?>>
                  <?= e($h['name']) ?> (<?= e($h['species']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label for="feeding_schedule" class="form-label fw-semibold">Jadwal Makan <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="feeding_schedule" name="feeding_schedule" value="<?= e($data_edit['feeding_schedule'] ?? '') ?>" placeholder="Contoh: Pagi 07:00, Sore 17:30" required>
          </div>

          <div class="mb-3">
            <label for="food_portion" class="form-label fw-semibold">Takaran / Jenis Porsi <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="food_portion" name="food_portion" value="<?= e($data_edit['food_portion'] ?? '') ?>" placeholder="Contoh: 50g dry food salmon" required>
          </div>

          <div class="mb-3">
            <label for="medication_notes" class="form-label fw-semibold">Catatan Obat / Suplemen</label>
            <textarea class="form-control" id="medication_notes" name="medication_notes" rows="2" placeholder="Dosis dan waktu pemberian obat jika ada"><?= e($data_edit['medication_notes'] ?? '') ?></textarea>
          </div>

          <div class="mb-3">
            <label for="special_notes" class="form-label fw-semibold">Catatan Khusus Lainnya</label>
            <textarea class="form-control" id="special_notes" name="special_notes" rows="2" placeholder="Kebiasaan, mainan favorit, larangan, dll"><?= e($data_edit['special_notes'] ?? '') ?></textarea>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
              <i class="bi bi-save me-1"></i><?= $data_edit ? 'Simpan Perubahan' : 'Simpan Instruksi' ?>
            </button>
            <?php if ($data_edit): ?>
              <a href="<?= BASE_URL ?>owner/care_instructions.php" class="btn btn-outline-secondary">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Daftar Instruksi Perawatan -->
  <div class="col-lg-8">
    <?php if (empty($daftar_instruksi)): ?>
      <div class="card p-5 text-center text-muted">
        <p class="mb-0">Belum ada instruksi perawatan yang tersimpan.</p>
      </div>
    <?php else: ?>
      <div class="d-flex flex-column gap-3">
        <?php foreach ($daftar_instruksi as $ins): ?>
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
              <div>
                <span class="fw-bold text-primary"><?= e($ins['pet_name']) ?></span>
                <span class="small text-muted">(<?= e($ins['pet_species']) ?>)</span>
              </div>
              <div class="d-flex align-items-center gap-2">
                <span class="small text-muted">Diperbarui: <?= e($ins['updated_at']) ?></span>
                <a href="<?= BASE_URL ?>owner/care_instructions.php?edit=<?= (int)$ins['id'] ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-pencil"></i>
                </a>
                <form method="POST" action="" class="d-inline" onsubmit="return confirm('Hapus instruksi perawatan untuk <?= e($ins['pet_name']) ?>?');">
                  <input type="hidden" name="aksi" value="hapus">
                  <input type="hidden" name="id" value="<?= (int)$ins['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-danger">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              </div>
            </div>
            <div class="card-body">
              <div class="row g-2 small">
                <div class="col-md-6">
                  <div class="text-muted">Jadwal Makan</div>
                  <div class="fw-semibold"><?= e($ins['feeding_schedule']) ?></div>
                </div>
                <div class="col-md-6">
                  <div class="text-muted">Takaran Porsi</div>
                  <div class="fw-semibold"><?= e($ins['food_portion']) ?></div>
                </div>
                <div class="col-md-6 mt-2">
                  <div class="text-muted">Catatan Obat / Suplemen</div>
                  <div><?= $ins['medication_notes'] ? e($ins['medication_notes']) : '<span class="text-muted">-</span>' ?></div>
                </div>
                <div class="col-md-6 mt-2">
                  <div class="text-muted">Catatan Khusus</div>
                  <div><?= $ins['special_notes'] ? e($ins['special_notes']) : '<span class="text-muted">-</span>' ?></div>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
