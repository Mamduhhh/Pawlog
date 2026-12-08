<?php
/**
 * Penjaga Autentikasi & Otorisasi Role
 * Set variabel $role_wajib sebelum memanggil file ini ('admin', 'caretaker', atau 'owner').
 */
require_once __DIR__ . '/../config/koneksi.php';

if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
    set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
    redirect('login.php');
}

if (isset($role_wajib) && $_SESSION['role'] !== $role_wajib) {
    set_flash('danger', 'Anda tidak memiliki hak akses ke halaman tersebut.');
    redirect($_SESSION['role'] . '/dashboard.php');
}
