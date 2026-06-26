<?php
require_once 'koneksi.php';
cek_akses(['siswa', 'orang_tua', 'admin', 'kepsek', 'kurikulum', 'guru']);

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username']; // dari tabel users

$siswa = null;

if (in_array($role, ['admin', 'kepsek', 'kurikulum', 'guru'])) {
    $siswa_id_get = isset($_GET['siswa_id']) ? (int)$_GET['siswa_id'] : 0;
    if ($siswa_id_get > 0) {
        $stmt = $koneksi->query("SELECT * FROM siswa WHERE id = $siswa_id_get");
        if ($stmt->num_rows > 0) {
            $siswa = $stmt->fetch_assoc();
            
            // Verifikasi bahwa Guru adalah Wali Kelas dari siswa ini
            if ($role == 'guru') {
                $g_res = $koneksi->query("SELECT id FROM guru WHERE user_id = $user_id");
                $guru_id = $g_res && $g_res->num_rows > 0 ? $g_res->fetch_assoc()['id'] : 0;
                
                $student_class_id = $siswa['kelas_id'];
                $cek_wali = $koneksi->query("SELECT id FROM kelas WHERE id = " . (int)$student_class_id . " AND wali_kelas_id = $guru_id");
                if ($cek_wali->num_rows == 0) {
                    die("Akses Ditolak: Anda hanya dapat mengakses rapor untuk siswa di kelas binaan Anda sebagai Wali Kelas.");
                }
            }
        }
    } else {
        die("Parameter ID Siswa tidak valid. Silakan akses rapor melalui menu data siswa atau profil siswa.");
    }
} else if ($role == 'siswa') {
    $stmt = $koneksi->query("SELECT * FROM siswa WHERE user_id = $user_id");
    if ($stmt->num_rows > 0) $siswa = $stmt->fetch_assoc();
} else if ($role == 'orang_tua') {
    // Ambil NISN dari username (ortu_NISN)
    $nisn = str_replace('ortu_', '', $username);
    $stmt = $koneksi->query("SELECT * FROM siswa WHERE nisn = '$nisn'");
    if ($stmt->num_rows > 0) $siswa = $stmt->fetch_assoc();
}

if (!$siswa) {
    die("Data siswa tidak ditemukan. Silakan hubungi Admin.");
}

$siswa_id = $siswa['id'];
$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : $siswa['kelas_id'];

$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;
$tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;

// Ambil info kelas
$k_stmt = $koneksi->query("SELECT * FROM kelas WHERE id = " . ($kelas_id ?: 0));
$kelas = $k_stmt->num_rows > 0 ? $k_stmt->fetch_assoc() : ['nama_kelas' => 'Belum Diatur'];

// Ambil KHS
$nilais = [];
$total_nilai = 0;
$jumlah_nilai_input = 0;
$query = "
    SELECT 
        m.id as mapel_id, 
        m.nama_mapel, 
        m.kategori, 
        m.no_urut, 
        g.nama as guru_pengampu,
        n.*
    FROM mapel m
    JOIN mapel_kelas mk ON m.id = mk.mapel_id
    LEFT JOIN guru g ON m.guru_id = g.id
    LEFT JOIN nilai n ON m.id = n.mapel_id 
        AND n.siswa_id = $siswa_id 
        AND n.kelas_id = $kelas_id 
        AND n.semester = $semester 
        AND n.tahun_ajaran = '$tahun_ajaran'
    WHERE mk.kelas_id = $kelas_id
    ORDER BY m.no_urut ASC, m.nama_mapel ASC
";
$res = $koneksi->query($query);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $nilais[] = $row;
        if ($row['nilai_akhir'] !== NULL) {
            $total_nilai += $row['nilai_akhir'];
            $jumlah_nilai_input++;
        }
    }
}

$rata_rata = $jumlah_nilai_input > 0 ? ($total_nilai / $jumlah_nilai_input) : 0;

