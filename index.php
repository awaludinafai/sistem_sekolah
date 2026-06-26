<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru', 'siswa', 'orang_tua']);

// Auto-update Database (Phase 6 & Jurusan & File Dokumen)
$updates = [
    "ALTER TABLE siswa ADD COLUMN status_lulus ENUM('Belum Lulus', 'Lulus', 'Tidak Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi') NOT NULL DEFAULT 'Belum Lulus' AFTER photo",
    "ALTER TABLE siswa ADD COLUMN nis VARCHAR(20) NULL AFTER nisn",
    "CREATE TABLE IF NOT EXISTS materi_pembelajaran (id INT AUTO_INCREMENT PRIMARY KEY, guru_id INT NOT NULL, mapel_id INT NOT NULL, kelas_id INT NOT NULL, pertemuan_ke INT NOT NULL, judul VARCHAR(255) NOT NULL, ringkasan TEXT NULL, file_materi VARCHAR(255) NULL, tanggal DATE NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (guru_id) REFERENCES guru(id) ON DELETE CASCADE, FOREIGN KEY (mapel_id) REFERENCES mapel(id) ON DELETE CASCADE, FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE)",
    "ALTER TABLE ekskul ADD COLUMN format_penilaian VARCHAR(100) NULL DEFAULT 'Angka (0-100)' AFTER pembina_id",
    "CREATE TABLE IF NOT EXISTS ekskul_siswa (id INT AUTO_INCREMENT PRIMARY KEY, ekskul_id INT NOT NULL, siswa_id INT NOT NULL, tanggal_gabung DATE NOT NULL, UNIQUE KEY unique_anggota (ekskul_id, siswa_id), FOREIGN KEY (ekskul_id) REFERENCES ekskul(id) ON DELETE CASCADE, FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE)",
    "CREATE TABLE IF NOT EXISTS ekskul_absensi (id INT AUTO_INCREMENT PRIMARY KEY, ekskul_id INT NOT NULL, siswa_id INT NOT NULL, tanggal DATE NOT NULL, status ENUM('Hadir', 'Sakit', 'Izin', 'Alpa') NOT NULL DEFAULT 'Hadir', keterangan VARCHAR(255) NULL, UNIQUE KEY unique_absen_ekskul (ekskul_id, siswa_id, tanggal), FOREIGN KEY (ekskul_id) REFERENCES ekskul(id) ON DELETE CASCADE, FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE)",
    "CREATE TABLE IF NOT EXISTS ekskul_nilai (id INT AUTO_INCREMENT PRIMARY KEY, ekskul_id INT NOT NULL, siswa_id INT NOT NULL, semester INT NOT NULL DEFAULT 1, tahun_ajaran VARCHAR(20) NOT NULL, nilai VARCHAR(50) NULL, catatan_pembina TEXT NULL, UNIQUE KEY unique_nilai_ekskul (ekskul_id, siswa_id, semester, tahun_ajaran), FOREIGN KEY (ekskul_id) REFERENCES ekskul(id) ON DELETE CASCADE, FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE)",
    "CREATE TABLE IF NOT EXISTS jurusan (id INT AUTO_INCREMENT PRIMARY KEY, nama_jurusan VARCHAR(100) NOT NULL, keterangan TEXT NULL)",
    "ALTER TABLE kelas ADD COLUMN jurusan_id INT NULL AFTER tingkat",
    "ALTER TABLE kelas ADD FOREIGN KEY (jurusan_id) REFERENCES jurusan(id) ON DELETE SET NULL",
    "ALTER TABLE siswa ADD COLUMN doc_kk VARCHAR(255) NULL",
    "ALTER TABLE siswa ADD COLUMN doc_akte VARCHAR(255) NULL",
    "ALTER TABLE siswa ADD COLUMN doc_ktp_ayah VARCHAR(255) NULL",
    "ALTER TABLE siswa ADD COLUMN doc_ktp_ibu VARCHAR(255) NULL",
    "ALTER TABLE siswa ADD COLUMN alamat_domisili TEXT NULL AFTER alamat"
];

