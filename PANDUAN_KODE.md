# Panduan Kode & Navigasi — PawLog
**Rancang Bangun Sistem Pemantauan Perawatan Hewan Peliharaan Berbasis Web Menggunakan Log Aktivitas Terstruktur**

Dokumen ini disusun untuk memudahkan penelusuran alur kode, struktur relasi basis data (3NF), serta lokasi tepat setiap query CRUD (`INSERT`, `SELECT`, `UPDATE`, `DELETE`) saat live demo dan tes modifikasi UAS Sistem Manajemen Basis Data.

---

## 1. Cara Instalasi Lokal (Laragon / XAMPP)
1. Letakkan folder proyek di `C:\laragon\www\pawlog\` atau `C:\xampp\htdocs\pawlog\` (pada proyek ini: `d:\laragon\www\pawlog\`).
2. Jalankan service **Apache** dan **MySQL** di Laragon/XAMPP.
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), klik tab **Import**, lalu pilih file [`database.sql`](database.sql) dan jalankan.
   - Skrip `database.sql` otomatis membuat database `db_petsitting`, 6 tabel InnoDB lengkap dengan `FOREIGN KEY`, serta data dummy siap pakai.
4. Sesuaikan `BASE_URL` di [`config/koneksi.php`](config/koneksi.php) jika perlu (default: `http://localhost/pawlog/`).
5. Akses aplikasi di browser: `http://localhost/pawlog/`.

---

## 2. Akun Login Demo
Semua akun demo menggunakan password yang sama: **`password123`**

| Role | Nama | Email | Fokus Pengujian |
|---|---|---|---|
| **Admin** | Admin PawLog | `admin@pawlog.test` | Kelola paket, akun caretaker, verifikasi/assign booking, cetak laporan bulanan |
| **Caretaker** | Budi Santoso | `budi@pawlog.test` | Lihat tugas (`Bruno` ongoing), peringatan alergi, CRUD daily care log |
| **Caretaker** | Sari Wulandari | `sari@pawlog.test` | Belum memiliki tugas awal (cocok untuk uji assign dari Admin) |
| **Owner** | Andi Pratama | `andi@pawlog.test` | Kelola hewan (`Milo`, `Bruno`), instruksi perawatan, booking, pantau timeline log |
| **Owner** | Rina Kusuma | `rina@pawlog.test` | Kelola hewan (`Luna`), batalkan/hapus booking `pending` |

---

## 3. Peta Struktur Folder & File

- **Publik & Autentikasi:**
  - [`index.php`](index.php) — Landing page + katalog paket penitipan (`READ packages`).
  - [`login.php`](login.php) — Form login + `password_verify()` + pengalihan sesuai role.
  - [`register.php`](register.php) — Pendaftaran akun Owner baru (`role` dipaksa `'owner'`).
  - [`logout.php`](logout.php) — Menghapus session dan kembali ke `login.php`.
- **Konfigurasi, Keamanan & Tampilan:**
  - [`config/koneksi.php`](config/koneksi.php) — Koneksi MySQLi, `BASE_URL`, helper sanitasi `e()`, `upload_foto()`, `hapus_foto()`, `rupiah()`, flash message, badge status.
  - [`includes/auth_check.php`](includes/auth_check.php) — Validasi login + cek `$role_wajib` di setiap halaman terproteksi.
  - [`includes/header.php`](includes/header.php), [`includes/navbar.php`](includes/navbar.php), [`includes/footer.php`](includes/footer.php) — Template layout Bootstrap 5 & menu dinamis per role.
  - [`assets/css/style.css`](assets/css/style.css) — Tema warna `#0D1B2A`, `#1B263B`, `#415A77`, `#778DA9`, `#E0E1DD` + `@media print`.
- **Modul Admin (`admin/`):**
  - [`admin/dashboard.php`](admin/dashboard.php) — Kartu statistik & 5 booking terbaru.
  - [`admin/packages.php`](admin/packages.php) — CRUD penuh tabel `packages`.
  - [`admin/caretakers.php`](admin/caretakers.php) — CRUD penuh user dengan `role = 'caretaker'`.
  - [`admin/bookings.php`](admin/bookings.php) — Daftar booking (`JOIN` 4 tabel), ubah status, tugaskan `caretaker_id`, hapus booking.
  - [`admin/report.php`](admin/report.php) — Filter rekap bulanan berdasarkan `bookings.start_date` + kop laporan cetak.
- **Modul Owner (`owner/`):**
  - [`owner/dashboard.php`](owner/dashboard.php) — Ringkasan hewan, booking aktif, & 5 log terbaru.
  - [`owner/pets.php`](owner/pets.php) — CRUD profil hewan + upload foto ke `uploads/pets/`.
  - [`owner/care_instructions.php`](owner/care_instructions.php) — CRUD instruksi perawatan per hewan milik owner.
  - [`owner/bookings.php`](owner/bookings.php) — Ajukan booking (total dihitung di backend), riwayat, batalkan/hapus saat `pending`.
  - [`owner/view_logs.php`](owner/view_logs.php) — Timeline kronologis terbaru-ke-terlama log aktivitas harian per booking.
- **Modul Caretaker (`caretaker/`):**
  - [`caretaker/dashboard.php`](caretaker/dashboard.php) — Daftar hewan tugasnya yang berstatus `confirmed`/`ongoing`.
  - [`caretaker/pet_detail.php`](caretaker/pet_detail.php) — Peringatan alergi mencolok (`alert-danger`), catatan medis, dan daftar `care_instructions`.
  - [`caretaker/care_logs.php`](caretaker/care_logs.php) — CRUD `daily_care_logs` + upload foto bukti ke `uploads/logs/`.

