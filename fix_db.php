<?php
require_once 'koneksi.php';

$sql_sarpras = "CREATE TABLE IF NOT EXISTS sarpras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_barang VARCHAR(150) NOT NULL,
    kode_barang VARCHAR(50) NULL,
    kategori VARCHAR(100) NULL,
    jumlah INT NOT NULL DEFAULT 0,
    kondisi ENUM('Baik', 'Rusak Ringan', 'Rusak Berat') NOT NULL DEFAULT 'Baik',
    lokasi VARCHAR(100) NULL,
    tanggal_perolehan DATE NULL
)";

$sql_keuangan = "CREATE TABLE IF NOT EXISTS keuangan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jenis ENUM('Pemasukan', 'Pengeluaran') NOT NULL,
    kategori VARCHAR(100) NOT NULL,
    nominal DECIMAL(15,2) NOT NULL DEFAULT 0,
    tanggal DATE NOT NULL,
    keterangan VARCHAR(255) NULL
)";

$koneksi->query($sql_sarpras);
$koneksi->query($sql_keuangan);

echo "Tabel sarpras dan keuangan berhasil dibuat!";
?>
