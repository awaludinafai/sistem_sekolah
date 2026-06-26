<?php
require_once 'koneksi.php';

echo "Memulai pembaruan struktur database...<br>";

// 1. Buat tabel pengaturan
$sql_pengaturan = "CREATE TABLE IF NOT EXISTS pengaturan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_pengaturan VARCHAR(100) NOT NULL UNIQUE,
    nilai_pengaturan VARCHAR(255) NOT NULL
)";
if ($koneksi->query($sql_pengaturan)) {
    echo "Tabel pengaturan berhasil diperiksa/dibuat.<br>";
} else {
    echo "Error tabel pengaturan: " . $koneksi->error . "<br>";
}

// 2. Insert default values
$koneksi->query("INSERT IGNORE INTO pengaturan (nama_pengaturan, nilai_pengaturan) VALUES ('tahun_ajaran_aktif', '2023/2024')");
$koneksi->query("INSERT IGNORE INTO pengaturan (nama_pengaturan, nilai_pengaturan) VALUES ('semester_aktif', '1')");

// 3. Tambah kolom tahun_ajaran dan semester di tabel jadwal
$cek_jadwal_ta = $koneksi->query("SHOW COLUMNS FROM jadwal LIKE 'tahun_ajaran'");
if ($cek_jadwal_ta->num_rows == 0) {
    $koneksi->query("ALTER TABLE jadwal ADD COLUMN tahun_ajaran VARCHAR(20) DEFAULT '2023/2024' AFTER hari");
    echo "Kolom tahun_ajaran ditambahkan ke tabel jadwal.<br>";
}
$cek_jadwal_smt = $koneksi->query("SHOW COLUMNS FROM jadwal LIKE 'semester'");
if ($cek_jadwal_smt->num_rows == 0) {
    $koneksi->query("ALTER TABLE jadwal ADD COLUMN semester INT DEFAULT 1 AFTER tahun_ajaran");
    echo "Kolom semester ditambahkan ke tabel jadwal.<br>";
}

// Fix Enum Hari di jadwal (mengatasi bug sabtu)
$koneksi->query("ALTER TABLE jadwal MODIFY COLUMN hari ENUM('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu') NOT NULL");

// 4. Tambah kolom tahun_masuk di tabel siswa
$cek_siswa_tm = $koneksi->query("SHOW COLUMNS FROM siswa LIKE 'tahun_masuk'");
if ($cek_siswa_tm->num_rows == 0) {
    $koneksi->query("ALTER TABLE siswa ADD COLUMN tahun_masuk VARCHAR(20) NULL AFTER nisn");
    echo "Kolom tahun_masuk ditambahkan ke tabel siswa.<br>";
}

echo "<br><b>Pembaruan database selesai!</b>";
?>
