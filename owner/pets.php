<?php
$role_wajib = 'owner';
require_once __DIR__ . '/../includes/auth_check.php';

$owner_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $name          = trim($_POST['name'] ?? '');
        $species       = trim($_POST['species'] ?? '');
        $breed         = trim($_POST['breed'] ?? '');
        $age_months    = max(0, (int)($_POST['age_months'] ?? 0));
        $weight_kg     = max(0, (float)($_POST['weight_kg'] ?? 0));
        $allergy_notes = trim($_POST['allergy_notes'] ?? '');
        $medical_notes = trim($_POST['medical_notes'] ?? '');

        if ($name === '' || $species === '') {
            set_flash('danger', 'Nama hewan dan jenis/spesies wajib diisi.');
            redirect('owner/pets.php');
        }

        $upload = upload_foto($_FILES['photo'] ?? null, 'pets');
        if (!$upload['ok']) {
            set_flash('danger', $upload['pesan']);
            redirect('owner/pets.php');
        }
        $photo_url = $upload['path'];

        // === CREATE ===
        // Menyimpan profil hewan peliharaan baru milik owner
        $stmt = mysqli_prepare(
            $koneksi,
            'INSERT INTO pets (owner_id, name, species, breed, age_months, weight_kg, allergy_notes, medical_notes, photo_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'isssidsss', $owner_id, $name, $species, $breed, $age_months, $weight_kg, $allergy_notes, $medical_notes, $photo_url);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('success', 'Profil hewan "' . $name . '" berhasil ditambahkan.');
        redirect('owner/pets.php');
    }

    if ($aksi === 'edit') {
        $id            = (int)($_POST['id'] ?? 0);
        $name          = trim($_POST['name'] ?? '');
        $species       = trim($_POST['species'] ?? '');
        $breed         = trim($_POST['breed'] ?? '');
        $age_months    = max(0, (int)($_POST['age_months'] ?? 0));
        $weight_kg     = max(0, (float)($_POST['weight_kg'] ?? 0));
        $allergy_notes = trim($_POST['allergy_notes'] ?? '');
        $medical_notes = trim($_POST['medical_notes'] ?? '');

        if ($id <= 0 || $name === '' || $species === '') {
            set_flash('danger', 'Data hewan tidak valid.');
            redirect('owner/pets.php');
        }

        // Ambil foto lama sekaligus verifikasi kepemilikan hewan
        $stmt_lama = mysqli_prepare($koneksi, 'SELECT photo_url FROM pets WHERE id = ? AND owner_id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt_lama, 'ii', $id, $owner_id);
        mysqli_stmt_execute($stmt_lama);
        $pet_lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_lama));
        mysqli_stmt_close($stmt_lama);

        if (!$pet_lama) {
            set_flash('danger', 'Data hewan tidak ditemukan.');
            redirect('owner/pets.php');
        }

        $photo_url = $pet_lama['photo_url'];
        $upload    = upload_foto($_FILES['photo'] ?? null, 'pets');
        if (!$upload['ok']) {
            set_flash('danger', $upload['pesan']);
            redirect('owner/pets.php?edit=' . $id);
        }
        if ($upload['path'] !== null) {
            hapus_foto($pet_lama['photo_url']);
            $photo_url = $upload['path'];
        }

        // === UPDATE ===
        // Memperbarui data profil hewan milik owner yang login
        $stmt = mysqli_prepare(
            $koneksi,
            'UPDATE pets SET name = ?, species = ?, breed = ?, age_months = ?, weight_kg = ?, allergy_notes = ?, medical_notes = ?, photo_url = ? WHERE id = ? AND owner_id = ?'
        );
        mysqli_stmt_bind_param($stmt, 'sssidsssii', $name, $species, $breed, $age_months, $weight_kg, $allergy_notes, $medical_notes, $photo_url, $id, $owner_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('success', 'Profil hewan "' . $name . '" berhasil diperbarui.');
        redirect('owner/pets.php');
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);

        $stmt_lama = mysqli_prepare($koneksi, 'SELECT photo_url FROM pets WHERE id = ? AND owner_id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt_lama, 'ii', $id, $owner_id);
        mysqli_stmt_execute($stmt_lama);
        $pet_lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_lama));
        mysqli_stmt_close($stmt_lama);

        if ($pet_lama) {
            hapus_foto($pet_lama['photo_url']);

            // === DELETE ===
            // Menghapus profil hewan (instruksi perawatan & booking terkait ikut terhapus via CASCADE)
            $stmt = mysqli_prepare($koneksi, 'DELETE FROM pets WHERE id = ? AND owner_id = ?');
            mysqli_stmt_bind_param($stmt, 'ii', $id, $owner_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            set_flash('success', 'Data hewan berhasil dihapus.');
        } else {
            set_flash('danger', 'Data hewan tidak ditemukan.');
        }
        redirect('owner/pets.php');
    }
}