foreach ($updates as $q) {
    try {
        $koneksi->query($q);
    } catch (mysqli_sql_exception $e) {
        // Ignore error
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Ambil Profil Instansi
$inst_res = $koneksi->query("SELECT * FROM instansi ORDER BY id DESC LIMIT 1");
$instansi = $inst_res->num_rows > 0 ? $inst_res->fetch_assoc() : ['nama_instansi' => 'SMS (School Management System)', 'logo' => '', 'status_sekolah' => 'Negeri'];

$is_chart_user = has_role_akses(['admin', 'kepsek', 'kurikulum', 'guru']);

if ($is_chart_user) {
    // Tangkap Filter Tahun Pelajaran
    $filter_tahun = "";
    $filter_tahun_join = "";
    $tahun_masuk_selected = "";
    if (isset($_GET['tahun_masuk']) && $_GET['tahun_masuk'] !== '') {
        $tahun_masuk_selected = bersihkan_input($_GET['tahun_masuk']);
        $filter_tahun = " AND tahun_masuk = '$tahun_masuk_selected' ";
        $filter_tahun_join = " AND s.tahun_masuk = '$tahun_masuk_selected' ";
    }

    // Statistik Dasar
    $total_guru = $koneksi->query("SELECT COUNT(id) as total FROM guru")->fetch_assoc()['total'];
    $total_siswa = $koneksi->query("SELECT COUNT(id) as total FROM siswa WHERE status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi') $filter_tahun")->fetch_assoc()['total'];
    $total_kelas = $koneksi->query("SELECT COUNT(id) as total FROM kelas")->fetch_assoc()['total'];
    $total_mapel = $koneksi->query("SELECT COUNT(id) as total FROM mapel")->fetch_assoc()['total'];

    // Data untuk Grafik Jenis Kelamin Siswa
    $lk = $koneksi->query("SELECT COUNT(id) as total FROM siswa WHERE jenis_kelamin='Laki-laki' AND status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi') $filter_tahun")->fetch_assoc()['total'];
    $pr = $koneksi->query("SELECT COUNT(id) as total FROM siswa WHERE jenis_kelamin='Perempuan' AND status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi') $filter_tahun")->fetch_assoc()['total'];

    // Data untuk Grafik Siswa per Tingkat
    $tingkat_data = ['label' => [], 'data' => []];
    $t_res = $koneksi->query("SELECT k.tingkat, COUNT(s.id) as total FROM kelas k LEFT JOIN siswa s ON k.id = s.kelas_id AND s.status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi') $filter_tahun_join GROUP BY k.tingkat ORDER BY k.tingkat");
    while ($t = $t_res->fetch_assoc()) {
        $tingkat_data['label'][] = 'Tingkat ' . $t['tingkat'];
        $tingkat_data['data'][] = $t['total'];
    }

    // Data untuk Grafik Sekolah Asal Siswa (Semua)
    $sekolah_data = ['label' => [], 'data' => []];
    $s_res = $koneksi->query("SELECT asal_sekolah, COUNT(id) as total FROM siswa WHERE asal_sekolah IS NOT NULL AND asal_sekolah != '' AND status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi') $filter_tahun GROUP BY asal_sekolah ORDER BY total DESC");
    while ($s = $s_res->fetch_assoc()) {
        $sekolah_data['label'][] = $s['asal_sekolah'];
        $sekolah_data['data'][] = $s['total'];
    }
    $sekolah_chart_height = max(320, count($sekolah_data['label']) * 35);

    // Data untuk Grafik Alamat Domisili Siswa (Semua)
    $domisili_data = ['label' => [], 'data' => []];
    $d_res = $koneksi->query("SELECT alamat_domisili, COUNT(id) as total FROM siswa WHERE alamat_domisili IS NOT NULL AND alamat_domisili != '' AND status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi') $filter_tahun GROUP BY alamat_domisili ORDER BY total DESC");
    while ($d = $d_res->fetch_assoc()) {
        $addr = str_replace(["\r", "\n"], " ", $d['alamat_domisili']);
        $addr = preg_replace('/\s+/', ' ', $addr);
        $addr = trim($addr);
        if (strlen($addr) > 35) {
            $addr = substr($addr, 0, 32) . '...';
        }
        $domisili_data['label'][] = $addr;
        $domisili_data['data'][] = $d['total'];
    }
    $domisili_chart_height = max(320, count($domisili_data['label']) * 35);
}

// Tangkap HTML Profil Instansi
$html_profil_instansi = '';
if ($instansi && !empty($instansi['nama_instansi'])) {
    ob_start();
    ?>
    <div class="card card-custom mt-4 border-0 shadow-sm">
        <div class="card-header-custom border-bottom py-3">
            <h5 class="mb-0 fw-bold"><i class="fas fa-school me-2 text-primary"></i> Profil Sekolah / Instansi</h5>
        </div>
        <div class="card-body-custom p-4">
            <div class="row align-items-center">
                <div class="col-md-2 text-center mb-3 mb-md-0">
                    <?php if(!empty($instansi['logo']) && file_exists('uploads/'.$instansi['logo'])): ?>
                        <img src="uploads/<?= htmlspecialchars($instansi['logo']) ?>" alt="Logo Sekolah" class="img-fluid rounded shadow-sm border p-2" style="max-height: 120px; object-fit: contain;">
                    <?php else: ?>
                        <div class="bg-light text-primary rounded shadow-sm border d-inline-flex align-items-center justify-content-center" style="width: 120px; height: 120px; font-size: 3rem;">
                            <i class="fas fa-school"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-10">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td width="35%" class="text-muted fw-bold">Nama Sekolah</td>
                                    <td width="5%">:</td>
                                    <td class="fw-bold text-dark"><?= htmlspecialchars($instansi['nama_instansi']) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-bold">NPSN</td>
                                    <td>:</td>
                                    <td><?= htmlspecialchars($instansi['npsn'] ?: '-') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-bold">Status Sekolah</td>
                                    <td>:</td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($instansi['status_sekolah'] ?? 'Negeri') ?></span></td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-bold">Kepala Sekolah</td>
                                    <td>:</td>
                                    <td class="fw-bold"><?= htmlspecialchars($instansi['kepala_sekolah'] ?: '-') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-bold">NIP Kepsek</td>
                                    <td>:</td>
                                    <td><?= htmlspecialchars($instansi['nip_kepala_sekolah'] ?: '-') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-bold">Naungan / Yayasan</td>
                                    <td>:</td>
                                    <td><?= htmlspecialchars($instansi['naungan'] ?: '-') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-bold">Operator</td>
                                    <td>:</td>
                                    <td><?= htmlspecialchars($instansi['nama_operator'] ?? '-') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-bold">No. HP Operator</td>
                                    <td>:</td>
                                    <td><?= htmlspecialchars($instansi['hp_operator'] ?? '-') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-bold">Kurikulum</td>
                                    <td>:</td>
                                    <td><?= htmlspecialchars($instansi['kurikulum_digunakan'] ?? '-') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-bold">Fase</td>
                                    <td>:</td>
                                    <td><?= htmlspecialchars($instansi['fase'] ?? '-') ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td width="30%" class="text-muted fw-bold">Alamat</td>
                                    <td width="5%">:</td>
                                    <td><?= htmlspecialchars($instansi['alamat'] ?: '-') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-bold">Wilayah</td>
                                    <td>:</td>
                                    <td>
                                        <?php 
                                        $wilayah = [];
                                        if(!empty($instansi['desa'])) $wilayah[] = 'Desa ' . ucwords(strtolower($instansi['desa']));
                                        if(!empty($instansi['kecamatan'])) $wilayah[] = 'Kec. ' . ucwords(strtolower($instansi['kecamatan']));
                                        if(!empty($instansi['kabupaten'])) $wilayah[] = ucwords(strtolower($instansi['kabupaten']));
                                        if(!empty($instansi['provinsi'])) $wilayah[] = 'Prov. ' . ucwords(strtolower($instansi['provinsi']));
                                        echo htmlspecialchars(implode(', ', $wilayah) ?: '-');
                                        ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-bold">Kontak</td>
                                    <td>:</td>
                                    <td>Telp: <?= htmlspecialchars($instansi['no_telpon'] ?: '-') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-bold">Email</td>
                                    <td>:</td>
                                    <td><?= htmlspecialchars($instansi['email'] ?: '-') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-bold">Website</td>
                                    <td>:</td>
                                    <td>
                                        <?php if(!empty($instansi['website'])): ?>
                                            <a href="<?= htmlspecialchars(strpos($instansi['website'], 'http') === 0 ? $instansi['website'] : 'http://'.$instansi['website']) ?>" target="_blank" class="text-decoration-none">
                                                <?= htmlspecialchars($instansi['website']) ?> <i class="fas fa-external-link-alt small ms-1"></i>
                                            </a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    $html_profil_instansi = ob_get_clean();
}
?>

<div class="row align-items-center mb-4">
    <div class="col-md-8">
        <h2 class="mb-1 fw-bold text-secondary">Selamat Datang, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>! 👋</h2>
        <p class="text-muted mb-0">Di Sistem Informasi Manajemen <?= htmlspecialchars($instansi['nama_instansi'] ?? 'SMS (School Management System)') ?></p>
    </div>
    <div class="col-md-4 text-end d-none d-md-block">
        <?php if(!empty($instansi['logo']) && file_exists('uploads/' . $instansi['logo'])): ?>
            <img src="uploads/<?= htmlspecialchars($instansi['logo']) ?>" alt="Logo" height="60" class="rounded shadow-sm">
        <?php else: ?>
            <div class="bg-white text-primary p-2 rounded shadow-sm d-inline-block fw-bold fs-4">
                <i class="fas fa-graduation-cap"></i>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if($is_chart_user): ?>
<!-- Filter Tahun Pelajaran -->
<div class="card card-custom mb-4 border-0 shadow-sm">
    <div class="card-body-custom p-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center">
            <i class="fas fa-filter text-primary me-2 fs-5"></i>
            <span class="fw-bold text-secondary">Filter Dashboard:</span>
        </div>
        <form method="GET" action="index.php" class="d-flex align-items-center gap-2">
            <label for="tahun_masuk" class="text-muted small fw-bold mb-0">Tahun Pelajaran (Masuk):</label>
            <select name="tahun_masuk" id="tahun_masuk" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                <option value="">-- Semua Tahun Pelajaran --</option>
                <?php
                $tahun_res = $koneksi->query("SELECT DISTINCT tahun_ajaran FROM tahun_pelajaran ORDER BY tahun_ajaran DESC");
                while ($t = $tahun_res->fetch_assoc()) {
                    $selected = ($tahun_masuk_selected == $t['tahun_ajaran']) ? 'selected' : '';
                    echo "<option value='" . htmlspecialchars($t['tahun_ajaran']) . "' $selected>" . htmlspecialchars($t['tahun_ajaran']) . "</option>";
                }
                ?>
            </select>
        </form>
    </div>
</div>

<!-- Statistik Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card card-custom h-100 border-0" style="border-left: 5px solid #4a47a3 !important;">
            <div class="card-body-custom d-flex justify-content-between align-items-center p-4">
                <div>
                    <p class="text-muted mb-1 fw-bold text-uppercase" style="font-size: 0.8rem;">Total Siswa</p>
                    <h2 class="mb-0 fw-bold" style="color: #4a47a3;"><?= $total_siswa ?></h2>
                </div>
                <div class="bg-light rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                    <i class="fas fa-user-graduate fs-3 text-primary"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-custom h-100 border-0" style="border-left: 5px solid #2ecc71 !important;">
            <div class="card-body-custom d-flex justify-content-between align-items-center p-4">
                <div>
                    <p class="text-muted mb-1 fw-bold text-uppercase" style="font-size: 0.8rem;">Total Guru</p>
                    <h2 class="mb-0 fw-bold text-success"><?= $total_guru ?></h2>
                </div>
                <div class="bg-light rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                    <i class="fas fa-chalkboard-teacher fs-3 text-success"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-custom h-100 border-0" style="border-left: 5px solid #f39c12 !important;">
            <div class="card-body-custom d-flex justify-content-between align-items-center p-4">
                <div>
                    <p class="text-muted mb-1 fw-bold text-uppercase" style="font-size: 0.8rem;">Total Kelas</p>
                    <h2 class="mb-0 fw-bold text-warning"><?= $total_kelas ?></h2>
                </div>
                <div class="bg-light rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                    <i class="fas fa-door-open fs-3 text-warning"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-custom h-100 border-0" style="border-left: 5px solid #e74c3c !important;">
            <div class="card-body-custom d-flex justify-content-between align-items-center p-4">
                <div>
                    <p class="text-muted mb-1 fw-bold text-uppercase" style="font-size: 0.8rem;">Mata Pelajaran</p>
                    <h2 class="mb-0 fw-bold text-danger"><?= $total_mapel ?></h2>
                </div>
                <div class="bg-light rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                    <i class="fas fa-book fs-3 text-danger"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Profil Instansi Section -->
<?= $html_profil_instansi ?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card card-custom">
            <div class="card-header-custom border-bottom py-3">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list-alt me-2 text-primary"></i> Tabel Rekapitulasi Siswa Aktif per Angkatan & Kelas</h5>
            </div>
            <div class="card-body-custom p-4">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle text-nowrap mb-0">
                        <thead class="table-light text-center fw-bold">
                            <tr>
                                <th>No</th>
                                <th>Tahun Pelajaran (Angkatan)</th>
                                <th>Nama Kelas</th>
                                <th>Siswa Laki-laki (L)</th>
                                <th>Siswa Perempuan (P)</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $rekap_q = "
                                SELECT 
                                    s.tahun_masuk,
                                    COALESCE(k.nama_kelas, 'Tanpa Kelas') as nama_kelas,
                                    SUM(CASE WHEN s.jenis_kelamin = 'Laki-laki' THEN 1 ELSE 0 END) as laki_laki,
                                    SUM(CASE WHEN s.jenis_kelamin = 'Perempuan' THEN 1 ELSE 0 END) as perempuan,
                                    COUNT(s.id) as total
                                FROM siswa s
                                LEFT JOIN kelas k ON s.kelas_id = k.id
                                WHERE s.status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi') $filter_tahun_join
                                GROUP BY s.tahun_masuk, k.nama_kelas
                                ORDER BY s.tahun_masuk DESC, k.nama_kelas ASC
                            ";
                            $rekap_res = $koneksi->query($rekap_q);
                            if ($rekap_res && $rekap_res->num_rows > 0) {
                                $no_rk = 1;
                                $tot_l = 0;
                                $tot_p = 0;
                                $tot_all = 0;
                                while ($rk = $rekap_res->fetch_assoc()) {
                                    $tot_l += $rk['laki_laki'];
                                    $tot_p += $rk['perempuan'];
                                    $tot_all += $rk['total'];
                                    ?>
                                    <tr>
                                        <td class="text-center"><?= $no_rk++ ?></td>
                                        <td class="text-center fw-semibold"><?= htmlspecialchars($rk['tahun_masuk'] ?: '-') ?></td>
                                        <td class="text-center"><?= htmlspecialchars($rk['nama_kelas']) ?></td>
                                        <td class="text-center"><?= $rk['laki_laki'] ?></td>
                                        <td class="text-center"><?= $rk['perempuan'] ?></td>
                                        <td class="text-center fw-bold text-primary"><?= $rk['total'] ?></td>
                                    </tr>
                                    <?php
                                }
                                ?>
                                <tr class="table-light fw-bold text-center">
                                    <td colspan="3">Total Keseluruhan</td>
                                    <td><?= $tot_l ?></td>
                                    <td><?= $tot_p ?></td>
                                    <td class="text-primary"><?= $tot_all ?></td>
                                </tr>
                                <?php
                            } else {
                                echo "<tr><td colspan='6' class='text-center text-muted py-3'>Tidak ada data siswa aktif.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row mb-4 mt-4">
    <div class="col-md-5 mb-4">
        <div class="card card-custom h-100">
            <div class="card-header-custom border-bottom py-3">
                <h5 class="mb-0 fw-bold"><i class="fas fa-chart-pie me-2 text-primary"></i> Rasio Siswa Berdasarkan Gender</h5>
            </div>
            <div class="card-body-custom d-flex justify-content-center align-items-center chart-panel">
                <canvas id="genderChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-7 mb-4">
        <div class="card card-custom h-100">
            <div class="card-header-custom border-bottom py-3">
                <h5 class="mb-0 fw-bold"><i class="fas fa-chart-bar me-2 text-primary"></i> Sebaran Siswa Per Tingkat Kelas</h5>
            </div>
            <div class="card-body-custom chart-panel">
                <canvas id="tingkatChart"></canvas>
            </div>
        </div>
    </div>
</div>
<div class="row mb-4">
    <div class="col-md-6 mb-4">
        <div class="card card-custom h-100">
            <div class="card-header-custom border-bottom py-3">
                <h5 class="mb-0 fw-bold"><i class="fas fa-school me-2 text-primary"></i> Sebaran Siswa Berdasarkan Sekolah Asal</h5>
            </div>
            <div class="card-body-custom chart-panel" style="height: <?= $sekolah_chart_height ?>px !important; max-height: <?= $sekolah_chart_height ?>px !important;">
                <canvas id="sekolahChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-4">
        <div class="card card-custom h-100">
            <div class="card-header-custom border-bottom py-3">
                <h5 class="mb-0 fw-bold"><i class="fas fa-map-marker-alt me-2 text-primary"></i> Sebaran Siswa Berdasarkan Alamat Domisili</h5>
            </div>
            <div class="card-body-custom chart-panel" style="height: <?= $domisili_chart_height ?>px !important; max-height: <?= $domisili_chart_height ?>px !important;">
                <canvas id="domisiliChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Gender Chart (Doughnut)
    var ctxGender = document.getElementById('genderChart').getContext('2d');
    var genderChart = new Chart(ctxGender, {
        type: 'doughnut',
        data: {
            labels: ['Laki-laki', 'Perempuan'],
            datasets: [{
                data: [<?= $lk ?>, <?= $pr ?>],
                backgroundColor: ['#3498db', '#e84393'],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            },
            cutout: '70%'
        }
    });

    // Tingkat Chart (Bar)
    var ctxTingkat = document.getElementById('tingkatChart').getContext('2d');
    var tingkatChart = new Chart(ctxTingkat, {
        type: 'bar',
        data: {
            labels: <?= json_encode($tingkat_data['label'] ?? []) ?>,
            datasets: [{
                label: 'Jumlah Siswa',
                data: <?= json_encode($tingkat_data['data'] ?? []) ?>,
                backgroundColor: 'rgba(74, 71, 163, 0.7)',
                borderColor: 'rgba(74, 71, 163, 1)',
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 5 } }
            },
            plugins: { legend: { display: false } }
        }
    });

    // Sekolah Asal Chart (Horizontal Bar)
    var ctxSekolah = document.getElementById('sekolahChart').getContext('2d');
    var sekolahChart = new Chart(ctxSekolah, {
        type: 'bar',
        data: {
            labels: <?= json_encode($sekolah_data['label'] ?? []) ?>,
            datasets: [{
                label: 'Jumlah Siswa',
                data: <?= json_encode($sekolah_data['data'] ?? []) ?>,
                backgroundColor: 'rgba(52, 152, 219, 0.7)',
                borderColor: 'rgba(52, 152, 219, 1)',
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { beginAtZero: true, ticks: { stepSize: 1 } }
            },
            plugins: { legend: { display: false } }
        }
    });

    // Domisili Chart (Horizontal Bar)
    var ctxDomisili = document.getElementById('domisiliChart').getContext('2d');
    var domisiliChart = new Chart(ctxDomisili, {
        type: 'bar',
        data: {
            labels: <?= json_encode($domisili_data['label'] ?? []) ?>,
            datasets: [{
                label: 'Jumlah Siswa',
                data: <?= json_encode($domisili_data['data'] ?? []) ?>,
                backgroundColor: 'rgba(46, 204, 113, 0.7)',
                borderColor: 'rgba(46, 204, 113, 1)',
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { beginAtZero: true, ticks: { stepSize: 1 } }
            },
            plugins: { legend: { display: false } }
        }
    });
});
</script>
<?php else: 
    // Ambil info kelulusan & wali kelas jika login sebagai siswa
    $info_lulus = null;
    $wali_kelas = null;
    $no_hp_wali = null;
    $missing_docs = [];
    $student_id = null;
    if ($_SESSION['role'] == 'siswa') {
        $stmt_info = $koneksi->prepare("
            SELECT s.id, s.status_lulus, s.photo, s.doc_kk, s.doc_akte, s.doc_ktp_ayah, s.doc_ktp_ibu, s.doc_ijazah, s.doc_skl, g.nama as wali_kelas, g.no_hp as no_hp_wali 
            FROM siswa s 
            LEFT JOIN kelas k ON s.kelas_id = k.id 
            LEFT JOIN guru g ON k.wali_kelas_id = g.id 
            WHERE s.user_id = ?
        ");
        $stmt_info->bind_param("i", $_SESSION['user_id']);
        $stmt_info->execute();
        $res_info = $stmt_info->get_result()->fetch_assoc();
        if ($res_info) {
            $student_id = $res_info['id'];
            $info_lulus = $res_info['status_lulus'] ?: 'Belum Lulus';
            $wali_kelas = $res_info['wali_kelas'];
            $no_hp_wali = $res_info['no_hp_wali'];
            
            if (empty($res_info['photo'])) $missing_docs[] = 'Pas Foto';
            if (empty($res_info['doc_kk'])) $missing_docs[] = 'Kartu Keluarga (KK)';
            if (empty($res_info['doc_akte'])) $missing_docs[] = 'Akte Kelahiran';
            if (empty($res_info['doc_ktp_ayah'])) $missing_docs[] = 'KTP Ayah';
            if (empty($res_info['doc_ktp_ibu'])) $missing_docs[] = 'KTP Ibu';
            if (empty($res_info['doc_ijazah'])) $missing_docs[] = 'Ijazah Terakhir';
            if (empty($res_info['doc_skl'])) $missing_docs[] = 'Surat Keterangan Lulus (SKL)';
        }
    }
?>
<!-- Tampilan Untuk Siswa / Guru / Ortu (Simple Dashboard) -->

<?php if ($_SESSION['role'] == 'siswa' && count($missing_docs) > 0): ?>
    <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #fffcf0 0%, #fff9db 100%); border-left: 5px solid #ffc107 !important; border-radius: 12px;">
        <div class="card-body p-4">
            <div class="d-flex align-items-start">
                <div class="bg-warning text-white rounded-circle p-2 d-flex align-items-center justify-content-center me-3" style="width: 45px; height: 45px; flex-shrink: 0; box-shadow: 0 4px 10px rgba(255, 193, 7, 0.3);">
                    <i class="fas fa-exclamation-triangle fs-5"></i>
                </div>
                <div class="flex-grow-1">
                    <h5 class="fw-bold mb-1" style="color: #856404;">Dokumen Administrasi Belum Lengkap!</h5>
                    <p class="text-muted mb-2" style="font-size: 0.95rem;">
                        Anda belum mengunggah berkas berikut: <strong><?= implode(', ', $missing_docs) ?></strong>. Silakan segera lengkapi dokumen Anda demi validitas data sekolah.
                    </p>
                    <a href="siswa_profil.php?id=<?= $student_id ?>&tab=dokumen" class="btn btn-warning text-dark px-3 py-2 fw-bold rounded-pill" style="font-size: 0.85rem; box-shadow: 0 4px 6px rgba(255, 193, 7, 0.2); transition: all 0.3s ease;">
                        <i class="fas fa-upload me-1"></i> Unggah Dokumen Sekarang
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if($info_lulus === 'Lulus'): ?>
    <div class="alert alert-success d-flex align-items-center mb-4 p-4 shadow-sm" role="alert" style="border-left: 5px solid #198754;">
        <i class="fas fa-graduation-cap fs-1 me-4"></i>
        <div>
            <h4 class="alert-heading fw-bold mb-1">Selamat! Anda Dinyatakan LULUS</h4>
            <p class="mb-0">Selamat atas kelulusan Anda. Silakan hubungi pihak tata usaha sekolah untuk pengambilan Ijazah dan Surat Keterangan Lulus (SKL).</p>
        </div>
    </div>
<?php elseif($info_lulus === 'Tidak Lulus'): ?>
    <div class="alert alert-danger d-flex align-items-center mb-4 p-4 shadow-sm" role="alert" style="border-left: 5px solid #dc3545;">
        <i class="fas fa-exclamation-triangle fs-1 me-4"></i>
        <div>
            <h4 class="alert-heading fw-bold mb-1">Pemberitahuan Kelulusan</h4>
            <p class="mb-0">Mohon maaf, Anda dinyatakan <strong>TIDAK LULUS</strong>. Tetap semangat dan silakan hubungi pihak sekolah untuk informasi lebih lanjut.</p>
        </div>
    </div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body-custom py-5 text-center">
        <div class="mb-4">
            <i class="fas fa-school text-primary" style="font-size: 5rem; opacity: 0.2;"></i>
        </div>
        <h4 class="fw-bold mb-3">Selamat beraktivitas di sistem informasi SMS (School Management System)</h4>
        <p class="text-muted mx-auto" style="max-width: 600px;">
            Gunakan menu di sebelah kiri untuk menavigasi aplikasi. Jika Anda mengalami kesulitan atau menemukan data yang tidak sesuai, silakan hubungi bagian Administrasi/Tata Usaha sekolah Anda.
        </p>
    </div>
</div>

<?php if($_SESSION['role'] == 'siswa' && $wali_kelas): ?>
    <div class="alert alert-info d-flex align-items-center mt-4 p-4 shadow-sm" role="alert" style="border-left: 5px solid #0dcaf0;">
        <i class="fas fa-chalkboard-teacher fs-1 me-4 text-info"></i>
        <div>
            <h5 class="alert-heading fw-bold mb-1">Informasi Wali Kelas</h5>
            <p class="mb-0">Wali Kelas Anda saat ini adalah <strong><?= htmlspecialchars($wali_kelas) ?></strong>. <br>
            <?php if($no_hp_wali): ?>
                Nomor Handphone/WhatsApp yang dapat dihubungi: <strong><?= htmlspecialchars($no_hp_wali) ?></strong>
            <?php else: ?>
                <span class="text-muted">Belum ada nomor kontak yang terdaftar.</span>
            <?php endif; ?>
            </p>
        </div>
    </div>
<?php endif; ?>

<?= $html_profil_instansi ?>
<?php endif; ?>

<?php 
$hide_footer = $is_chart_user;
include 'layouts/footer.php'; 
?>