---

## 4. Peta Lokasi Query CRUD per Tabel

Setiap file CRUD memiliki blok proses `POST` di bagian atas (sebelum HTML) dengan komentar standar `// === CREATE ===`, `// === READ ===`, `// === UPDATE ===`, dan `// === DELETE ===`.

| Tabel | `INSERT` (CREATE) | `SELECT` (READ) | `UPDATE` | `DELETE` |
|---|---|---|---|---|
| **`users`** | `register.php`, `admin/caretakers.php` | `login.php`, `register.php`, `admin/dashboard.php`, `admin/caretakers.php`, `admin/bookings.php` | `admin/caretakers.php` | `admin/caretakers.php` |
| **`packages`** | `admin/packages.php` | `index.php`, `admin/packages.php`, `owner/bookings.php` | `admin/packages.php` | `admin/packages.php` *(RESTRICT)* |
| **`pets`** | `owner/pets.php` | `owner/dashboard.php`, `owner/pets.php`, `owner/care_instructions.php`, `owner/bookings.php`, `caretaker/dashboard.php`, `caretaker/pet_detail.php` | `owner/pets.php` | `owner/pets.php` *(CASCADE)* |
| **`care_instructions`** | `owner/care_instructions.php` | `owner/care_instructions.php`, `caretaker/pet_detail.php` | `owner/care_instructions.php` | `owner/care_instructions.php` |
| **`bookings`** | `owner/bookings.php` | `admin/dashboard.php`, `admin/bookings.php`, `admin/report.php`, `owner/dashboard.php`, `owner/bookings.php`, `owner/view_logs.php`, `caretaker/dashboard.php`, `caretaker/pet_detail.php`, `caretaker/care_logs.php` | `admin/bookings.php` *(status & caretaker)*, `admin/packages.php` *(sinkron harga saat pending)*, `owner/bookings.php` *(batalkan saat pending)* | `admin/bookings.php`, `owner/bookings.php` *(hapus saat pending)* |
| **`daily_care_logs`** | `caretaker/care_logs.php` | `owner/dashboard.php`, `owner/view_logs.php`, `caretaker/care_logs.php` | `caretaker/care_logs.php` | `caretaker/care_logs.php` |

---

## 5. Penjelasan Relasi Foreign Key & Normalisasi (3NF)

1. **`pets.owner_id -> users.id (ON DELETE CASCADE)`**: Jika akun owner dihapus, seluruh data hewan miliknya otomatis ikut terhapus.
2. **`care_instructions.pet_id -> pets.id (ON DELETE CASCADE)`**: Instruksi perawatan bergantung penuh pada keberadaan hewan; jika hewan dihapus, instruksinya ikut terhapus.
3. **`bookings.package_id -> packages.id (ON DELETE RESTRICT)`**: Paket yang sudah pernah dipakai di transaksi booking **tidak dapat dihapus** oleh Admin agar riwayat transaksi tidak kehilangan referensi paket. Di `admin/packages.php`, pelanggaran constraint ini ditangkap lewat `try/catch (mysqli_sql_exception)` dan menampilkan alert peringatan.
4. **`bookings.caretaker_id -> users.id (ON DELETE SET NULL)`**: Jika akun caretaker dihapus oleh Admin, riwayat booking tidak ikut hilang melainkan kolom `caretaker_id` otomatis berubah menjadi `NULL` (belum ditugaskan).
5. **`daily_care_logs.booking_id -> bookings.id (ON DELETE CASCADE)`** & **`daily_care_logs.caretaker_id -> users.id (ON DELETE CASCADE)`**: Log harian terkait erat dengan transaksi booking dan petugas yang mencatatnya.
6. **Catatan `bookings.owner_id`**: Kolom `owner_id` pada tabel `bookings` dipertahankan sesuai spesifikasi skema 6 tabel agar query riwayat transaksi per pemilik dapat dilakukan secara langsung dan cepat di sisi Owner maupun Admin.

---

## 6. Contoh Skenario Uji Saat Demo / Modifikasi CRUD

- **Tambah & Validasi Kolom Baru (misal di `packages` atau `pets`)**:
  1. Tambahkan kolom di SQL / phpMyAdmin.
  2. Tambahkan `<input>` di form HTML file modul terkait (misal `owner/pets.php`).
  3. Tambahkan variabel `$_POST[...]` serta tipe & parameter pada `mysqli_stmt_bind_param(...)` di blok `// === CREATE ===` dan `// === UPDATE ===`.
- **Uji Integritas `ON DELETE RESTRICT`**: Login sebagai Admin (`admin@pawlog.test`), buka **Paket**, lalu coba hapus paket *Basic Care* / *Premium Care* / *VIP Full Care* yang sedang dipakai booking → sistem akan menolak dengan alert ramah dari `try/catch`.
- **Uji Alur Lengkap End-to-End**:
  1. Login Owner (`rina@pawlog.test`) → lihat booking `#3` untuk *Luna* masih `pending`.
  2. Login Admin (`admin@pawlog.test`) → buka **Booking**, ubah status booking `#3` menjadi `ongoing` dan tugaskan ke *Sari Wulandari*.
  3. Login Caretaker (`sari@pawlog.test`) → buka **Tugas Saya** (*Luna* muncul) → lihat **Detail & Instruksi** → catat log harian + unggah foto bukti di **Log Perawatan**.
  4. Login kembali sebagai Owner (`rina@pawlog.test`) → buka **Pantau Log** untuk melihat timeline dan foto bukti secara langsung.
  5. Login Admin → buka **Laporan** → pilih bulan **Desember 2026** (atau **November 2026**) → klik **Cetak Laporan**.
