<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'waka', 'tendik', 'guru']);

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$mapel_id = isset($_GET['mapel_id']) ? (int)$_GET['mapel_id'] : 0;
$tipe = isset($_GET['tipe']) ? $_GET['tipe'] : 'bulanan';
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m'); // format YYYY-MM
$tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;
$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;

// Dapatkan guru_id jika user adalah guru
$guru_id = 0;
if ($role == 'guru') {
    $g_query = "SELECT id FROM guru WHERE user_id = $user_id";
    $g_res = $koneksi->query($g_query);
    if ($g_res && $g_res->num_rows > 0) {
        $guru_id = $g_res->fetch_assoc()['id'];
    }
}

// Verifikasi hak akses guru ke mapel tertentu
if ($role == 'guru' && $mapel_id > 0) {
    $m_check = $koneksi->query("SELECT id FROM mapel WHERE id = $mapel_id AND guru_id = $guru_id");
    if (!$m_check || $m_check->num_rows == 0) {
        echo "<script>alert('Akses ditolak! Anda hanya dapat melihat rekap absensi untuk mata pelajaran yang Anda ampu.'); window.location.href='absensi_mapel.php';</script>";
        exit;
    }
}

// Ambil daftar kelas untuk filter
$kelases = [];
if ($role == 'guru') {
    $k_res = $koneksi->query("
        SELECT DISTINCT k.id, k.nama_kelas, k.tingkat 
        FROM kelas k
        JOIN mapel_kelas mk ON k.id = mk.kelas_id
        JOIN mapel m ON mk.mapel_id = m.id
        WHERE m.guru_id = $guru_id
        ORDER BY k.tingkat, k.nama_kelas
    ");
} else {
    $k_res = $koneksi->query("SELECT id, nama_kelas, tingkat FROM kelas ORDER BY tingkat, nama_kelas");
}
if ($k_res) {
    while ($k = $k_res->fetch_assoc()) {
        $kelases[] = $k;
    }
}

// Ambil daftar mapel berdasarkan kelas yang dipilih
$mapels = [];
if ($kelas_id > 0) {
    if ($role == 'guru') {
        $m_res = $koneksi->query("
            SELECT m.id, m.nama_mapel 
            FROM mapel m 
            JOIN mapel_kelas mk ON m.id = mk.mapel_id 
            WHERE mk.kelas_id = $kelas_id AND m.guru_id = $guru_id
            ORDER BY m.nama_mapel ASC
        ");
    } else {
        $m_res = $koneksi->query("
            SELECT m.id, m.nama_mapel 
            FROM mapel m 
            JOIN mapel_kelas mk ON m.id = mk.mapel_id 
            WHERE mk.kelas_id = $kelas_id 
            ORDER BY m.nama_mapel ASC
        ");
    }
    if ($m_res) {
        while ($m = $m_res->fetch_assoc()) {
            $mapels[] = $m;
        }
    }
}

// Proses pengambilan data siswa & rekap presensi mapel
$siswas = [];
$mapel_info = null;
$kelas_info = null;
$periode_str = "";

if ($kelas_id > 0 && $mapel_id > 0) {
    // Detail kelas dan mapel
    $mapel_info_q = $koneksi->query("SELECT nama_mapel FROM mapel WHERE id = $mapel_id");
    $mapel_info = $mapel_info_q ? $mapel_info_q->fetch_assoc() : null;
    $kelas_info_q = $koneksi->query("SELECT nama_kelas FROM kelas WHERE id = $kelas_id");
    $kelas_info = $kelas_info_q ? $kelas_info_q->fetch_assoc() : null;

    if ($tipe === 'semester') {
        $year_parts = explode('/', $tahun_ajaran);
        $year1 = (int)$year_parts[0];
        $year2 = isset($year_parts[1]) ? (int)$year_parts[1] : ($year1 + 1);
        if ($semester === 1) {
            $cond_date = "am.tanggal >= '$year1-07-01' AND am.tanggal <= '$year1-12-31'";
        } else {
            $cond_date = "am.tanggal >= '$year2-01-01' AND am.tanggal <= '$year2-06-30'";
        }
        $periode_str = "Semester " . ($semester == 1 ? '1 (Ganjil)' : '2 (Genap)') . " TA " . htmlspecialchars($tahun_ajaran);
    } else {
        $cond_date = "DATE_FORMAT(am.tanggal, '%Y-%m') = '$bulan'";
        
        $bulan_str = date('F Y', strtotime($bulan . '-01'));
        $bulan_indo = [
            'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
            'April' => 'April', 'May' => 'Mei', 'June' => 'Juni',
            'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September',
            'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'
        ];
        $periode_str = strtr($bulan_str, $bulan_indo) . " (TA " . htmlspecialchars($tahun_ajaran) . ")";
    }

    // Query Rekap Kehadiran Mapel per Siswa
    $query = "
        SELECT 
            s.id, s.nisn, s.nama, s.jenis_kelamin,
            SUM(CASE WHEN am.status = 'Hadir' THEN 1 ELSE 0 END) as total_hadir,
            SUM(CASE WHEN am.status = 'Sakit' THEN 1 ELSE 0 END) as total_sakit,
            SUM(CASE WHEN am.status = 'Izin' THEN 1 ELSE 0 END) as total_izin,
            SUM(CASE WHEN am.status = 'Alpa' THEN 1 ELSE 0 END) as total_alpa
        FROM siswa s
        LEFT JOIN absensi_mapel am ON s.id = am.siswa_id AND am.mapel_id = $mapel_id AND am.semester = $semester AND am.tahun_ajaran = '$tahun_ajaran' AND $cond_date
        WHERE s.kelas_id = $kelas_id
        GROUP BY s.id
        ORDER BY s.nama ASC
    ";
    $s_res = $koneksi->query($query);
    if ($s_res) {
        while ($s = $s_res->fetch_assoc()) {
            $siswas[] = $s;
        }
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold"><?= $tipe === 'semester' ? 'Rekap Absensi Mapel Semester' : 'Rekap Absensi Mapel Bulanan' ?></h3>
    <div>
        <?php if($kelas_id > 0 && $mapel_id > 0): ?>
        <a href="export_excel.php?type=absensi_mapel_rekap&kelas_id=<?= $kelas_id ?>&mapel_id=<?= $mapel_id ?>&tipe=<?= urlencode($tipe) ?>&bulan=<?= urlencode($bulan) ?>&tahun_ajaran=<?= urlencode($tahun_ajaran) ?>&semester=<?= $semester ?>" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <?php endif; ?>
        <a href="absensi_mapel.php?semester=<?= $semester ?>&tahun_ajaran=<?= urlencode($tahun_ajaran) ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Kembali ke Menu Mapel
        </a>
    </div>
</div>

<!-- Filter Card -->
<div class="card card-custom mb-4 border-0 shadow-sm">
    <div class="card-body-custom py-3">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label fw-bold text-muted">Tipe Rekap</label>
                <select name="tipe" id="tipe_filter" class="form-select" onchange="toggleFilterInputs()">
                    <option value="bulanan" <?= $tipe == 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                    <option value="semester" <?= $tipe == 'semester' ? 'selected' : '' ?>>Semester</option>
                </select>
            </div>
            
            <div class="col-md-3" id="input_bulanan_wrapper">
                <label class="form-label fw-bold text-muted">Bulan & Tahun</label>
                <input type="month" name="bulan" class="form-control" value="<?= htmlspecialchars($bulan) ?>">
            </div>
            
            <div class="col-md-4" id="input_semester_wrapper" style="display:none;">
                <div class="row g-2">
                    <div class="col-7">
                        <label class="form-label fw-bold text-muted">Tahun Pelajaran</label>
                        <select name="tahun_ajaran" class="form-select">
                            <?php
                            $tahun_res = $koneksi->query("SELECT DISTINCT tahun_ajaran FROM tahun_pelajaran ORDER BY tahun_ajaran DESC");
                            $years_exist = [];
                            if ($tahun_res) {
                                while ($t = $tahun_res->fetch_assoc()) {
                                    $years_exist[] = $t['tahun_ajaran'];
                                }
                            }
                            if (empty($years_exist)) $years_exist[] = $tahun_ajaran_aktif;
                            foreach ($years_exist as $tp_val):
                            ?>
                                <option value="<?= htmlspecialchars($tp_val) ?>" <?= $tahun_ajaran == $tp_val ? 'selected' : '' ?>><?= htmlspecialchars($tp_val) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label fw-bold text-muted">Semester</label>
                        <select name="semester" class="form-select">
                            <option value="1" <?= $semester == 1 ? 'selected' : '' ?>>1 (Ganjil)</option>
                            <option value="2" <?= $semester == 2 ? 'selected' : '' ?>>2 (Genap)</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="col-md-2">
                <label class="form-label fw-bold text-muted">Pilih Kelas</label>
                <select name="kelas_id" class="form-select" onchange="this.form.submit()" required>
                    <option value="">-- Pilih Kelas --</option>
                    <?php foreach($kelases as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= $kelas_id == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kelas']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted">Mata Pelajaran</label>
                <select name="mapel_id" class="form-select" required>
                    <option value="">-- Pilih Mapel --</option>
                    <?php foreach($mapels as $m): ?>
                        <option value="<?= $m['id'] ?>" <?= $mapel_id == $m['id'] ? 'selected' : '' ?>><?= htmlspecialchars($m['nama_mapel']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i> Rekap</button>
            </div>
        </form>
    </div>
</div>

<?php if($kelas_id > 0 && $mapel_id > 0 && $mapel_info && $kelas_info): ?>
<div class="card card-custom border-0 shadow-sm">
    <div class="card-header-custom d-flex justify-content-between align-items-center">
        <span>
            <i class="fas fa-chart-bar me-2 text-primary"></i> 
            Rekap Presensi: <strong><?= htmlspecialchars($mapel_info['nama_mapel']) ?></strong> 
            (Kelas: <strong><?= htmlspecialchars($kelas_info['nama_kelas']) ?></strong>) - 
            <strong><?= $periode_str ?></strong>
        </span>
        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary d-print-none"><i class="fas fa-print me-1"></i> Cetak Laporan</button>
    </div>
    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-hover table-bordered table-striped align-middle mb-0">
                <thead class="table-primary text-center align-middle">
                    <tr>
                        <th rowspan="2" width="5%">No</th>
                        <th rowspan="2" width="15%" class="text-start">NISN</th>
                        <th rowspan="2" width="35%" class="text-start">Nama Siswa</th>
                        <th rowspan="2" width="5%">L/P</th>
                        <th colspan="4">Total Kehadiran Mapel</th>
                        <th rowspan="2" width="10%">Total Pertemuan</th>
                        <th rowspan="2" width="10%">Persentase Hadir</th>
                    </tr>
                    <tr>
                        <th width="5%" class="text-success" title="Hadir">H</th>
                        <th width="5%" class="text-info" title="Sakit">S</th>
                        <th width="5%" class="text-warning" title="Izin">I</th>
                        <th width="5%" class="text-danger" title="Alpa">A</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($siswas) > 0): $no=1; foreach($siswas as $s): 
                        $total_pertemuan = $s['total_hadir'] + $s['total_sakit'] + $s['total_izin'] + $s['total_alpa'];
                        $persen = $total_pertemuan > 0 ? round(($s['total_hadir'] / $total_pertemuan) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><?= htmlspecialchars($s['nisn']) ?></td>
                        <td class="fw-bold"><?= htmlspecialchars($s['nama']) ?></td>
                        <td class="text-center"><?= $s['jenis_kelamin'] == 'Laki-laki' ? 'L' : 'P' ?></td>
                        <td class="text-center fw-bold text-success"><?= (int)$s['total_hadir'] ?></td>
                        <td class="text-center fw-bold text-info"><?= (int)$s['total_sakit'] ?></td>
                        <td class="text-center fw-bold text-warning"><?= (int)$s['total_izin'] ?></td>
                        <td class="text-center fw-bold text-danger"><?= (int)$s['total_alpa'] ?></td>
                        <td class="text-center fw-bold"><?= $total_pertemuan ?></td>
                        <td class="text-center">
                            <?php if($total_pertemuan == 0): ?>
                                <span class="badge bg-secondary">N/A</span>
                            <?php else: ?>
                                <span class="badge <?= $persen >= 80 ? 'bg-success' : ($persen >= 60 ? 'bg-warning' : 'bg-danger') ?>"><?= $persen ?>%</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    @media print {
        body * { visibility: hidden; }
        .card-custom, .card-custom * { visibility: visible; }
        .card-custom { position: absolute; left: 0; top: 0; width: 100%; border: none; box-shadow: none; }
        .sidebar, .top-navbar, .btn, form { display: none !important; }
        table { border-collapse: collapse !important; width: 100% !important; }
        table, th, td { border: 1px solid black !important; }
    }
</style>
<?php else: ?>
<div class="alert alert-info">
    <i class="fas fa-info-circle me-2"></i> Silakan pilih Kelas, Mata Pelajaran, dan Periode Rekap lalu klik tombol <strong>Rekap</strong> untuk menampilkan data.
</div>
<?php endif; ?>

<script>
function toggleFilterInputs() {
    var tipe = document.getElementById('tipe_filter').value;
    if (tipe === 'semester') {
        document.getElementById('input_bulanan_wrapper').style.display = 'none';
        document.getElementById('input_semester_wrapper').style.display = 'block';
    } else {
        document.getElementById('input_bulanan_wrapper').style.display = 'block';
        document.getElementById('input_semester_wrapper').style.display = 'none';
    }
}
document.addEventListener('DOMContentLoaded', toggleFilterInputs);
</script>

<?php include 'layouts/footer.php'; ?>
