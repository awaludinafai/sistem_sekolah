<?php
require_once 'koneksi.php';

echo "<h2>Memulai Rombak Struktur Database Keuangan...</h2>";

// Hapus seluruh data lama keuangan karena strukturnya berubah total menjadi nota belanja
$koneksi->query("TRUNCATE TABLE keuangan");
echo "Data lama keuangan dibersihkan.<br>";

// Hapus kolom lama yang tidak terpakai
try {
    $koneksi->query("ALTER TABLE keuangan DROP COLUMN jenis");
    echo "Kolom 'jenis' dihapus.<br>";
} catch (Exception $e) {}

try {
    $koneksi->query("ALTER TABLE keuangan DROP COLUMN kategori");
    echo "Kolom 'kategori' dihapus.<br>";
} catch (Exception $e) {}

try {
    $koneksi->query("ALTER TABLE keuangan DROP COLUMN keterangan");
    echo "Kolom 'keterangan' dihapus.<br>";
} catch (Exception $e) {}

// Tambah kolom baru
try {
    $koneksi->query("ALTER TABLE keuangan 
        ADD COLUMN nama_barang VARCHAR(255) NOT NULL AFTER id,
        ADD COLUMN jumlah_barang INT(11) NOT NULL DEFAULT 1 AFTER nama_barang,
        ADD COLUMN tempat_belanja VARCHAR(255) NULL AFTER nominal,
        ADD COLUMN orang_berkaitan VARCHAR(255) NOT NULL AFTER tempat_belanja,
        ADD COLUMN user_id INT(11) NULL AFTER orang_berkaitan
    ");
    echo "Kolom nama_barang, jumlah_barang, tempat_belanja, orang_berkaitan, user_id berhasil ditambahkan!<br>";
} catch (Exception $e) {
    echo "Info Tambah Kolom: " . $e->getMessage() . "<br>";
}

// Pastikan kolom nota ada
try {
    $koneksi->query("ALTER TABLE keuangan ADD COLUMN nota VARCHAR(255) NULL AFTER tanggal");
    echo "Kolom 'nota' berhasil ditambahkan!<br>";
} catch (Exception $e) {
    echo "Info Kolom Nota: " . $e->getMessage() . "<br>";
}

echo "<h3 style='color:green;'>Selesai! Anda bisa menutup halaman ini.</h3>";
?>