$intrakurikuler = [];
$kokurikuler = [];
foreach ($nilais as $n) {
    if (strtolower($n['kategori'] ?? '') === 'kokurikuler') {
        $kokurikuler[] = $n;
    } else {
        $intrakurikuler[] = $n;
    }
}

// Ambil info instansi untuk cetak
$inst_res = $koneksi->query("SELECT * FROM instansi ORDER BY id DESC LIMIT 1");
$instansi = $inst_res ? $inst_res->fetch_assoc() : null;

// Ambil nilai ekskul
$ekskul_nilais = [];
$ekskul_query = "
    SELECT en.*, e.nama_ekskul 
    FROM ekskul_nilai en
    JOIN ekskul e ON en.ekskul_id = e.id
    WHERE en.siswa_id = $siswa_id AND en.semester = $semester AND en.tahun_ajaran = '$tahun_ajaran'
    ORDER BY e.nama_ekskul ASC
";
$ekskul_res = $koneksi->query($ekskul_query);
if ($ekskul_res) {
    while ($row = $ekskul_res->fetch_assoc()) {
        $ekskul_nilais[] = $row;
    }
}

// Ambil Catatan Wali Kelas & Kokurikuler
$catatan_wali = '';
$catatan_kokurikuler = '';
$cw_stmt = $koneksi->prepare("SELECT catatan, catatan_kokurikuler FROM catatan_wali WHERE siswa_id = ? AND kelas_id = ? AND semester = ? AND tahun_ajaran = ?");
$cw_stmt->bind_param("iiis", $siswa_id, $kelas_id, $semester, $tahun_ajaran);
$cw_stmt->execute();
$cw_res = $cw_stmt->get_result()->fetch_assoc();
if ($cw_res) {
    $catatan_wali = $cw_res['catatan'];
    $catatan_kokurikuler = $cw_res['catatan_kokurikuler'];
}

// Tentukan status kenaikan / kelulusan secara dinamis dari data siswa
$status_kenaikan = null;
$kelas_tujuan_nama = '';

if ($siswa['status_lulus'] == 'Lulus') {
    $status_kenaikan = 'Lulus';
} elseif ($siswa['status_lulus'] == 'Tidak Lulus') {
    $status_kenaikan = 'Tidak Lulus';
} else {
    // Jika siswa masih aktif, cek apakah kelasnya sekarang berbeda dengan kelas rapor ini
    $current_kelas_id = $siswa['kelas_id'];
    if ($current_kelas_id > 0 && $current_kelas_id != $kelas_id) {
        $curr_k_res = $koneksi->query("SELECT nama_kelas, tingkat FROM kelas WHERE id = $current_kelas_id");
        $curr_k = $curr_k_res ? $curr_k_res->fetch_assoc() : null;
        
        $rapor_k_res = $koneksi->query("SELECT tingkat FROM kelas WHERE id = $kelas_id");
        $rapor_k = $rapor_k_res ? $rapor_k_res->fetch_assoc() : null;
        
        if ($curr_k && $rapor_k && $curr_k['tingkat'] > $rapor_k['tingkat']) {
            $status_kenaikan = 'Naik';
            $kelas_tujuan_nama = $curr_k['nama_kelas'];
        }
    }
}

