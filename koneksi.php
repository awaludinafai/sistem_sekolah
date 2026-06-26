<?php
session_start();

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'e_data_school';

$koneksi = new mysqli($host, $user, $pass, $db);

if ($koneksi->connect_error) {
    die("Koneksi database gagal: " . $koneksi->connect_error);
}

// Set charset to utf8mb4 for full unicode support
$koneksi->set_charset("utf8mb4");

// Fungsi utilitas untuk membersihkan input
function bersihkan_input($data) {
    global $koneksi;
    $data = trim((string)$data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $koneksi->real_escape_string($data);
}

// Cek status login umum
function cek_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

// Helper function to check role access with inheritance (tendik = kepsek, waka = kurikulum)
if (!function_exists('has_role_akses')) {
    function has_role_akses($allowed_roles) {
        if (!isset($_SESSION['role'])) return false;
        $role = $_SESSION['role'];
        if ($role === 'tendik' && in_array('kepsek', $allowed_roles) && !in_array('tendik', $allowed_roles)) {
            $allowed_roles[] = 'tendik';
        }
        if ($role === 'waka' && in_array('kurikulum', $allowed_roles) && !in_array('waka', $allowed_roles)) {
            $allowed_roles[] = 'waka';
        }
        return in_array($role, $allowed_roles);
    }
}

// Cek hak akses spesifik
function cek_akses($allowed_roles = []) {
    cek_login();
    if (!has_role_akses($allowed_roles)) {
        echo "<script>alert('Anda tidak memiliki akses ke halaman ini!'); window.history.back();</script>";
        exit;
    }
}

// Ambil pengaturan global
$tahun_ajaran_aktif = date('Y').'/'.(date('Y')+1);
$semester_aktif = 1;

// Auto-create tahun_pelajaran table if it doesn't exist
$koneksi->query("CREATE TABLE IF NOT EXISTS tahun_pelajaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tahun_ajaran VARCHAR(20) NOT NULL,
    semester INT NOT NULL,
    status ENUM('Aktif', 'Nonaktif') DEFAULT 'Nonaktif'
)");

// Helper function to add columns dynamically if not exist
if (!function_exists('tambah_kolom_jika_belum_ada')) {
    function tambah_kolom_jika_belum_ada($tabel, $kolom, $definisi) {
        global $koneksi;
        try {
            $cek = $koneksi->query("SHOW COLUMNS FROM `$tabel` LIKE '$kolom'");
            if ($cek && $cek->num_rows == 0) {
                $koneksi->query("ALTER TABLE `$tabel` ADD `$kolom` $definisi");
            }
        } catch (Exception $e) {}
    }
}

// 1. Alterations for table 'jadwal'
tambah_kolom_jika_belum_ada('jadwal', 'tahun_ajaran', "VARCHAR(20) NOT NULL DEFAULT '2023/2024' AFTER hari");
tambah_kolom_jika_belum_ada('jadwal', 'semester', "INT NOT NULL DEFAULT 1 AFTER tahun_ajaran");
try {
    $koneksi->query("ALTER TABLE jadwal MODIFY COLUMN hari ENUM('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu') NOT NULL");
} catch (Exception $e) {}

// 2. Alterations for table 'siswa'
tambah_kolom_jika_belum_ada('siswa', 'tahun_masuk', "VARCHAR(20) NULL AFTER nisn");
tambah_kolom_jika_belum_ada('siswa', 'tanggal_diterima', "DATE NULL AFTER tahun_masuk");
try {
    $koneksi->query("ALTER TABLE siswa MODIFY COLUMN status_lulus ENUM('Belum Lulus', 'Lulus', 'Tidak Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi') NOT NULL DEFAULT 'Belum Lulus'");
} catch (Exception $e) {}
try {
    $koneksi->query("ALTER TABLE users MODIFY COLUMN role ENUM('admin','kepsek','kurikulum','guru','siswa','orang_tua','tendik','waka') NOT NULL");
} catch (Exception $e) {}
tambah_kolom_jika_belum_ada('siswa', 'status_lulus', "ENUM('Belum Lulus', 'Lulus', 'Tidak Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi') NOT NULL DEFAULT 'Belum Lulus' AFTER photo");
tambah_kolom_jika_belum_ada('siswa', 'tahun_lulus', "VARCHAR(20) NULL AFTER status_lulus");
tambah_kolom_jika_belum_ada('siswa', 'doc_transkrip', "VARCHAR(255) NULL AFTER doc_skl");
tambah_kolom_jika_belum_ada('siswa', 'doc_biodata', "VARCHAR(255) NULL AFTER doc_transkrip");
tambah_kolom_jika_belum_ada('siswa', 'nis', "VARCHAR(20) NULL AFTER nisn");
tambah_kolom_jika_belum_ada('siswa', 'doc_kk', "VARCHAR(255) NULL");
tambah_kolom_jika_belum_ada('siswa', 'doc_akte', "VARCHAR(255) NULL");
tambah_kolom_jika_belum_ada('siswa', 'doc_ktp_ayah', "VARCHAR(255) NULL");
tambah_kolom_jika_belum_ada('siswa', 'doc_ktp_ibu', "VARCHAR(255) NULL");
tambah_kolom_jika_belum_ada('siswa', 'no_kartu_bantuan', "VARCHAR(50) NULL");
tambah_kolom_jika_belum_ada('siswa', 'is_beasiswa', "ENUM('Tidak', 'Ya') NOT NULL DEFAULT 'Tidak'");
tambah_kolom_jika_belum_ada('siswa', 'jenis_beasiswa', "VARCHAR(100) NULL");
tambah_kolom_jika_belum_ada('siswa', 'alamat_domisili', "TEXT NULL AFTER alamat");
tambah_kolom_jika_belum_ada('siswa', 'anak_ke', "INT NULL DEFAULT 1 AFTER jml_saudara_tiri");

// Alterations for table 'mapel'
tambah_kolom_jika_belum_ada('mapel', 'kkm', "INT NOT NULL DEFAULT 75 AFTER persen_uas");

// Alterations for table 'catatan_wali'
tambah_kolom_jika_belum_ada('catatan_wali', 'sakit', "INT NOT NULL DEFAULT 0 AFTER catatan_kokurikuler");
tambah_kolom_jika_belum_ada('catatan_wali', 'izin', "INT NOT NULL DEFAULT 0 AFTER sakit");
tambah_kolom_jika_belum_ada('catatan_wali', 'alpa', "INT NOT NULL DEFAULT 0 AFTER izin");

// Alterations for table 'guru'
tambah_kolom_jika_belum_ada('guru', 'status_perkawinan', "VARCHAR(50) NULL");
tambah_kolom_jika_belum_ada('guru', 'jumlah_anak', "INT NULL DEFAULT 0");
tambah_kolom_jika_belum_ada('guru', 'nama_pasangan', "VARCHAR(100) NULL");
tambah_kolom_jika_belum_ada('guru', 'no_hp_pasangan', "VARCHAR(20) NULL");
tambah_kolom_jika_belum_ada('guru', 'doc_sk_pertama', "VARCHAR(255) NULL");
tambah_kolom_jika_belum_ada('guru', 'doc_buku_rekening', "VARCHAR(255) NULL");
tambah_kolom_jika_belum_ada('guru', 'doc_npwp', "VARCHAR(255) NULL");
tambah_kolom_jika_belum_ada('guru', 'nama_universitas', "VARCHAR(150) NULL AFTER pendidikan_terakhir");

// 3. Alterations for table 'ekskul'
tambah_kolom_jika_belum_ada('ekskul', 'format_penilaian', "VARCHAR(100) NULL DEFAULT 'Angka (0-100)' AFTER pembina_id");

// 4. Alterations for table 'mapel'
tambah_kolom_jika_belum_ada('mapel', 'persen_uh', "INT(11) NOT NULL DEFAULT 0 AFTER persen_tugas");
tambah_kolom_jika_belum_ada('mapel', 'no_urut', "INT(11) NOT NULL DEFAULT 0");

// 5. Alterations for table 'nilai'
tambah_kolom_jika_belum_ada('nilai', 'kelas_id', "INT NULL AFTER mapel_id");
tambah_kolom_jika_belum_ada('nilai', 'semester', "INT NOT NULL DEFAULT 1 AFTER mapel_id");
tambah_kolom_jika_belum_ada('nilai', 'tahun_ajaran', "VARCHAR(20) NOT NULL AFTER semester");
try {
    $koneksi->query("UPDATE nilai n JOIN siswa s ON n.siswa_id = s.id SET n.kelas_id = s.kelas_id WHERE n.kelas_id IS NULL");
} catch (Exception $e) {}
tambah_kolom_jika_belum_ada('nilai', 'uh_1', "DOUBLE NULL AFTER tugas_5");
tambah_kolom_jika_belum_ada('nilai', 'uh_2', "DOUBLE NULL AFTER uh_1");
tambah_kolom_jika_belum_ada('nilai', 'uh_3', "DOUBLE NULL AFTER uh_2");
tambah_kolom_jika_belum_ada('nilai', 'uh_4', "DOUBLE NULL AFTER uh_3");
tambah_kolom_jika_belum_ada('nilai', 'uh_5', "DOUBLE NULL AFTER uh_4");

// Add unique constraint on 'nilai'
try {
    $cek_idx = $koneksi->query("SHOW INDEX FROM nilai WHERE Key_name = 'unique_nilai'");
    if ($cek_idx && $cek_idx->num_rows == 0) {
        $koneksi->query("ALTER TABLE nilai ADD UNIQUE KEY unique_nilai (siswa_id, mapel_id, semester, tahun_ajaran)");
    }
} catch (Exception $e) {}

// 6. Create tables if not exists
try {
    $koneksi->query("CREATE TABLE IF NOT EXISTS materi_pembelajaran (
        id INT AUTO_INCREMENT PRIMARY KEY,
        guru_id INT NOT NULL,
        mapel_id INT NOT NULL,
        kelas_id INT NOT NULL,
        tipe ENUM('Materi', 'Tugas') NOT NULL DEFAULT 'Materi',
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
} catch (Exception $e) {}
tambah_kolom_jika_belum_ada('materi_pembelajaran', 'tipe', "ENUM('Materi', 'Tugas') NOT NULL DEFAULT 'Materi' AFTER kelas_id");
try {
    $koneksi->query("UPDATE materi_pembelajaran SET tipe = 'Materi' WHERE tipe = '' OR tipe IS NULL");
} catch (Exception $e) {}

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
} catch (Exception $e) {}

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
} catch (Exception $e) {}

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
} catch (Exception $e) {}

