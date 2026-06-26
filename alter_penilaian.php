<?php
require_once 'koneksi.php';

echo "<h2>Memulai Update Struktur Database untuk Fitur Ulangan Harian...</h2>";

try {
    // Tambah kolom persen_uh di tabel mapel
    $koneksi->query("ALTER TABLE mapel ADD COLUMN persen_uh INT(11) NOT NULL DEFAULT 0 AFTER persen_tugas");
    echo "Berhasil menambah kolom <b>persen_uh</b> di tabel mapel.<br>";
} catch (Exception $e) {
    echo "Info: Kolom <b>persen_uh</b> mungkin sudah ada (" . $e->getMessage() . ").<br>";
}

try {
    // Tambah kolom uh_1 sampai uh_5 di tabel nilai
    $koneksi->query("ALTER TABLE nilai 
        ADD COLUMN uh_1 DOUBLE NULL AFTER tugas_5,
        ADD COLUMN uh_2 DOUBLE NULL AFTER uh_1,
        ADD COLUMN uh_3 DOUBLE NULL AFTER uh_2,
        ADD COLUMN uh_4 DOUBLE NULL AFTER uh_3,
        ADD COLUMN uh_5 DOUBLE NULL AFTER uh_4
    ");
    echo "Berhasil menambah kolom <b>uh_1 sampai uh_5</b> di tabel nilai.<br>";
} catch (Exception $e) {
    echo "Info: Kolom <b>uh_1 sampai uh_5</b> mungkin sudah ada (" . $e->getMessage() . ").<br>";
}

echo "<h3 style='color:green;'>Selesai! Anda bisa menutup halaman ini.</h3>";
?>
