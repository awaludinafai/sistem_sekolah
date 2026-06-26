<?php
require_once 'koneksi.php';

echo "<h2>Memulai Update Struktur Database (Phase 6)...</h2>";

// 1. Tambah kolom status_lulus di tabel siswa
try {
    $koneksi->query("ALTER TABLE siswa ADD COLUMN status_lulus ENUM('Belum Lulus', 'Lulus', 'Tidak Lulus') NOT NULL DEFAULT 'Belum Lulus' AFTER photo");
    echo "Berhasil menambah kolom <b>status_lulus</b> di tabel siswa.<br>";
} catch (Exception $e) {
    echo "Info: Kolom <b>status_lulus</b> mungkin sudah ada (" . $e->getMessage() . ").<br>";
}

// 2. Buat tabel materi_pembelajaran
try {
    $koneksi->query("CREATE TABLE IF NOT EXISTS materi_pembelajaran (
        id INT AUTO_INCREMENT PRIMARY KEY,
        guru_id INT NOT NULL,
        mapel_id INT NOT NULL,
        kelas_id INT NOT NULL,
        pertemuan_ke INT NOT NULL,
        judul VARCHAR(255) NOT NULL,
        ringkasan TEXT NULL,
        file_materi VARCHAR(255) NULL,
        tanggal DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (guru_id) REFERENCES guru(id) ON DELETE CASCADE,
        FOREIGN KEY (mapel_id) REFERENCES mapel(id) ON DELETE CASCADE,
        FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE
    )");
    echo "Berhasil membuat tabel <b>materi_pembelajaran</b>.<br>";
} catch (Exception $e) {
    echo "Error membuat tabel <b>materi_pembelajaran</b>: " . $e->getMessage() . "<br>";
}

// 3. Tambah kolom format_penilaian di ekskul
try {
    $koneksi->query("ALTER TABLE ekskul ADD COLUMN format_penilaian VARCHAR(100) NULL DEFAULT 'Angka (0-100)' AFTER pembina_id");
    echo "Berhasil menambah kolom <b>format_penilaian</b> di tabel ekskul.<br>";
} catch (Exception $e) {
    echo "Info: Kolom <b>format_penilaian</b> mungkin sudah ada (" . $e->getMessage() . ").<br>";
}

// 4. Buat tabel ekskul_siswa (Anggota Ekskul)
try {
    $koneksi->query("CREATE TABLE IF NOT EXISTS ekskul_siswa (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ekskul_id INT NOT NULL,
        siswa_id INT NOT NULL,
        tanggal_gabung DATE NOT NULL,
        UNIQUE KEY unique_anggota (ekskul_id, siswa_id),
        FOREIGN KEY (ekskul_id) REFERENCES ekskul(id) ON DELETE CASCADE,
        FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE
    )");
    echo "Berhasil membuat tabel <b>ekskul_siswa</b>.<br>";
} catch (Exception $e) {
    echo "Error membuat tabel <b>ekskul_siswa</b>: " . $e->getMessage() . "<br>";
}

// 5. Buat tabel ekskul_absensi
try {
    $koneksi->query("CREATE TABLE IF NOT EXISTS ekskul_absensi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ekskul_id INT NOT NULL,
        siswa_id INT NOT NULL,
        tanggal DATE NOT NULL,
        status ENUM('Hadir', 'Sakit', 'Izin', 'Alpa') NOT NULL DEFAULT 'Hadir',
        keterangan VARCHAR(255) NULL,
        UNIQUE KEY unique_absen_ekskul (ekskul_id, siswa_id, tanggal),
        FOREIGN KEY (ekskul_id) REFERENCES ekskul(id) ON DELETE CASCADE,
        FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE
    )");
    echo "Berhasil membuat tabel <b>ekskul_absensi</b>.<br>";
} catch (Exception $e) {
    echo "Error membuat tabel <b>ekskul_absensi</b>: " . $e->getMessage() . "<br>";
}

// 6. Buat tabel ekskul_nilai
try {
    $koneksi->query("CREATE TABLE IF NOT EXISTS ekskul_nilai (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ekskul_id INT NOT NULL,
        siswa_id INT NOT NULL,
        semester INT NOT NULL DEFAULT 1,
        tahun_ajaran VARCHAR(20) NOT NULL,
        nilai VARCHAR(50) NULL,
        catatan_pembina TEXT NULL,
        UNIQUE KEY unique_nilai_ekskul (ekskul_id, siswa_id, semester, tahun_ajaran),
        FOREIGN KEY (ekskul_id) REFERENCES ekskul(id) ON DELETE CASCADE,
        FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE
    )");
    echo "Berhasil membuat tabel <b>ekskul_nilai</b>.<br>";
} catch (Exception $e) {
    echo "Error membuat tabel <b>ekskul_nilai</b>: " . $e->getMessage() . "<br>";
}

echo "<h3 style='color:green;'>Selesai! Anda bisa menutup halaman ini.</h3>";
?>