try {
    $koneksi->query("CREATE TABLE IF NOT EXISTS tugas_submit (
        id INT AUTO_INCREMENT PRIMARY KEY,
        materi_id INT NOT NULL,
        siswa_id INT NOT NULL,
        file_tugas VARCHAR(255) NOT NULL,
        catatan_siswa TEXT NULL,
        nilai INT NULL,
        catatan_guru TEXT NULL,
        tanggal_submit TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        tanggal_dinilai TIMESTAMP NULL DEFAULT NULL,
        FOREIGN KEY (materi_id) REFERENCES materi_pembelajaran(id) ON DELETE CASCADE,
        FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE
    )");
} catch (Exception $e) {}

try {
    $koneksi->query("CREATE TABLE IF NOT EXISTS rpp (
        id INT AUTO_INCREMENT PRIMARY KEY,
        guru_id INT NOT NULL,
        nama_dokumen VARCHAR(255) NOT NULL,
        mapel_id INT NULL,
        kelas_id INT NULL,
        file_rpp VARCHAR(255) NOT NULL,
        tanggal_upload DATE NOT NULL,
        keterangan TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (guru_id) REFERENCES guru(id) ON DELETE CASCADE,
        FOREIGN KEY (mapel_id) REFERENCES mapel(id) ON DELETE SET NULL,
        FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE SET NULL
    )");
} catch (Exception $e) {}

