<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru']);

$role = $_SESSION['role'];
$is_admin_or_staff = in_array($role, ['admin', 'kepsek', 'kurikulum', 'waka', 'tendik']);
$my_classes = [];

if ($is_admin_or_staff) {
    $kelas_res = $koneksi->query("SELECT id, nama_kelas, tingkat FROM kelas ORDER BY tingkat ASC, nama_kelas ASC");
    while ($k = $kelas_res->fetch_assoc()) {
        $my_classes[] = $k;
    }
} else {
    $stmt_guru = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmt_guru->bind_param("i", $_SESSION['user_id']);
    $stmt_guru->execute();
    $guru = $stmt_guru->get_result()->fetch_assoc();
    $guru_id = $guru ? $guru['id'] : 0;
    if ($guru_id > 0) {
        $kelas_res = $koneksi->query("SELECT id, nama_kelas, tingkat FROM kelas WHERE wali_kelas_id = $guru_id ORDER BY tingkat ASC, nama_kelas ASC");
        while ($k = $kelas_res->fetch_assoc()) {
            $my_classes[] = $k;
        }
    }
}

if (count($my_classes) == 0) {
    include 'layouts/header.php';
    include 'layouts/sidebar.php';
    echo "<div class='alert alert-danger m-4'><i class='fas fa-exclamation-triangle me-2'></i> " . ($is_admin_or_staff ? "Belum ada data kelas terdaftar." : "Anda tidak memiliki jabatan sebagai Wali Kelas.") . "</div>";
    include 'layouts/footer.php';
    exit;
}

$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : $my_classes[0]['id'];
$is_valid_class = false;
foreach ($my_classes as $c) {
    if ($c['id'] == $kelas_id) {
        $is_valid_class = true;
        break;
    }
}
if (!$is_valid_class) {
    $kelas_id = $my_classes[0]['id'];
}

$tipe = isset($_GET['tipe']) ? $_GET['tipe'] : 'bulanan';
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m'); // format YYYY-MM
$tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;
$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;

include 'layouts/header.php';
include 'layouts/sidebar.php';

$kelases = $my_classes;

$siswas = [];
if ($kelas_id > 0) {
    if ($tipe === 'semester') {
        $year_parts = explode('/', $tahun_ajaran);
        $year1 = (int)$year_parts[0];
        $year2 = isset($year_parts[1]) ? (int)$year_parts[1] : ($year1 + 1);
        if ($semester === 1) {
            $cond_date = "a.tanggal >= '$year1-07-01' AND a.tanggal <= '$year1-12-31'";
        } else {
            $cond_date = "a.tanggal >= '$year2-01-01' AND a.tanggal <= '$year2-06-30'";
        }
    } else {
        $cond_date = "DATE_FORMAT(a.tanggal, '%Y-%m') = '$bulan'";
    }

    // Ambil data siswa dan rekap absensinya
    $query = "
        SELECT 
            s.id, s.nisn, s.nama, s.jenis_kelamin,
            SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) as total_hadir,
            SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) as total_sakit,
            SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) as total_izin,
            SUM(CASE WHEN a.status = 'Alpa' THEN 1 ELSE 0 END) as total_alpa
        FROM siswa s
        LEFT JOIN absensi a ON s.id = a.siswa_id AND $cond_date
        WHERE s.kelas_id = $kelas_id
        GROUP BY s.id
        ORDER BY s.nama ASC
    ";
    $s_res = $koneksi->query($query);
    while ($s = $s_res->fetch_assoc()) $siswas[] = $s;
}

