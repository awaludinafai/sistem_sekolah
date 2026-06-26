<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru', 'siswa', 'orang_tua', 'bendahara']);

if ($_SESSION['role'] == 'siswa' || $_SESSION['role'] == 'orang_tua') {
    // Cari id siswa
    $stmt = $koneksi->prepare("SELECT id FROM siswa WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    if ($res) {
        header("Location: siswa_profil.php?id=" . $res['id']);
        exit;
    } else {
        echo "<script>alert('Data profil belum lengkap atau akun belum tertaut. Silakan hubungi admin.'); window.location='index.php';</script>";
        exit;
    }
} elseif ($_SESSION['role'] == 'guru' || $_SESSION['role'] == 'kepsek' || $_SESSION['role'] == 'kurikulum') {
    // Cari id guru
    $stmt = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    if ($res) {
        header("Location: guru_profil.php?id=" . $res['id']);
        exit;
    } else {
        // Jika belum ada data di tabel guru, arahkan ke manajemen users atau dashboard
        if ($_SESSION['role'] == 'guru') {
            echo "<script>alert('Data guru belum ditambahkan oleh admin.'); window.location='index.php';</script>";
            exit;
        } else {
            header("Location: users.php");
            exit;
        }
    }
} else {
    // admin, bendahara
    header("Location: users.php");
    exit;
}