try {
    $koneksi->query("CREATE TABLE IF NOT EXISTS catatan_wali (
        id INT AUTO_INCREMENT PRIMARY KEY,
        siswa_id INT NOT NULL,
        kelas_id INT NOT NULL,
        semester INT NOT NULL,
        tahun_ajaran VARCHAR(20) NOT NULL,
        catatan TEXT NULL,
        UNIQUE KEY unique_catatan_wali (siswa_id, kelas_id, semester, tahun_ajaran),
        FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
        FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE
    )");
} catch (Exception $e) {}

// Migrasi Kolom Tambahan Rapor
tambah_kolom_jika_belum_ada('tahun_pelajaran', 'tanggal_rapor_1', "DATE NULL AFTER status");
tambah_kolom_jika_belum_ada('tahun_pelajaran', 'tanggal_rapor_2', "DATE NULL AFTER tanggal_rapor_1");
tambah_kolom_jika_belum_ada('catatan_wali', 'status_kenaikan', "VARCHAR(50) NULL AFTER catatan");
tambah_kolom_jika_belum_ada('catatan_wali', 'kelas_tujuan_id', "INT NULL AFTER status_kenaikan");
tambah_kolom_jika_belum_ada('catatan_wali', 'catatan_kokurikuler', "TEXT NULL AFTER catatan");