if ($tipe === 'semester') {
    $periode_str = "Semester " . ($semester == 1 ? '1 (Ganjil)' : '2 (Genap)') . " TA " . htmlspecialchars($tahun_ajaran);
} else {
    // Convert YYYY-MM to readable string
    $bulan_str = date('F Y', strtotime($bulan . '-01'));
    $bulan_indo = [
        'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
        'April' => 'April', 'May' => 'Mei', 'June' => 'Juni',
        'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September',
        'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'
    ];
    $periode_str = strtr($bulan_str, $bulan_indo);
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold"><?= $tipe === 'semester' ? 'Rekapitulasi Absensi Semester' : 'Rekapitulasi Absensi Bulanan' ?></h3>
    <div>
        <?php if($kelas_id > 0): ?>
        <a href="export_excel.php?type=absensi_rekap&kelas_id=<?= $kelas_id ?>&tipe=<?= urlencode($tipe) ?>&bulan=<?= urlencode($bulan) ?>&tahun_ajaran=<?= urlencode($tahun_ajaran) ?>&semester=<?= $semester ?>" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <?php endif; ?>
        <a href="absensi.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Kembali ke Input Absen
        </a>
    </div>
</div>

<div class="card card-custom mb-4">
    <div class="card-body-custom">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label fw-bold">Tipe Rekap</label>
                <select name="tipe" id="tipe_filter" class="form-select" onchange="toggleFilterInputs()">
                    <option value="bulanan" <?= $tipe == 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                    <option value="semester" <?= $tipe == 'semester' ? 'selected' : '' ?>>Semester</option>
                </select>
            </div>
            
            <div class="col-md-3" id="input_bulanan_wrapper">
                <label class="form-label fw-bold">Bulan & Tahun</label>
                <input type="month" name="bulan" class="form-control" value="<?= htmlspecialchars($bulan) ?>">
            </div>
            
            <div class="col-md-4" id="input_semester_wrapper" style="display:none;">
                <div class="row g-2">
                    <div class="col-7">
                        <label class="form-label fw-bold">Tahun Pelajaran</label>
                        <select name="tahun_ajaran" class="form-select">
                            <?php
                            $tahun_res = $koneksi->query("SELECT DISTINCT tahun_ajaran FROM tahun_pelajaran ORDER BY tahun_ajaran DESC");
                            $years_exist = [];
                            while ($t = $tahun_res->fetch_assoc()) {
                                $years_exist[] = $t['tahun_ajaran'];
                            }
                            if (empty($years_exist)) $years_exist[] = $tahun_ajaran_aktif;
                            foreach ($years_exist as $tp_val):
                            ?>
                                <option value="<?= htmlspecialchars($tp_val) ?>" <?= $tahun_ajaran == $tp_val ? 'selected' : '' ?>><?= htmlspecialchars($tp_val) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label fw-bold">Semester</label>
                        <select name="semester" class="form-select">
                            <option value="1" <?= $semester == 1 ? 'selected' : '' ?>>1 (Ganjil)</option>
                            <option value="2" <?= $semester == 2 ? 'selected' : '' ?>>2 (Genap)</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <label class="form-label fw-bold">Pilih Kelas</label>
                <select name="kelas_id" class="form-select" required>
                    <option value="">-- Pilih Kelas --</option>
                    <?php foreach($kelases as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= $kelas_id == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kelas']) ?> (Tingkat <?= $k['tingkat'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i> Rekap</button>
            </div>
        </form>
    </div>
</div>

<?php if($kelas_id > 0): ?>
<div class="card card-custom">
    <div class="card-header-custom d-flex justify-content-between align-items-center">
        <span><i class="fas fa-chart-bar me-2 text-primary"></i> Rekap Kehadiran - <strong><?= $periode_str ?></strong></span>
        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary d-print-none"><i class="fas fa-print me-1"></i> Cetak Laporan</button>
    </div>
    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-hover table-bordered table-striped align-middle mb-0">
                <thead class="table-primary text-center align-middle">
                    <tr>
                        <th rowspan="2" width="5%">No</th>
                        <th rowspan="2" width="15%" class="text-start">NISN</th>
                        <th rowspan="2" width="40%" class="text-start">Nama Siswa</th>
                        <th rowspan="2" width="5%">L/P</th>
                        <th colspan="4">Total Kehadiran</th>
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
                        $total_hari = $s['total_hadir'] + $s['total_sakit'] + $s['total_izin'] + $s['total_alpa'];
                        $persen = $total_hari > 0 ? round(($s['total_hadir'] / $total_hari) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><?= htmlspecialchars($s['nisn']) ?></td>
                        <td class="fw-bold"><?= htmlspecialchars($s['nama']) ?></td>
                        <td class="text-center"><?= $s['jenis_kelamin'] == 'Laki-laki' ? 'L' : 'P' ?></td>
                        <td class="text-center fw-bold text-success"><?= $s['total_hadir'] ?></td>
                        <td class="text-center fw-bold text-info"><?= $s['total_sakit'] ?></td>
                        <td class="text-center fw-bold text-warning"><?= $s['total_izin'] ?></td>
                        <td class="text-center fw-bold text-danger"><?= $s['total_alpa'] ?></td>
                        <td class="text-center">
                            <?php if($total_hari == 0): ?>
                                <span class="badge bg-secondary">N/A</span>
                            <?php else: ?>
                                <span class="badge <?= $persen >= 80 ? 'bg-success' : ($persen >= 60 ? 'bg-warning' : 'bg-danger') ?>"><?= $persen ?>%</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td></tr>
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
