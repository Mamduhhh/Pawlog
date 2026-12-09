<?php
$role_wajib = 'admin';
require_once __DIR__ . '/../includes/auth_check.php';

$nama_bulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];

$bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('n');
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');

if ($bulan < 1 || $bulan > 12) {
    $bulan = (int)date('n');
}
if ($tahun < 2020 || $tahun > 2100) {
    $tahun = (int)date('Y');
}

// === READ ===
// Mengambil rekap transaksi berdasarkan bulan dan tahun start_date booking (status confirmed, ongoing, completed)
$sql_rekap = "SELECT b.id, b.start_date, b.end_date, b.total_price, b.status,
                     u.name AS owner_name, p.name AS pet_name, pk.name AS package_name,
                     c.name AS caretaker_name
              FROM bookings b
              JOIN users u ON b.owner_id = u.id
              JOIN pets p ON b.pet_id = p.id
              JOIN packages pk ON b.package_id = pk.id
              LEFT JOIN users c ON b.caretaker_id = c.id
              WHERE MONTH(b.start_date) = ?
                AND YEAR(b.start_date) = ?
                AND b.status IN ('confirmed', 'ongoing', 'completed')
              ORDER BY b.start_date ASC, b.id ASC";
$stmt = mysqli_prepare($koneksi, $sql_rekap);
mysqli_stmt_bind_param($stmt, 'ii', $bulan, $tahun);
mysqli_stmt_execute($stmt);
$daftar_transaksi = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$total_pendapatan = 0;
foreach ($daftar_transaksi as $trx) {
    $total_pendapatan += (float)$trx['total_price'];
}

$tanggal_cetak = date('d') . ' ' . $nama_bulan[(int)date('n')] . ' ' . date('Y');

$judul_halaman = 'Rekap Transaksi Bulanan';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Kop Laporan Resmi (Hanya Tampil saat Print / Simpan PDF) -->
<div class="print-header">
  <div class="print-letterhead">
    <img src="<?= BASE_URL ?>assets/img/logo.png" alt="Logo PawLog" width="48" height="48" class="print-logo">
    <div class="print-letterhead-text">
      <div class="print-brand">PAWLOG</div>
      <div class="print-project-title">
        Rancang Bangun Sistem Pemantauan Perawatan Hewan Peliharaan Berbasis Web Menggunakan Log Aktivitas Terstruktur
      </div>
      <div class="print-subtitle">
        Sistem Informasi Manajemen Penitipan &amp; Pemantauan Log Aktivitas Perawatan Hewan
      </div>
    </div>
  </div>

  <div class="print-doc-title">LAPORAN REKAPITULASI TRANSAKSI BULANAN</div>

  <table class="print-meta-table">
    <tr>
      <td class="meta-label">Periode Laporan</td>
      <td class="meta-sep">:</td>
      <td class="meta-val"><strong><?= e($nama_bulan[$bulan]) ?> <?= $tahun ?></strong> (Berdasarkan Tanggal Mulai)</td>
      <td class="meta-label">Jumlah Transaksi</td>
      <td class="meta-sep">:</td>
      <td class="meta-val"><strong><?= count($daftar_transaksi) ?> Transaksi</strong></td>
    </tr>
    <tr>
      <td class="meta-label">Cakupan Status</td>
      <td class="meta-sep">:</td>
      <td class="meta-val">Terkonfirmasi, Sedang Dirawat, Selesai</td>
      <td class="meta-label">Total Pendapatan</td>
      <td class="meta-sep">:</td>
      <td class="meta-val"><strong><?= rupiah($total_pendapatan) ?></strong></td>
    </tr>
  </table>
</div>

<!-- Header & Kontrol Filter (Disembunyikan saat Print) -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3 no-print">
  <div>
    <h1 class="h3 fw-bold mb-1">Rekap Transaksi Bulanan</h1>
    <p class="text-muted mb-0">Filter berdasarkan tanggal mulai penitipan (<code>start_date</code>) untuk status terkonfirmasi, berjalan, dan selesai.</p>
  </div>
  <button type="button" onclick="window.print()" class="btn btn-dark">
    <i class="bi bi-printer me-1"></i>Cetak Laporan
  </button>
