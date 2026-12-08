<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
$role_login    = $_SESSION['role'] ?? null;
$nama_login    = $_SESSION['name'] ?? null;

$home_url = BASE_URL . ($role_login ? $role_login . '/dashboard.php' : 'index.php');
?>
<nav class="navbar navbar-expand-lg navbar-dark navbar-pawlog shadow-sm no-print">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= $home_url ?>">
      <img src="<?= BASE_URL ?>assets/img/logo-white.png" alt="Logo PawLog" width="26" height="26" class="brand-logo-nav">
      <span>PawLog</span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPawlog" aria-controls="navbarPawlog" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarPawlog">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-lg-1">
        <?php if ($role_login === 'admin'): ?>
          <li class="nav-item">
            <a class="nav-link <?= $halaman_aktif === 'dashboard.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/dashboard.php">
              <i class="bi bi-speedometer2 me-1"></i>Dashboard
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halaman_aktif === 'packages.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/packages.php">
              <i class="bi bi-box-seam me-1"></i>Paket
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halaman_aktif === 'caretakers.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/caretakers.php">
              <i class="bi bi-person-badge me-1"></i>Caretaker
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halaman_aktif === 'bookings.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/bookings.php">
              <i class="bi bi-calendar-check me-1"></i>Booking
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halaman_aktif === 'report.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/report.php">
              <i class="bi bi-file-earmark-bar-graph me-1"></i>Laporan
            </a>
          </li>

        <?php elseif ($role_login === 'caretaker'): ?>
          <li class="nav-item">
            <a class="nav-link <?= $halaman_aktif === 'dashboard.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>caretaker/dashboard.php">
              <i class="bi bi-speedometer2 me-1"></i>Tugas Saya
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halaman_aktif === 'care_logs.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>caretaker/care_logs.php">
              <i class="bi bi-journal-plus me-1"></i>Log Perawatan
            </a>
          </li>

        <?php elseif ($role_login === 'owner'): ?>
          <li class="nav-item">
            <a class="nav-link <?= $halaman_aktif === 'dashboard.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>owner/dashboard.php">
              <i class="bi bi-speedometer2 me-1"></i>Dashboard
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halaman_aktif === 'pets.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>owner/pets.php">
              <i class="bi bi-heart me-1"></i>Hewan Saya
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halaman_aktif === 'care_instructions.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>owner/care_instructions.php">
              <i class="bi bi-clipboard2-pulse me-1"></i>Instruksi Perawatan
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halaman_aktif === 'bookings.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>owner/bookings.php">
              <i class="bi bi-calendar2-plus me-1"></i>Booking
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halaman_aktif === 'view_logs.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>owner/view_logs.php">
              <i class="bi bi-clock-history me-1"></i>Pantau Log
            </a>
          </li>

        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link <?= $halaman_aktif === 'index.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>index.php">
              <i class="bi bi-house me-1"></i>Beranda
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="<?= BASE_URL ?>index.php#katalog-paket">
              <i class="bi bi-box-seam me-1"></i>Paket Penitipan
            </a>
          </li>
        <?php endif; ?>
      </ul>

      <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
        <?php if ($role_login): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 text-white" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-person-circle"></i>
              <span><?= e($nama_login) ?></span>
              <span class="badge badge-muted text-uppercase"><?= e($role_login) ?></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
              <li>
                <a class="dropdown-item" href="<?= BASE_URL . e($role_login) ?>/dashboard.php">
                  <i class="bi bi-speedometer2 me-2"></i>Dashboard
                </a>
              </li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <a class="dropdown-item text-danger" href="<?= BASE_URL ?>logout.php">
                  <i class="bi bi-box-arrow-right me-2"></i>Logout
                </a>
              </li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link <?= $halaman_aktif === 'login.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>login.php">
              <i class="bi bi-box-arrow-in-right me-1"></i>Login
            </a>
          </li>
          <li class="nav-item">
            <a class="btn btn-sm btn-primary px-3" href="<?= BASE_URL ?>register.php">
              <i class="bi bi-person-plus me-1"></i>Daftar Owner
            </a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
