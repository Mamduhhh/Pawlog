# PawLog — Sistem Pemantauan Perawatan Hewan Peliharaan Berbasis Web

**Rancang Bangun Sistem Pemantauan Perawatan Hewan Peliharaan Berbasis Web Menggunakan Log Aktivitas Terstruktur**

**PawLog** adalah aplikasi web manajemen penitipan dan pemantauan perawatan hewan peliharaan (*pet sitting & care monitoring*) yang dirancang untuk menjembatani komunikasi secara transparan antara **Pemilik Hewan (Owner)**, **Pengelola Penitipan (Admin)**, dan **Petugas Perawatan (Caretaker)**. Setiap aktivitas perawatan harian tercatat secara terstruktur berdasarkan waktu, kategori kegiatan, deskripsi kondisi hewan, hingga dokumentasi foto bukti.

---

## Daftar Isi
1. [Fitur Utama & Teknologi](#fitur-utama--teknologi)
2. [Prasyarat Sistem](#prasyarat-sistem)
3. [Panduan Cloning & Instalasi Lengkap](#panduan-cloning--instalasi-lengkap)
4. [Akun Demo Siap Pakai](#akun-demo-siap-pakai)
5. [Alur Penggunaan Website (End-to-End)](#alur-penggunaan-website-end-to-end)
6. [Skenario Simulasi Demo Cepat](#skenario-simulasi-demo-cepat)
7. [Struktur Folder & Database](#struktur-folder--database)
8. [Troubleshooting (Kendala Umum)](#troubleshooting-kendala-umum)

---

## Fitur Utama & Teknologi

### Fitur Unggulan
- **Manajemen Multi-Role Terproteksi:** Pemisahan hak akses dan antarmuka secara tegas untuk **Admin**, **Caretaker**, dan **Owner**.
- **Peringatan Alergi & Instruksi Perawatan Khusus:** Catatan alergi makanan, riwayat medis, jadwal makan, takaran porsi, dan dosis obat ditampilkan secara mencolok kepada Caretaker untuk mencegah kesalahan penanganan.
- **Log Aktivitas Harian Terstruktur (*Daily Care Log*):** Pencatatan kronologis aktivitas (*Pemberian Makan, Jalan & Olahraga, Pemberian Obat, Grooming, Cek Kesehatan, Lainnya*) disertai unggah foto bukti perawatan.
- **Kalkulasi Biaya Booking Otomatis di Backend:** Perhitungan total harga penitipan (`selisih hari minimal 1 hari × harga paket per hari`) diproses langsung di sisi server agar akurat dan aman dari manipulasi form.
- **Rekap & Cetak Laporan Bulanan:** Filter pendapatan bulanan dilengkapi tata letak khusus cetak (`@media print`) untuk dicetak langsung atau disimpan sebagai PDF.

### Tech Stack
- **Backend:** PHP Native Prosedural (PHP 8.x) dengan **MySQLi Prepared Statements**
- **Database:** MySQL / MariaDB (`Engine InnoDB`, Normalisasi **3NF**, `FOREIGN KEY` fisik)
- **Frontend:** HTML5, CSS3 Custom Theme, **Bootstrap 5.3** & **Bootstrap Icons** (via CDN), Google Fonts (*Plus Jakarta Sans*)
- **Local Environment:** Kompatibel penuh dengan **Laragon** dan **XAMPP**

---

## Prasyarat Sistem

Sebelum melakukan *cloning* dan menjalankan proyek ini di komputer lokal, pastikan Anda telah memasang:
1. **Laragon** *(disarankan)* atau **XAMPP** dengan:
   - **PHP >= 8.0** (ekstensi standar `mysqli` dan `gd` aktif)
   - **MySQL >= 5.7 / 8.0** atau **MariaDB >= 10.4**
   - **Apache Web Server** & **phpMyAdmin**
2. **Git** (untuk melakukan `git clone`, atau alternatifnya unduh ZIP dari GitHub)
3. **Web Browser** modern (Google Chrome, Microsoft Edge, Mozilla Firefox) dan koneksi internet aktif untuk memuat CDN Bootstrap 5 & Google Fonts.

---

## Panduan Cloning & Instalasi Lengkap

Ikuti 6 langkah berikut secara berurutan agar aplikasi berjalan tanpa kendala path maupun koneksi database:

### Langkah 1 — Clone Repository ke Direktori Web Server

> **Penting:** Sertakan argumen `pawlog` (huruf kecil semua) di akhir perintah `git clone` agar nama folder lokal sesuai dengan konfigurasi `BASE_URL` (`http://localhost/pawlog/`).

#### Opsi A: Pengguna Laragon
Buka Terminal / PowerShell / Git Bash, masuk ke folder `www` Laragon Anda (misalnya `C:\laragon\www` atau `D:\laragon\www`), lalu jalankan:
```bash
cd C:\laragon\www
git clone https://github.com/Mamduhhh/Pawlog.git pawlog
```

#### Opsi B: Pengguna XAMPP
Buka Terminal / Command Prompt / Git Bash, masuk ke folder `htdocs` XAMPP Anda, lalu jalankan:
```bash
cd C:\xampp\htdocs
git clone https://github.com/Mamduhhh/Pawlog.git pawlog
```

#### Opsi C: Download ZIP (Tanpa Git)
1. Buka halaman repository `https://github.com/Mamduhhh/Pawlog`, klik tombol hijau **Code** → **Download ZIP**.
2. Ekstrak file ZIP ke dalam folder `www` (Laragon) atau `htdocs` (XAMPP).
3. **Ubah nama folder hasil ekstrak** dari `Pawlog-main` menjadi **`pawlog`** *(pastikan tidak ada folder ganda seperti `pawlog/Pawlog-main`)*.

---

### Langkah 2 — Jalankan Apache dan MySQL
- **Laragon:** Buka aplikasi Laragon, lalu klik tombol **Start All**.
- **XAMPP:** Buka XAMPP Control Panel, lalu klik tombol **Start** pada baris **Apache** dan **MySQL** hingga keduanya berwarna hijau.

---

### Langkah 3 — Import Database (`database.sql`)

Skrip [`database.sql`](database.sql) sudah dilengkapi perintah `CREATE DATABASE IF NOT EXISTS db_petsitting;` dan `USE db_petsitting;`, sehingga Anda **tidak perlu membuat nama database secara manual**.

#### Cara 1: Melalui phpMyAdmin (Disarankan)
1. Buka browser dan akses `http://localhost/phpmyadmin`.
2. Langsung klik tab **Import** pada menu bagian atas beranda phpMyAdmin.
3. Klik **Choose File** / **Pilih File**, lalu arahkan ke file `pawlog/database.sql`.
4. Gulir ke bawah dan klik tombol **Import** (atau **Go** / **Kirim**).
5. Pastikan muncul pesan sukses dan database **`db_petsitting`** beserta **6 tabel** telah terbentuk di panel kiri.

#### Cara 2: Melalui Terminal / CLI MySQL
Jika `mysql` sudah terdaftar di `PATH` terminal Anda:
```bash
cd pawlog
mysql -u root < database.sql
```

---

### Langkah 4 — Periksa Konfigurasi `config/koneksi.php`

Buka file [`config/koneksi.php`](config/koneksi.php) dan pastikan pengaturannya sesuai dengan server lokal Anda. Pengaturan bawaan sudah langsung cocok untuk instalasi standar Laragon & XAMPP:

```php
define('BASE_URL', 'http://localhost/pawlog/');

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'db_petsitting';
```

**Kapan pengaturan ini perlu diubah?**
- Jika Anda mengakses aplikasi menggunakan fitur *Pretty URL / Virtual Host* Laragon (`http://pawlog.test/`), ubah `BASE_URL` menjadi `'http://pawlog.test/'`.
- Jika Apache berjalan di port khusus (misal `8080`), ubah `BASE_URL` menjadi `'http://localhost:8080/pawlog/'`.
- Jika MySQL Anda menggunakan password untuk user `root`, isikan password tersebut pada variabel `$db_pass`.

---

### Langkah 5 — Pastikan Folder Upload Tersedia
Folder penyimpanan foto sudah disiapkan otomatis di dalam repository:
- `uploads/pets/` — menyimpan foto profil hewan peliharaan
- `uploads/logs/` — menyimpan foto bukti aktivitas perawatan harian

*(Khusus pengguna Linux / macOS: pastikan folder `uploads/` memiliki izin tulis dengan menjalankan `chmod -R 755 uploads`).*

---

### Langkah 6 — Akses Aplikasi di Browser
Buka browser dan kunjungi:
```text
http://localhost/pawlog/
```

---

## Akun Demo Siap Pakai

Setelah mengimpor `database.sql`, Anda dapat langsung mencoba seluruh fitur untuk ketiga role menggunakan akun berikut.  
**Password untuk semua akun demo:** `password123`

| Role | Nama Pengguna | Email Login | Data Dummy Awal |
|---|---|---|---|
| **Admin** | Admin PawLog | `admin@pawlog.test` | Akses penuh manajemen paket, caretaker, semua booking, & laporan bulanan |
| **Caretaker** | Budi Santoso | `budi@pawlog.test` | Menangani booking `#2` (**Bruno** — *ongoing*, memiliki 4 log aktivitas) & `#1` (*completed*) |
| **Caretaker** | Sari Wulandari | `sari@pawlog.test` | Belum memiliki tugas aktif (siap diuji untuk penugasan baru dari Admin) |
| **Owner** | Andi Pratama | `andi@pawlog.test` | Memiliki 2 hewan (**Milo** & **Bruno**), instruksi perawatan, serta booking `#1` & `#2` |
| **Owner** | Rina Kusuma | `rina@pawlog.test` | Memiliki 1 hewan (**Luna**) dan booking `#3` berstatus *pending* |

---

## Alur Penggunaan Website (End-to-End)

### Gambaran Alur Sistem Antar Role

```mermaid
flowchart LR
    A["1. Owner: Daftar, Tambah Hewan & Instruksi"] --> B["2. Owner: Ajukan Booking (Pending)"]
    B --> C["3. Admin: Verifikasi & Tugaskan Caretaker"]
    C --> D["4. Caretaker: Cek Alergi & Instruksi"]
    D --> E["5. Caretaker: Catat Log Harian + Foto"]
    E --> F["6. Owner Pantau Timeline & Admin Cetak Laporan"]
```

---

### 1. Halaman Publik (Tanpa Login)
1. **Beranda (`index.php`):** Pengunjung dapat membaca informasi layanan PawLog dan melihat **Katalog Paket Penitipan** beserta tarif per hari yang diambil langsung dari database.
2. **Pendaftaran Pemilik Hewan (`register.php`):** Calon pelanggan dapat klik **Daftar Owner**, mengisi nama lengkap, email, nomor telepon/WhatsApp, dan password (minimal 6 karakter). Setiap pendaftaran publik otomatis tercatat sebagai role `owner`.
3. **Halaman Login (`login.php`):** Pengguna memasukkan email dan password, lalu sistem mengarahkan otomatis ke dashboard sesuai role masing-masing (`admin/`, `caretaker/`, atau `owner/`).

---

### 2. Alur Penggunaan Role Owner (Pemilik Hewan)
1. **Dashboard Owner (`owner/dashboard.php`):**
   - Melihat ringkasan jumlah hewan terdaftar, jumlah booking aktif/menunggu, total riwayat booking, serta cuplikan 5 log perawatan terbaru dari petugas.
2. **Kelola Profil Hewan (`owner/pets.php`):**
   - Klik menu **Hewan Saya** untuk mendaftarkan hewan peliharaan baru (nama, spesies, ras, usia dalam bulan, berat dalam kg, serta unggah foto profil maks. 2 MB).
   - Isi **Catatan Alergi** (misal: *alergi ikan tuna / daging ayam*) dan **Catatan Medis** secara jelas. Data ini akan dimunculkan sebagai peringatan merah bagi Caretaker.
   - Owner juga dapat mengedit biodata/foto hewan atau menghapus data hewan.
3. **Kelola Instruksi Perawatan (`owner/care_instructions.php`):**
   - Klik menu **Instruksi Perawatan** untuk menyusun panduan harian per hewan: **Jadwal Makan**, **Takaran Porsi**, **Catatan Obat/Suplemen**, dan **Catatan Khusus**.
   - Satu hewan dapat memiliki lebih dari satu instruksi (misalnya instruksi makan utama dan instruksi snack/obat sore), serta dapat difilter per hewan.
4. **Ajukan & Kelola Booking (`owner/bookings.php`):**
   - Klik menu **Booking**, pilih hewan, pilih paket layanan, tentukan **Tanggal Mulai** dan **Tanggal Selesai**, serta isi catatan tambahan bila perlu.
   - Sistem otomatis menghitung total tagihan di backend berdasarkan durasi menginap (minimal 1 hari) dikalikan harga paket per hari, dengan status awal **`pending`**.
   - Selama status booking masih **`pending`**, Owner dapat menekan tombol **Batalkan** (mengubah status ke `cancelled`) atau **Hapus** (menghapus baris pengajuan). Setelah dikonfirmasi Admin, tombol batal/hapus otomatis terkunci.
5. **Pantau Timeline Log Harian (`owner/view_logs.php`):**
   - Klik menu **Pantau Log**, lalu pilih nomor booking pada dropdown di kanan atas.
   - Halaman menampilkan informasi paket, periode, nama Caretaker, serta **Timeline Kronologis** (dari aktivitas terbaru ke terlama) lengkap dengan jenis kegiatan, tanggal, jam WIB, deskripsi kondisi hewan, dan foto bukti (klik gambar untuk membuka ukuran penuh di tab baru).

---

### 3. Alur Penggunaan Role Admin (Pengelola Penitipan)
1. **Dashboard Admin (`admin/dashboard.php`):**
   - Memantau 4 indikator utama: **Total Owner**, **Total Caretaker**, **Booking Aktif** (`confirmed` & `ongoing`), dan **Total Pendapatan** (`confirmed`, `ongoing`, `completed`), beserta tabel 5 transaksi booking terbaru.
2. **Kelola Paket Penitipan (`admin/packages.php`):**
   - Menambah paket layanan baru, mengedit nama/deskripsi/harga harian paket, atau menghapus paket.
   - Jika Admin mencoba menghapus paket yang sudah dipakai pada data booking, database menerapkan proteksi **`ON DELETE RESTRICT`** dan aplikasi menampilkan pesan peringatan yang aman tanpa merusak halaman.
3. **Kelola Akun Caretaker (`admin/caretakers.php`):**
   - Karena pendaftaran publik khusus untuk Owner, pembuatan akun petugas dilakukan oleh Admin di menu **Caretaker**.
   - Admin dapat menambah akun Caretaker baru, melihat jumlah beban tugas aktif tiap petugas, mengedit profil/mengganti password (kosongkan kolom password saat edit jika tidak ingin mengubah password), atau menghapus akun Caretaker.
4. **Verifikasi Booking & Penugasan Caretaker (`admin/bookings.php`):**
   - Melihat seluruh transaksi booking (dapat difilter per status: `pending`, `confirmed`, `ongoing`, `completed`, `cancelled`).
   - Pada setiap baris booking, Admin memilih **Status** baru dan memilih **Caretaker** yang ditugaskan melalui dropdown inline, lalu klik **Simpan**.
   - Admin juga memiliki wewenang menghapus transaksi booking bila diperlukan.
5. **Rekap & Cetak Laporan Bulanan (`admin/report.php`):**
   - Memilih filter **Bulan** dan **Tahun** (berdasarkan tanggal mulai penitipan / `start_date`), lalu klik **Tampilkan Rekap**.
   - Sistem menyajikan ringkasan jumlah transaksi, rincian tabel transaksi valid (`confirmed`, `ongoing`, `completed`), dan total pendapatan periode tersebut.
   - Klik tombol **Cetak Laporan** untuk memanggil dialog cetak browser (`window.print()`) dengan kop resmi proyek dan tampilan bersih tanpa navbar/tombol filter (siap dicetak ke kertas atau *Save as PDF*).

---

### 4. Alur Penggunaan Role Caretaker (Petugas Perawatan)
1. **Daftar Tugas Saya (`caretaker/dashboard.php`):**
   - Caretaker hanya melihat daftar hewan dari booking yang **ditugaskan kepadanya** dan sedang berstatus **`confirmed`** atau **`ongoing`**.
   - Setiap kartu menampilkan foto hewan, paket, periode penitipan, kontak Owner, serta cuplikan **Peringatan Alergi**.
2. **Detail Hewan & Instruksi Perawatan (`caretaker/pet_detail.php`):**
   - Klik **Detail & Instruksi** pada kartu hewan untuk memeriksa informasi lengkap sebelum merawat hewan.
   - Bagian atas halaman menampilkan **kotak peringatan alergi berwarna merah mencolok** dan kotak kuning untuk catatan medis, diikuti seluruh daftar instruksi makan/obat yang ditulis oleh Owner.
3. **Pencatatan Daily Care Log (`caretaker/care_logs.php`):**
   - Klik **Tulis Log** atau menu **Log Perawatan**.
   - Pilih booking hewan yang sedang dirawat, isi tanggal & jam pelaksanaan, pilih kategori aktivitas (*Pemberian Makan, Jalan & Olahraga, Pemberian Obat, Grooming / Kebersihan, Cek Kesehatan, Aktivitas Lainnya*), tulis deskripsi detail, dan unggah **Foto Bukti** (JPG/JPEG/PNG/WEBP, maks. 2 MB).
   - Setelah disimpan, log langsung muncul di daftar riwayat Caretaker dan seketika dapat dipantau oleh Owner di halaman **Pantau Log**. Caretaker juga dapat mengedit atau menghapus log miliknya sendiri.

---

## Skenario Simulasi Demo Cepat

Gunakan alur 5 langkah ini saat ingin mendemokan siklus hidup aplikasi secara utuh menggunakan data dummy bawaan:

1. **Cek Pengajuan Owner:** Login sebagai Owner Rina (`rina@pawlog.test` / `password123`) → buka menu **Booking** → terlihat Booking `#3` untuk kucing **Luna** masih berstatus *Menunggu Konfirmasi* (`pending`) dan belum memiliki Caretaker. Logout.
2. **Konfirmasi & Assign oleh Admin:** Login sebagai Admin (`admin@pawlog.test` / `password123`) → buka menu **Booking** → pada baris `#3` (Luna), ubah status menjadi **`ongoing`**, pilih Caretaker **`Sari Wulandari`**, lalu klik **Simpan**. Logout.
3. **Caretaker Merawat & Mencatat Log:** Login sebagai Caretaker Sari (`sari@pawlog.test` / `password123`) → di **Tugas Saya**, kartu **Luna** kini muncul → klik **Detail & Instruksi** untuk mengecek jadwal makan & catatan khusus → klik **Catat Log Aktivitas**, isi aktivitas *Pemberian Makan* beserta foto bukti, lalu klik **Simpan Log**. Logout.
4. **Owner Memantau Hasil Perawatan:** Login kembali sebagai Owner Rina (`rina@pawlog.test` / `password123`) → buka menu **Pantau Log** → log aktivitas dan foto bukti yang baru saja diunggah Sari langsung tampil rapi pada timeline kronologis. Logout.
5. **Admin Mencetak Rekap Pendapatan:** Login sebagai Admin (`admin@pawlog.test` / `password123`) → buka menu **Laporan** → pilih periode **Desember 2026** → Booking `#3` kini otomatis masuk ke dalam perhitungan total pendapatan bulanan → klik **Cetak Laporan**.

---

## Struktur Folder & Database

```text
pawlog/
├── admin/                  # Modul khusus role Admin
│   ├── bookings.php        # Verifikasi status booking & penugasan caretaker
│   ├── caretakers.php      # CRUD akun petugas perawatan (caretaker)
│   ├── dashboard.php       # Statistik operasional & 5 booking terbaru
│   ├── packages.php        # CRUD katalog paket penitipan
│   └── report.php          # Rekap pendapatan bulanan & fitur cetak laporan
├── assets/
│   ├── css/style.css       # Tema warna kustom Bootstrap 5, timeline, & @media print
│   └── img/                # Ikon logo resmi PawLog (logo.png & logo-white.png)
├── caretaker/              # Modul khusus role Caretaker
│   ├── care_logs.php       # CRUD log aktivitas harian + upload foto bukti
│   ├── dashboard.php       # Kartu daftar hewan yang ditugaskan (confirmed/ongoing)
│   └── pet_detail.php      # Peringatan alergi mencolok, medis, & instruksi perawatan
├── config/
│   └── koneksi.php         # Koneksi MySQLi, BASE_URL, & kumpulan fungsi helper
├── includes/               # Komponen layout & proteksi sesi
│   ├── auth_check.php      # Middleware cek login & validasi role halaman
│   ├── footer.php          # Footer & bundle JS Bootstrap 5
│   ├── header.php          # Tag head, Google Fonts, CSS, & pemanggil flash alert
│   └── navbar.php          # Navigasi dinamis menyesuaikan role pengguna
├── owner/                  # Modul khusus role Owner
│   ├── bookings.php        # Pengajuan booking otomatis, riwayat, batal/hapus pending
│   ├── care_instructions.php # CRUD instruksi makan, obat, & catatan khusus hewan
│   ├── dashboard.php       # Ringkasan hewan, booking aktif, & log terbaru
│   ├── pets.php            # CRUD profil hewan + upload foto ke uploads/pets/
│   └── view_logs.php       # Timeline kronologis pemantauan log aktivitas harian
├── uploads/                # Direktori penyimpanan file gambar unggahan
│   ├── logs/.gitkeep       # Penyimpanan foto bukti log perawatan
│   └── pets/.gitkeep       # Penyimpanan foto profil hewan peliharaan
├── database.sql            # Skrip SQL pembuatan DB db_petsitting, 6 tabel 3NF, & dummy data
├── index.php               # Landing page publik & katalog paket penitipan
├── login.php               # Autentikasi pengguna multi-role
├── logout.php              # Penghapusan sesi login
├── register.php            # Registrasi akun baru khusus Owner
├── PANDUAN_KODE.md         # Peta lokasi query CRUD & penjelasan relasi Foreign Key
└── README.md               # Dokumentasi utama instalasi & alur penggunaan
```

### Ringkasan 6 Tabel Database (`db_petsitting`)
1. **`users`** — Menyimpan data akun pengguna (`admin`, `caretaker`, `owner`).
2. **`pets`** — Profil hewan peliharaan, foto, alergi, dan catatan medis (`owner_id` → `users.id` `ON DELETE CASCADE`).
3. **`care_instructions`** — Panduan jadwal makan, porsi, obat, dan catatan khusus per hewan (`pet_id` → `pets.id` `ON DELETE CASCADE`).
4. **`packages`** — Master katalog layanan paket penitipan dan harga per hari.
5. **`bookings`** — Transaksi pemesanan penitipan yang menghubungkan Owner, Hewan, Paket (`ON DELETE RESTRICT`), dan Caretaker (`ON DELETE SET NULL`).
6. **`daily_care_logs`** — Log aktivitas perawatan harian terstruktur beserta foto bukti (`booking_id` → `bookings.id` `ON DELETE CASCADE`).

> Untuk pemetaan baris kode lokasi query `INSERT`, `SELECT`, `UPDATE`, dan `DELETE` pada setiap tabel, silakan baca dokumen [`PANDUAN_KODE.md`](PANDUAN_KODE.md).

---

## Troubleshooting (Kendala Umum)

| Kendala / Pesan Error | Penyebab | Solusi |
|---|---|---|
| **"Koneksi database gagal..."** | Service MySQL belum berjalan atau `database.sql` belum di-import. | Nyalakan MySQL di Laragon/XAMPP dan import `database.sql` lewat phpMyAdmin sehingga database `db_petsitting` tersedia. |
| **Tampilan tanpa CSS / Error `404 Not Found` saat pindah halaman** | Nama folder proyek di dalam `www/` atau `htdocs/` bukan `pawlog` (misalnya masih `Pawlog-main`) atau memakai port khusus. | Ubah nama folder menjadi `pawlog`, atau sesuaikan konstanta `BASE_URL` di `config/koneksi.php` dengan URL browser Anda. |
| **Gagal mengunggah foto hewan / foto bukti log** | Ukuran gambar lebih dari 2 MB atau format file bukan JPG, JPEG, PNG, atau WEBP. | Gunakan gambar berukuran maksimal 2 MB dengan ekstensi `.jpg`, `.jpeg`, `.png`, atau `.webp`. |
| **Paket tidak bisa dihapus oleh Admin** | Paket tersebut sedang digunakan oleh data transaksi di tabel `bookings`. | Ini adalah perilaku normal proteksi integritas data (`FOREIGN KEY ON DELETE RESTRICT`). Buat paket baru terlebih dahulu jika ingin menguji fitur hapus paket. |
| **Ikon atau gaya Bootstrap tidak muncul** | Komputer tidak terhubung ke internet saat membuka halaman lokal. | Hubungkan komputer ke internet agar browser dapat memuat Bootstrap 5, Bootstrap Icons, dan Google Fonts dari CDN. |