</div>

<div class="card mb-4 no-print">
  <div class="card-body">
    <form method="GET" action="" class="row g-3 align-items-end">
      <div class="col-sm-4 col-md-3">
        <label for="bulan" class="form-label fw-semibold">Bulan</label>
        <select name="bulan" id="bulan" class="form-select">
          <?php foreach ($nama_bulan as $num => $label): ?>
            <option value="<?= $num ?>" <?= $bulan === $num ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4 col-md-3">
        <label for="tahun" class="form-label fw-semibold">Tahun</label>
        <select name="tahun" id="tahun" class="form-select">
          <?php for ($y = 2024; $y <= 2028; $y++): ?>
            <option value="<?= $y ?>" <?= $tahun === $y ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-sm-4 col-md-3">
        <button type="submit" class="btn btn-primary w-100">
          <i class="bi bi-funnel me-1"></i>Tampilkan Rekap
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Kartu Ringkasan Web (Disembunyikan saat Print karena sudah masuk ke Kop Laporan) -->
<div class="row g-3 mb-4 no-print">
  <div class="col-md-6">
    <div class="card stat-card">
      <div class="card-body">
        <div class="text-muted small">Periode Laporan</div>
        <div class="fs-5 fw-bold"><?= e($nama_bulan[$bulan]) ?> <?= $tahun ?> (<?= count($daftar_transaksi) ?> transaksi)</div>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card stat-card">
      <div class="card-body">
        <div class="text-muted small">Total Pendapatan</div>
        <div class="fs-4 fw-bold text-primary"><?= rupiah($total_pendapatan) ?></div>
      </div>
    </div>
  </div>
</div>

<div class="card print-card">
  <div class="card-body p-0">
    <?php if (empty($daftar_transaksi)): ?>
      <div class="p-4 text-center text-muted print-empty">
        Tidak ada transaksi valid (confirmed/ongoing/completed) pada bulan <?= e($nama_bulan[$bulan]) ?> <?= $tahun ?>.
      </div>
    <?php else: ?>
      <div class="table-responsive print-table-wrap">
        <table class="table table-bordered table-hover align-middle mb-0 report-table">
          <thead class="table-dark">
            <tr>
              <th class="text-center" style="width: 42px;">No</th>
              <th class="text-center" style="width: 60px;">ID</th>
              <th>Owner</th>
              <th>Hewan</th>
              <th>Paket</th>
              <th>Caretaker</th>
              <th class="text-center">Periode</th>
              <th class="text-center">Status</th>
              <th class="text-end text-nowrap">Total Biaya</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftar_transaksi as $idx => $trx): ?>
              <tr>
                <td class="text-center"><?= $idx + 1 ?></td>
                <td class="text-center fw-semibold">#<?= (int)$trx['id'] ?></td>
                <td><?= e($trx['owner_name']) ?></td>
                <td><?= e($trx['pet_name']) ?></td>
                <td><?= e($trx['package_name']) ?></td>
                <td><?= e($trx['caretaker_name'] ?: '-') ?></td>
                <td class="text-center small text-nowrap"><?= e($trx['start_date']) ?><br><span class="text-muted">s/d</span> <?= e($trx['end_date']) ?></td>
                <td class="text-center"><?= badge_status($trx['status']) ?></td>
                <td class="text-end fw-semibold text-nowrap"><?= rupiah($trx['total_price']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr class="table-light fw-bold">
              <td colspan="8" class="text-end">Total Pendapatan Periode <?= e($nama_bulan[$bulan]) ?> <?= $tahun ?></td>
              <td class="text-end fs-6 text-primary text-nowrap"><?= rupiah($total_pendapatan) ?></td>
            </tr>
          </tfoot>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Blok Pengesahan / Tanda Tangan (Hanya Tampil saat Print) -->
<div class="print-signature">
  <div class="print-signature-box">
    <div>Dicetak pada: <?= e($tanggal_cetak) ?></div>
    <div class="mb-5">Mengetahui,<br><strong>Administrator PawLog</strong></div>
    <div class="print-signature-name"><?= e($_SESSION['name'] ?? 'Admin PawLog') ?></div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