// Ambil info wali kelas
$nama_wali = '-';
$nip_wali = '-';
if (!empty($kelas_id)) {
    $wk_res = $koneksi->query("
        SELECT g.nama as nama_wali, g.nip as nip_wali 
        FROM kelas k 
        LEFT JOIN guru g ON k.wali_kelas_id = g.id 
        WHERE k.id = $kelas_id
    ");
    if ($wk_res && $wk = $wk_res->fetch_assoc()) {
        $nama_wali = $wk['nama_wali'] ?? '-';
        $nip_wali = $wk['nip_wali'] ?? '-';
    }
}

// Ambil tanggal dari tahun_pelajaran
$tanggal_rapor = null;
$tp_res = $koneksi->query("SELECT tanggal_rapor_1, tanggal_rapor_2 FROM tahun_pelajaran WHERE tahun_ajaran = '$tahun_ajaran' LIMIT 1");
if ($tp_res && $tp = $tp_res->fetch_assoc()) {
    $tanggal_rapor = ($semester == 1) ? $tp['tanggal_rapor_1'] : $tp['tanggal_rapor_2'];
}
$tempat_rapor = $instansi['kecamatan'] ?? ($instansi['kabupaten'] ?? 'Salem');

// Hitung Ketidakhadiran dari database
$sakit = 0;
$izin = 0;
$alpa = 0;
$tahun_awal = (int)substr($tahun_ajaran, 0, 4);
$tahun_akhir = (int)substr($tahun_ajaran, 5, 4);
if ($semester == 1) {
    $start_date = "$tahun_awal-07-01";
    $end_date = "$tahun_awal-12-31";
} else {
    $start_date = "$tahun_akhir-01-01";
    $end_date = "$tahun_akhir-06-30";
}
$abs_res = $koneksi->query("
    SELECT sakit, izin, alpa 
    FROM catatan_wali 
    WHERE siswa_id = $siswa_id AND kelas_id = $kelas_id AND semester = $semester AND tahun_ajaran = '$tahun_ajaran'
");
if ($abs_res && $abs = $abs_res->fetch_assoc()) {
    $sakit = $abs['sakit'] ?? 0;
    $izin = $abs['izin'] ?? 0;
    $alpa = $abs['alpa'] ?? 0;
}

// Helpers
if (!function_exists('get_fase_dari_tingkat')) {
    function get_fase_dari_tingkat($tingkat) {
        if ($tingkat >= 1 && $tingkat <= 2) return 'A';
        if ($tingkat >= 3 && $tingkat <= 4) return 'B';
        if ($tingkat >= 5 && $tingkat <= 6) return 'C';
        if ($tingkat >= 7 && $tingkat <= 9) return 'D';
        if ($tingkat == 10) return 'E';
        if ($tingkat >= 11 && $tingkat <= 12) return 'F';
        return '-';
    }
}
if (!function_exists('format_tanggal_indonesia')) {
    function format_tanggal_indonesia($date_str) {
        if (empty($date_str) || $date_str == '0000-00-00') return '...................';
        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        $time = strtotime($date_str);
        $day = date('j', $time);
        $month = $months[(int)date('n', $time)];
        $year = date('Y', $time);
        return "$day $month $year";
    }
}
$hide_footer = true;

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
    <h3 class="mb-0 text-secondary fw-bold">Nilai Rapor Siswa</h3>
    <button type="button" class="btn btn-success" onclick="window.print()"><i class="fas fa-print me-1"></i> Cetak Nilai Rapor</button>
</div>

<div class="row">
    <!-- Biodata Singkat -->
    <div class="col-md-4 mb-4 biodata-card-screen d-print-none">
        <div class="card card-custom h-100">
            <div class="card-header-custom bg-primary text-white">
                <i class="fas fa-user-graduate me-2"></i> Biodata Siswa
            </div>
            <div class="card-body-custom text-center py-4">
                <?php if($siswa['photo']): ?>
                    <img src="uploads/siswa/<?= htmlspecialchars($siswa['photo']) ?>" alt="Foto" class="rounded-circle mb-3 border border-4 border-light shadow-sm" style="width: 120px; height: 120px; object-fit: cover;">
                <?php else: ?>
                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3 shadow-sm" style="width: 120px; height: 120px; font-size: 3rem; color: #ccc;">
                        <i class="fas fa-user"></i>
                    </div>
                <?php endif; ?>
                
                <h4 class="fw-bold mb-1"><?= htmlspecialchars($siswa['nama']) ?></h4>
                <p class="text-muted mb-3">NISN: <?= htmlspecialchars($siswa['nisn']) ?></p>
                
                <ul class="list-group list-group-flush text-start">
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span class="text-muted">Kelas</span>
                        <span class="fw-bold"><?= htmlspecialchars($kelas['nama_kelas']) ?></span>
                    </li>
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span class="text-muted">L/P</span>
                        <span class="fw-bold"><?= $siswa['jenis_kelamin'] == 'Laki-laki' ? 'L' : 'P' ?></span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
    
    <!-- Area Nilai -->
    <div class="col-md-8 mb-4">
        <div class="card card-custom mb-3 d-print-none">
            <div class="card-body-custom py-2">
                <form method="GET" class="row g-2 align-items-center">
                    <div class="col-auto">
                        <label class="col-form-label fw-bold">Semester:</label>
                    </div>
                    <div class="col-auto">
                        <select name="semester" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="1" <?= $semester == 1 ? 'selected' : '' ?>>1 (Ganjil)</option>
                            <option value="2" <?= $semester == 2 ? 'selected' : '' ?>>2 (Genap)</option>
                        </select>
                    </div>
                    <div class="col-auto ms-3">
                        <label class="col-form-label fw-bold">Tahun Ajaran:</label>
                    </div>
                    <div class="col-auto">
                        <select name="tahun_ajaran" class="form-select form-select-sm" onchange="this.form.submit()" style="width: 120px;">
                            <?php
                            $ta_res = $koneksi->query("SELECT DISTINCT tahun_ajaran FROM tahun_pelajaran ORDER BY tahun_ajaran DESC");
                            while($t = $ta_res->fetch_assoc()) {
                                $sel = ($tahun_ajaran == $t['tahun_ajaran']) ? 'selected' : '';
                                echo "<option value='{$t['tahun_ajaran']}' $sel>{$t['tahun_ajaran']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-auto ms-3">
                        <label class="col-form-label fw-bold">Kelas Rapor:</label>
                    </div>
                    <div class="col-auto">
                        <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <?php 
                            $k_all = $koneksi->query("
                                SELECT DISTINCT k.id, k.nama_kelas 
                                FROM kelas k 
                                WHERE k.id = {$siswa['kelas_id']}
                                UNION
                                SELECT DISTINCT k.id, k.nama_kelas 
                                FROM nilai n 
                                JOIN kelas k ON n.kelas_id = k.id 
                                WHERE n.siswa_id = $siswa_id
                            ");
                            while($ka = $k_all->fetch_assoc()) {
                                $sel = $kelas_id == $ka['id'] ? 'selected' : '';
                                echo "<option value='{$ka['id']}' $sel>{$ka['nama_kelas']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-auto ms-2">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search me-1"></i> Filter</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Header & Biodata Cetak KHS (Hanya Tampil saat Print) -->
        <div class="d-none d-print-block mb-4" style="font-family: 'Times New Roman', Times, serif;">
            <table class="table-metadata" style="width: 100%; border: none; font-size: 11pt; margin-bottom: 10px;">
                <tr>
                    <td width="15%" style="padding: 2px 0;">Nama Murid</td>
                    <td width="2%" style="padding: 2px 0;">:</td>
                    <td width="43%" style="padding: 2px 0; font-weight: bold;"><?= htmlspecialchars(strtoupper($siswa['nama'])) ?></td>
                    <td width="15%" style="padding: 2px 0; padding-left: 20px;">Kelas</td>
                    <td width="2%" style="padding: 2px 0;">:</td>
                    <td width="23%" style="padding: 2px 0;"><?= htmlspecialchars($kelas['nama_kelas']) ?></td>
                </tr>
                <tr>
                    <td style="padding: 2px 0;">NIS/NISN</td>
                    <td style="padding: 2px 0;">:</td>
                    <td style="padding: 2px 0;"><?= htmlspecialchars($siswa['nis'] ?: '-') ?> / <?= htmlspecialchars($siswa['nisn'] ?: '-') ?></td>
                    <td style="padding: 2px 0; padding-left: 20px;">Fase</td>
                    <td style="padding: 2px 0;">:</td>
                    <td style="padding: 2px 0;"><?= htmlspecialchars($instansi['fase'] ?: get_fase_dari_tingkat($kelas['tingkat'])) ?></td>
                </tr>
                <tr>
                    <td style="padding: 2px 0;">Sekolah</td>
                    <td style="padding: 2px 0;">:</td>
                    <td style="padding: 2px 0; font-weight: bold;"><?= htmlspecialchars(strtoupper($instansi['nama_instansi'] ?? 'SMS (School Management System)')) ?></td>
                    <td style="padding: 2px 0; padding-left: 20px;">Semester</td>
                    <td style="padding: 2px 0;">:</td>
                    <td style="padding: 2px 0;"><?= $semester ?></td>
                </tr>
                <tr>
                    <td style="padding: 2px 0;">Alamat</td>
                    <td style="padding: 2px 0;">:</td>
                    <td style="padding: 2px 0;"><?= htmlspecialchars($instansi['alamat'] ?? '-') ?></td>
                    <td style="padding: 2px 0; padding-left: 20px;">Tahun Ajaran</td>
                    <td style="padding: 2px 0;">:</td>
                    <td style="padding: 2px 0;"><?= htmlspecialchars($tahun_ajaran) ?></td>
                </tr>
            </table>
            <hr style="border: 1px solid #000; opacity: 1; margin: 10px 0 15px 0;">
            <div class="text-center mb-3">
                <h5 class="fw-bold mb-0 text-dark" style="font-size: 14pt; letter-spacing: 1px;">LAPORAN HASIL BELAJAR</h5>
            </div>
        </div>

        <div class="card card-custom border-0 shadow-none bg-transparent">
            <div class="card-body-custom p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0 table-print-style no-datatable">
                        <thead class="table-light">
                            <tr>
                                <th width="5%" class="text-center" style="font-weight: bold; border: 1px solid #000;">No</th>
                                <th style="font-weight: bold; border: 1px solid #000;">Mata Pelajaran</th>
                                <th width="15%" class="text-center" style="font-weight: bold; border: 1px solid #000;">Nilai Akhir</th>
                                <th width="15%" class="text-center d-print-none" style="font-weight: bold; border: 1px solid #000;">Status</th>
                                <th width="35%" class="d-print-none" style="font-weight: bold; border: 1px solid #000;">Catatan Guru</th>
                                <th width="45%" class="d-none d-print-table-cell" style="font-weight: bold; border: 1px solid #000;">Capaian Kompetensi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Intrakurikuler header (Hanya saat print) -->
                            <?php if(count($intrakurikuler) > 0): $no=1; foreach($intrakurikuler as $n): ?>
                            <tr>
                                <td class="text-center" style="border: 1px solid #000;"><?= $no++ ?></td>
                                <td style="border: 1px solid #000;">
                                    <span class="fw-bold d-block"><?= htmlspecialchars($n['nama_mapel']) ?></span>
                                    <small class="text-muted d-print-none"><i class="fas fa-user-tie me-1"></i> <?= htmlspecialchars($n['guru_pengampu'] ?? '-') ?></small>
                                </td>
                                <td class="text-center" style="border: 1px solid #000;">
                                    <h5 class="mb-0 fw-bold" style="font-size: 11pt; font-weight: bold;"><?= $n['nilai_akhir'] !== NULL ? number_format($n['nilai_akhir'], 0) : '-' ?></h5>
                                </td>
                                <td class="text-center d-print-none" style="border: 1px solid #000;">
                                    <?php if($n['nilai_akhir'] === NULL): ?>
                                        <span class="badge bg-secondary">Belum Diisi</span>
                                    <?php elseif($n['status_tuntas'] == 'Tuntas'): ?>
                                        <span class="badge bg-success">Tuntas</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Belum Tuntas</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small d-print-none" style="border: 1px solid #000;">
                                    <?php if($n['catatan_tercapai']): ?>
                                        <div class="text-success mb-1"><i class="fas fa-check me-1"></i> <?= htmlspecialchars($n['catatan_tercapai']) ?></div>
                                    <?php endif; ?>
                                    <?php if($n['catatan_belum_tercapai']): ?>
                                        <div class="text-danger"><i class="fas fa-times me-1"></i> <?= htmlspecialchars($n['catatan_belum_tercapai']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <!-- Capaian Kompetensi (Print) -->
                                <td class="small d-none d-print-table-cell" style="font-size: 10pt; line-height: 1.3; border: 1px solid #000;">
                                    <?php 
                                    $capaian = [];
                                    if (!empty($n['catatan_tercapai'])) {
                                        $capaian[] = $n['catatan_tercapai'];
                                    }
                                    if (!empty($n['catatan_belum_tercapai'])) {
                                        $capaian[] = $n['catatan_belum_tercapai'];
                                    }
                                    echo htmlspecialchars(implode('. ', $capaian) ?: '-');
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="6" class="text-center text-muted py-4" style="border: 1px solid #000;">Belum ada nilai intrakurikuler yang diinputkan untuk semester ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                        <?php if(count($nilais) > 0): ?>
                        <tfoot class="table-primary fw-bold d-print-none">
                            <tr>
                                <td colspan="2" class="text-end">RATA-RATA KESELURUHAN:</td>
                                <td class="text-center fs-5"><?= number_format($rata_rata, 1) ?></td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>

        <!-- Penilaian Kokurikuler (P5) -->
        <div class="card card-custom mt-4 border-0 shadow-none bg-transparent">
            <div class="card-header-custom bg-secondary text-white py-3 d-print-none">
                <h5 class="mb-0 fw-bold"><i class="fas fa-project-diagram me-2"></i> Penilaian Kokurikuler (P5)</h5>
            </div>
            <div class="card-body-custom p-0 mt-2" style="font-family: 'Times New Roman', Times, serif;">
                <table class="table table-bordered table-print-style no-datatable" style="border: 1px solid #000; width: 100%;">
                    <thead>
                        <tr class="table-light">
                            <th class="fw-bold text-center" style="font-weight: bold; padding: 6px 10px; border: 1px solid #000; color: #000 !important;">Kokurikuler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="height: 90px; padding: 10px; vertical-align: top; font-style: italic; font-size: 10pt; line-height: 1.4; border: 1px solid #000;">
                                <?= !empty($catatan_kokurikuler) ? nl2br(htmlspecialchars($catatan_kokurikuler)) : 'Belum ada catatan kokurikuler.' ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Penilaian Ekskul -->
        <div class="card card-custom mt-4 border-0 shadow-none bg-transparent">
            <div class="card-header-custom bg-info text-white py-3 d-print-none">
                <h5 class="mb-0 fw-bold"><i class="fas fa-futbol me-2"></i> Penilaian Ekstrakurikuler</h5>
            </div>
            <div class="card-header-custom d-none d-print-block bg-transparent fw-bold py-2 border-bottom text-dark" style="font-size: 11pt; font-family: 'Times New Roman', Times, serif;">
                Ekstrakurikuler
            </div>
            <div class="card-body-custom p-0 mt-2">
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0 table-print-style no-datatable">
                        <thead class="table-light">
                            <tr>
                                <th width="5%" class="text-center" style="font-weight: bold; border: 1px solid #000;">No</th>
                                <th width="45%" style="font-weight: bold; border: 1px solid #000;">Kegiatan Ekstrakurikuler</th>
                                <th width="15%" class="text-center d-print-none" style="font-weight: bold; border: 1px solid #000;">Nilai</th>
                                <th width="35%" class="d-print-none" style="font-weight: bold; border: 1px solid #000;">Catatan Pembina / Keterangan</th>
                                <th width="50%" class="d-none d-print-table-cell" style="font-weight: bold; border: 1px solid #000;">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($ekskul_nilais) > 0): $no_ekskul=1; foreach($ekskul_nilais as $en): ?>
                            <tr>
                                <td class="text-center" style="border: 1px solid #000;"><?= $no_ekskul++ ?></td>
                                <td class="fw-bold" style="border: 1px solid #000;"><?= htmlspecialchars($en['nama_ekskul']) ?></td>
                                <td class="text-center d-print-none" style="border: 1px solid #000;">
                                    <span class="badge bg-primary fs-6 px-3 py-2 d-print-none"><?= htmlspecialchars($en['nilai']) ?></span>
                                </td>
                                <td class="d-print-none" style="border: 1px solid #000;"><?= htmlspecialchars($en['catatan_pembina'] ?: '-') ?></td>
                                <!-- Keterangan (Print) -->
                                <td class="d-none d-print-table-cell" style="border: 1px solid #000; font-size: 10pt;">
                                    Melaksanakan kegiatan dengan predikat <strong><?= htmlspecialchars($en['nilai']) ?></strong>. <?= htmlspecialchars($en['catatan_pembina'] ?: '-') ?>
                                </td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="5" class="text-center text-muted py-4" style="border: 1px solid #000;">Belum ada penilaian ekstrakurikuler untuk semester ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Kehadiran & Catatan Wali (Side-by-Side) -->
        <div class="row mt-4" style="font-family: 'Times New Roman', Times, serif;">
            <!-- Kehadiran -->
            <div class="col-md-5 col-5">
                <table class="table table-bordered table-print-style text-center align-middle no-datatable" style="border: 1px solid #000;">
                    <thead>
                        <tr class="table-light">
                            <th colspan="3" class="fw-bold text-center" style="font-weight: bold; border: 1px solid #000;">Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody class="text-start">
                        <tr>
                            <td width="60%" style="padding: 6px 10px; border: 1px solid #000; white-space: nowrap;">Sakit</td>
                            <td width="5%" style="padding: 6px 0; border: 1px solid #000;" class="text-center">:</td>
                            <td width="35%" style="padding: 6px 10px; border: 1px solid #000;" class="text-center"><?= $sakit ?> hari</td>
                        </tr>
                        <tr>
                            <td style="padding: 6px 10px; border: 1px solid #000; white-space: nowrap;">Izin</td>
                            <td style="padding: 6px 0; border: 1px solid #000;" class="text-center">:</td>
                            <td class="text-center" style="padding: 6px 10px; border: 1px solid #000;"><?= $izin ?> hari</td>
                        </tr>
                        <tr>
                            <td style="padding: 6px 10px; border: 1px solid #000; white-space: nowrap;">Tanpa Keterangan</td>
                            <td style="padding: 6px 0; border: 1px solid #000;" class="text-center">:</td>
                            <td class="text-center" style="padding: 6px 10px; border: 1px solid #000;"><?= $alpa ?> hari</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Catatan Wali Kelas -->
            <div class="col-md-7 col-7">
                <table class="table table-bordered table-print-style h-100 no-datatable" style="border: 1px solid #000;">
                    <thead>
                        <tr class="table-light">
                            <th class="fw-bold text-center" style="font-weight: bold; border: 1px solid #000;">Catatan Wali Kelas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="height: 65px; padding: 10px; vertical-align: top; font-style: italic; font-size: 10pt; line-height: 1.4; border: 1px solid #000;">
                                <?= !empty($catatan_wali) ? nl2br(htmlspecialchars($catatan_wali)) : 'Belum ada catatan dari Wali Kelas.' ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Keterangan Kenaikan Kelas (Semester 2 Only) -->
        <?php if ($semester == 2): ?>
            <div class="mt-3" style="font-family: 'Times New Roman', Times, serif;">
                <table class="table table-bordered table-print-style no-datatable" style="border: 1px solid #000;">
                    <tbody>
                        <tr>
                            <td style="padding: 10px 12px; font-weight: bold; font-size: 11pt; border: 1px solid #000;" class="text-center">
                                <?php
                                $status_str = 'Keterangan Kenaikan Kelas : ';
                                if (($status_kenaikan ?? '') == 'Naik' && !empty($kelas_tujuan_nama)) {
                                    $status_str .= 'Naik ke kelas <strong style="text-decoration: underline;">' . htmlspecialchars($kelas_tujuan_nama) . '</strong>';
                                } elseif (($status_kenaikan ?? '') == 'Tinggal') {
                                    $status_str .= 'Tinggal di kelas <strong style="text-decoration: underline;">' . htmlspecialchars($kelas['nama_kelas']) . '</strong>';
                                } elseif (($status_kenaikan ?? '') == 'Lulus') {
                                    $status_str .= 'Dinyatakan <strong style="text-decoration: underline;">Lulus</strong>';
                                } elseif (($status_kenaikan ?? '') == 'Tidak Lulus') {
                                    $status_str .= 'Dinyatakan <strong style="text-decoration: underline;">Tidak Lulus</strong>';
                                } else {
                                    $status_str .= 'Naik / Tidak Naik ke kelas ......................';
                                }
                                echo $status_str;
                                ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Tanggapan Orang Tua -->
        <div class="mt-3 d-none d-print-block" style="font-family: 'Times New Roman', Times, serif;">
            <table class="table table-bordered table-print-style no-datatable" style="border: 1px solid #000;">
                <thead>
                    <tr class="table-light">
                        <th class="fw-bold text-center" style="font-weight: bold; padding: 6px 10px; border: 1px solid #000;">Tanggapan Orang Tua/Wali Murid</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="height: 75px; border: 1px solid #000;"></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Tanda Tangan & Tanggal -->
        <div class="mt-4" style="font-family: 'Times New Roman', Times, serif; font-size: 11pt;">
            <div class="row text-center">
                <div class="col-4 col-sm-4">
                    <div>&nbsp;</div>
                    <div>Orang Tua/Wali Murid</div>
                    <div style="margin-top: 60px;" class="fw-bold">....................................</div>
                </div>
                <div class="col-4 col-sm-4">
                    <div>&nbsp;</div>
                    <div>Wali Kelas</div>
                    <div style="margin-top: 60px;" class="fw-bold text-decoration-underline"><?= htmlspecialchars($nama_wali) ?></div>
                    <div class="small">NIP. <?= htmlspecialchars($nip_wali ?: '-') ?></div>
                </div>
                <div class="col-4 col-sm-4">
                    <div><?= htmlspecialchars($tempat_rapor) ?>, <?= format_tanggal_indonesia($tanggal_rapor) ?></div>
                    <div>Kepala Sekolah</div>
                    <div style="margin-top: 60px;" class="fw-bold text-decoration-underline"><?= htmlspecialchars($instansi['kepala_sekolah'] ?? '-') ?></div>
                    <div class="small">NIP. <?= htmlspecialchars($instansi['nip_kepala_sekolah'] ?: '-') ?></div>
                </div>
            </div>
        </div>

    </div>
</div>

<style>
    @media print {
        @page {
            size: A4;
            margin: 0;
        }
        html, body {
            background: white !important;
            color: black !important;
            font-size: 11pt !important;
            font-family: 'Times New Roman', Times, serif !important;
            padding: 15mm !important;
            margin: 0 !important;
        }
        .sidebar, .top-navbar, .btn, form, .footer-bar, .d-print-none,
        .dataTables_wrapper, .dataTables_length, .dataTables_filter, .dataTables_info, .dataTables_paginate {
            display: none !important;
        }
        .main-content {
            margin-left: 0 !important;
            padding: 0 !important;
        }
        .content-area {
            padding: 0 !important;
        }
        .card {
            border: none !important;
            box-shadow: none !important;
            margin-bottom: 10px !important;
            background-color: transparent !important;
        }
        .table-print-style {
            width: 100% !important;
            border-collapse: collapse !important;
            border: 1px solid #000 !important;
            margin-bottom: 15px !important;
        }
        .table-print-style th, .table-print-style td {
            border: 1px solid #000 !important;
            padding: 6px 8px !important;
            background-color: transparent !important;
            color: #000 !important;
        }
        .border-print {
            border: 1px solid #000 !important;
            padding: 10px !important;
            border-radius: 0px !important;
        }
        .col-md-8 {
            width: 100% !important;
            flex: 0 0 100% !important;
            max-width: 100% !important;
        }
    }
</style>

<?php include 'layouts/footer.php'; ?>