// Migrasi Absensi Mapel & Bobot Kehadiran
tambah_kolom_jika_belum_ada('mapel', 'persen_absen', "INT(11) NOT NULL DEFAULT 0 AFTER persen_uas");
tambah_kolom_jika_belum_ada('nilai', 'absen', "DOUBLE NULL AFTER uas");

try {
    $koneksi->query("CREATE TABLE IF NOT EXISTS absensi_mapel (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tanggal DATE NOT NULL,
        siswa_id INT NOT NULL,
        mapel_id INT NOT NULL,
        kelas_id INT NOT NULL,
        semester INT NOT NULL,
        tahun_ajaran VARCHAR(20) NOT NULL,
        status ENUM('Hadir', 'Sakit', 'Izin', 'Alpa') NOT NULL DEFAULT 'Hadir',
        keterangan VARCHAR(255) NULL,
        UNIQUE KEY unique_absen_mapel (siswa_id, mapel_id, tanggal, semester, tahun_ajaran),
        FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
        FOREIGN KEY (mapel_id) REFERENCES mapel(id) ON DELETE CASCADE,
        FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE
    )");
} catch (Exception $e) {}


try {
    $koneksi->query("ALTER TABLE instansi ADD COLUMN nama_operator VARCHAR(100) NULL AFTER nip_kepala_sekolah, ADD COLUMN hp_operator VARCHAR(20) NULL AFTER nama_operator");
} catch (Exception $e) {}

try {
    $koneksi->query("ALTER TABLE instansi ADD COLUMN naungan VARCHAR(150) NULL AFTER nip_kepala_sekolah");
} catch (Exception $e) {}
try {
    $koneksi->query("ALTER TABLE instansi ADD COLUMN nis_nss_nds VARCHAR(50) NULL AFTER npsn");
} catch (Exception $e) {}
try {
    $koneksi->query("ALTER TABLE instansi ADD COLUMN kode_pos VARCHAR(10) NULL AFTER desa");
} catch (Exception $e) {}

tambah_kolom_jika_belum_ada('instansi', 'kurikulum_digunakan', "VARCHAR(100) NULL AFTER naungan");
tambah_kolom_jika_belum_ada('instansi', 'fase', "VARCHAR(50) NULL AFTER kurikulum_digunakan");


// Cek apakah ada tahun ajaran aktif
$cek_ta = $koneksi->query("SELECT tahun_ajaran, semester FROM tahun_pelajaran WHERE status = 'Aktif' LIMIT 1");
if ($cek_ta && $cek_ta->num_rows > 0) {
    $ta = $cek_ta->fetch_assoc();
    $tahun_ajaran_aktif = $ta['tahun_ajaran'];
    $semester_aktif = (int)$ta['semester'];
} else {
    // Jika tidak ada yang aktif, cek apakah tabel kosong, jika iya masukkan default
    $cek_all = $koneksi->query("SELECT id FROM tahun_pelajaran");
    if ($cek_all && $cek_all->num_rows == 0) {
        $koneksi->query("INSERT INTO tahun_pelajaran (tahun_ajaran, semester, status) VALUES ('$tahun_ajaran_aktif', 1, 'Aktif')");
    }
}

// Cek status kelulusan siswa dan redirect
$is_siswa_lulus = false;
if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'siswa') {
    $stmt_lulus = $koneksi->prepare("SELECT status_lulus FROM siswa WHERE user_id = ?");
    $stmt_lulus->bind_param("i", $_SESSION['user_id']);
    $stmt_lulus->execute();
    $res_lulus = $stmt_lulus->get_result()->fetch_assoc();
    if ($res_lulus && in_array($res_lulus['status_lulus'], ['Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi'])) {
        $is_siswa_lulus = true;
    }
    
    $current_page = basename($_SERVER['PHP_SELF']);
    $allowed_pages = ['siswa_kelulusan.php', 'logout.php', 'transkrip.php', 'transkrip_cetak.php', 'siswa_cetak.php', 'siswa_profil.php', 'nilai_siswa.php'];
    
    if ($is_siswa_lulus && !in_array($current_page, $allowed_pages)) {
        header("Location: siswa_kelulusan.php");
        exit;
    }
}
?>