// === READ ===
// Ambil data hewan untuk mode edit jika ?edit=ID tersedia
$data_edit = null;
if (isset($_GET['edit'])) {
    $edit_id   = (int)$_GET['edit'];
    $stmt_edit = mysqli_prepare($koneksi, 'SELECT * FROM pets WHERE id = ? AND owner_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt_edit, 'ii', $edit_id, $owner_id);
    mysqli_stmt_execute($stmt_edit);
    $data_edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_edit));
    mysqli_stmt_close($stmt_edit);
}

// === READ ===
// Mengambil semua daftar hewan milik owner yang sedang login
$stmt_list = mysqli_prepare($koneksi, 'SELECT * FROM pets WHERE owner_id = ? ORDER BY id DESC');
mysqli_stmt_bind_param($stmt_list, 'i', $owner_id);
mysqli_stmt_execute($stmt_list);
$daftar_hewan = mysqli_fetch_all(mysqli_stmt_get_result($stmt_list), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_list);

$judul_halaman = 'Hewan Peliharaan Saya';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
  <h1 class="h3 fw-bold mb-1">Kelola Profil Hewan Peliharaan</h1>
  <p class="text-muted mb-0">Lengkapi biodata, foto, catatan alergi, dan kondisi medis hewan peliharaan Anda.</p>
</div>

<div class="row g-4">
  <!-- Form Tambah / Edit Hewan -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header py-3">
        <i class="bi bi-heart me-2"></i><?= $data_edit ? 'Edit Profil Hewan' : 'Tambah Hewan Baru' ?>
      </div>
      <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data">
          <input type="hidden" name="aksi" value="<?= $data_edit ? 'edit' : 'tambah' ?>">
          <?php if ($data_edit): ?>
            <input type="hidden" name="id" value="<?= (int)$data_edit['id'] ?>">
          <?php endif; ?>

          <div class="mb-3">
            <label for="name" class="form-label fw-semibold">Nama Hewan <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" value="<?= e($data_edit['name'] ?? '') ?>" placeholder="Contoh: Milo" required>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label for="species" class="form-label fw-semibold">Jenis/Spesies <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="species" name="species" value="<?= e($data_edit['species'] ?? '') ?>" placeholder="Kucing / Anjing" required>
            </div>
            <div class="col-6">
              <label for="breed" class="form-label fw-semibold">Ras / Breed</label>
              <input type="text" class="form-control" id="breed" name="breed" value="<?= e($data_edit['breed'] ?? '') ?>" placeholder="Persia, Golden, dll">
            </div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label for="age_months" class="form-label fw-semibold">Usia (bulan)</label>
              <input type="number" class="form-control" id="age_months" name="age_months" min="0" value="<?= e($data_edit['age_months'] ?? 0) ?>">
            </div>
            <div class="col-6">
              <label for="weight_kg" class="form-label fw-semibold">Berat (kg)</label>
              <input type="number" class="form-control" id="weight_kg" name="weight_kg" min="0" step="0.1" value="<?= e($data_edit['weight_kg'] ?? '0.0') ?>">
            </div>
          </div>

          <div class="mb-3">
            <label for="allergy_notes" class="form-label fw-semibold">Catatan Alergi</label>
            <textarea class="form-control" id="allergy_notes" name="allergy_notes" rows="2" placeholder="Misal: Alergi ikan tuna atau daging ayam"><?= e($data_edit['allergy_notes'] ?? '') ?></textarea>
          </div>

          <div class="mb-3">
            <label for="medical_notes" class="form-label fw-semibold">Catatan Medis / Kondisi Khusus</label>
            <textarea class="form-control" id="medical_notes" name="medical_notes" rows="2" placeholder="Riwayat vaksin, penyakit, atau sensitivitas"><?= e($data_edit['medical_notes'] ?? '') ?></textarea>
          </div>

          <div class="mb-3">
            <label for="photo" class="form-label fw-semibold">Foto Hewan (JPG/PNG/WEBP, maks 2MB)</label>
            <input type="file" class="form-control" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp">
            <?php if (!empty($data_edit['photo_url'])): ?>
              <div class="mt-2">
                <img src="<?= BASE_URL . e($data_edit['photo_url']) ?>" alt="Foto <?= e($data_edit['name']) ?>" class="pet-thumb">
                <div class="small text-muted">Foto saat ini (unggah baru untuk mengganti).</div>
              </div>
            <?php endif; ?>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
              <i class="bi bi-save me-1"></i><?= $data_edit ? 'Simpan Perubahan' : 'Tambah Hewan' ?>
            </button>
            <?php if ($data_edit): ?>
              <a href="<?= BASE_URL ?>owner/pets.php" class="btn btn-outline-secondary">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Daftar Hewan Milik Owner -->
  <div class="col-lg-8">
    <?php if (empty($daftar_hewan)): ?>
      <div class="card p-5 text-center text-muted">
        <i class="bi bi-heart display-4 mb-2"></i>
        <p class="mb-0">Anda belum mendaftarkan hewan peliharaan. Silakan isi form di samping untuk menambahkan hewan.</p>
      </div>
    <?php else: ?>
      <div class="row g-3">
        <?php foreach ($daftar_hewan as $pet): ?>
          <div class="col-md-6">
            <div class="card h-100 d-flex flex-column">
              <?php if (!empty($pet['photo_url'])): ?>
                <img src="<?= BASE_URL . e($pet['photo_url']) ?>" alt="<?= e($pet['name']) ?>" class="pet-card-img">
              <?php else: ?>
                <div class="pet-card-placeholder">
                  <i class="bi bi-image"></i>
                </div>
              <?php endif; ?>

              <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-2">
                  <div>
                    <h5 class="fw-bold mb-0"><?= e($pet['name']) ?></h5>
                    <div class="small text-muted"><?= e($pet['species']) ?><?= $pet['breed'] ? ' &bull; ' . e($pet['breed']) : '' ?></div>
                  </div>
                  <span class="badge bg-info-soft"><?= (int)$pet['age_months'] ?> bln &bull; <?= e($pet['weight_kg']) ?> kg</span>
                </div>

                <?php if (!empty($pet['allergy_notes'])): ?>
                  <div class="alert alert-danger py-2 px-3 small mb-2">
                    <strong><i class="bi bi-exclamation-triangle-fill me-1"></i>Alergi:</strong>
                    <?= e($pet['allergy_notes']) ?>
                  </div>
                <?php endif; ?>

                <?php if (!empty($pet['medical_notes'])): ?>
                  <p class="small text-muted mb-3">
                    <strong>Medis:</strong> <?= e($pet['medical_notes']) ?>
                  </p>
                <?php endif; ?>

                <div class="mt-auto d-flex flex-wrap gap-2 pt-2 border-top">
                  <a href="<?= BASE_URL ?>owner/care_instructions.php?pet_id=<?= (int)$pet['id'] ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-clipboard2-pulse me-1"></i>Instruksi
                  </a>
                  <a href="<?= BASE_URL ?>owner/pets.php?edit=<?= (int)$pet['id'] ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-pencil me-1"></i>Edit
                  </a>
                  <form method="POST" action="" class="ms-auto" onsubmit="return confirm('Hapus profil hewan <?= e($pet['name']) ?>? Instruksi perawatan dan booking terkait juga akan terhapus.');">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= (int)$pet['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
