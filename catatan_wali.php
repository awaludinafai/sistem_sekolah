<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'waka', 'tendik', 'guru']);

$role = $_SESSION['role'];
$is_admin_or_staff = in_array($role, ['admin', 'kepsek', 'kurikulum', 'waka', 'tendik']);
$my_classes = [];
$guru_id = 0;

if ($is_admin_or_staff) {
    // Admin & Staff can see all classes
    $kelas_res = $koneksi->query("SELECT id, nama_kelas FROM kelas ORDER BY tingkat ASC, nama_kelas ASC");
    while ($k = $kelas_res->fetch_assoc()) {
        $my_classes[] = $k;
    }
} else {
    // Guru can only see classes they manage as Wali Kelas
    $stmt_guru = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmt_guru->bind_param("i", $_SESSION['user_id']);
    $stmt_guru->execute();
    $guru = $stmt_guru->get_result()->fetch_assoc();
    
    if (!$guru) {
        include 'layouts/header.php';
        include 'layouts/sidebar.php';
        echo "<div class='alert alert-warning m-4'>Akun Anda belum ditautkan dengan data Guru.</div>";
        include 'layouts/footer.php';
        exit;
    }
    
    $guru_id = $guru['id'];
    $kelas_res = $koneksi->query("SELECT id, nama_kelas FROM kelas WHERE wali_kelas_id = $guru_id ORDER BY tingkat ASC, nama_kelas ASC");
    while ($k = $kelas_res->fetch_assoc()) {
        $my_classes[] = $k;
    }
}

if (count($my_classes) == 0) {
    include 'layouts/header.php';
    include 'layouts/sidebar.php';
    echo "<div class='alert alert-danger m-4'><i class='fas fa-exclamation-triangle me-2'></i> " . ($is_admin_or_staff ? "Belum ada data kelas terdaftar." : "Anda tidak memiliki jabatan sebagai Wali Kelas.") . "</div>";
    include 'layouts/footer.php';
    exit;
}

// Menentukan kelas yang aktif dari GET atau default ke kelas pertama
$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : $my_classes[0]['id'];

// Validasi kepemilikan kelas yang terpilih
$is_valid_class = false;
$nama_kelas = '';
foreach ($my_classes as $kc) {
    if ($kc['id'] == $kelas_id) {
        $is_valid_class = true;
        $nama_kelas = $kc['nama_kelas'];
        break;
    }
}
if (!$is_valid_class) {
    $kelas_id = $my_classes[0]['id'];
    $nama_kelas = $my_classes[0]['nama_kelas'];
}

// Filter semester dan tahun ajaran
$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;
$tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;

// Proses Simpan Catatan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_catatan'])) {
    $p_semester = (int)$_POST['semester'];
    $p_tahun_ajaran = bersihkan_input($_POST['tahun_ajaran']);
    $p_kelas_id = (int)$_POST['kelas_id'];
    
    // Validasi kepemilikan kelas untuk keamanan jika bukan admin/staff
    $is_authorized = false;
    if ($is_admin_or_staff) {
        $is_authorized = true;
    } else {
        $check_own = $koneksi->query("SELECT id FROM kelas WHERE id = $p_kelas_id AND wali_kelas_id = $guru_id");
        if ($check_own && $check_own->num_rows > 0) {
            $is_authorized = true;
        }
    }
    
    if ($is_authorized) {
        if (isset($_POST['catatan']) && is_array($_POST['catatan'])) {
            foreach ($_POST['catatan'] as $siswa_id => $catatan) {
                $siswa_id = (int)$siswa_id;
                $catatan = bersihkan_input($catatan);
                $catatan_kokurikuler = isset($_POST['catatan_kokurikuler'][$siswa_id]) ? bersihkan_input($_POST['catatan_kokurikuler'][$siswa_id]) : '';
                $sakit = isset($_POST['sakit'][$siswa_id]) ? (int)$_POST['sakit'][$siswa_id] : 0;
                $izin = isset($_POST['izin'][$siswa_id]) ? (int)$_POST['izin'][$siswa_id] : 0;
                $alpa = isset($_POST['alpa'][$siswa_id]) ? (int)$_POST['alpa'][$siswa_id] : 0;
                
                $stmt = $koneksi->prepare("
                    INSERT INTO catatan_wali (siswa_id, kelas_id, semester, tahun_ajaran, catatan, catatan_kokurikuler, sakit, izin, alpa) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) 
                    ON DUPLICATE KEY UPDATE 
                        catatan = ?,
                        catatan_kokurikuler = ?,
                        sakit = ?,
                        izin = ?,
                        alpa = ?
                ");
                $stmt->bind_param("iiisssiiissiii", 
                    $siswa_id, $p_kelas_id, $p_semester, $p_tahun_ajaran, $catatan, $catatan_kokurikuler, $sakit, $izin, $alpa,
                    $catatan, $catatan_kokurikuler, $sakit, $izin, $alpa
                );
                $stmt->execute();
            }
        }
        header("Location: catatan_wali.php?kelas_id=$p_kelas_id&semester=$p_semester&tahun_ajaran=" . urlencode($p_tahun_ajaran) . "&msg=saved");
        exit;
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Ambil siswa aktif dan catatan wali kelasnya (jika sudah ada)
$students = [];
$s_query = "
    SELECT s.id, s.nama, s.nisn, s.photo, cw.catatan, cw.catatan_kokurikuler, cw.sakit, cw.izin, cw.alpa, cw.status_kenaikan, cw.kelas_tujuan_id 
    FROM siswa s
    LEFT JOIN catatan_wali cw ON s.id = cw.siswa_id AND cw.kelas_id = s.kelas_id AND cw.semester = $semester AND cw.tahun_ajaran = '$tahun_ajaran'
    WHERE s.kelas_id = $kelas_id AND s.status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi')
    ORDER BY s.nama ASC
";
$s_res = $koneksi->query($s_query);
if ($s_res) {
    while ($row = $s_res->fetch_assoc()) {
        $students[] = $row;
    }
}

// Ambil daftar semua kelas untuk dropdown kenaikan kelas
$all_kelas = [];
$ak_res = $koneksi->query("SELECT id, nama_kelas FROM kelas ORDER BY tingkat ASC, nama_kelas ASC");
while ($ak = $ak_res->fetch_assoc()) {
    $all_kelas[] = $ak;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-0 text-secondary fw-bold">Catatan Wali Kelas</h3>
        <p class="mb-0 text-muted">Kelas: <strong><?= htmlspecialchars($nama_kelas) ?></strong></p>
    </div>
</div>

<?php if(isset($_GET['msg']) && $_GET['msg'] == 'saved'): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4">
        <i class="fas fa-check-circle me-1"></i> Catatan wali kelas berhasil disimpan!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filter Card -->
<div class="card card-custom mb-4 border-0 shadow-sm">
    <div class="card-body-custom py-3">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted">Pilih Kelas</label>
                <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($my_classes as $kc): ?>
                        <option value="<?= $kc['id'] ?>" <?= $kelas_id == $kc['id'] ? 'selected' : '' ?>><?= htmlspecialchars($kc['nama_kelas']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted">Semester</label>
                <select name="semester" class="form-select" onchange="this.form.submit()">
                    <option value="1" <?= $semester == 1 ? 'selected' : '' ?>>1 (Ganjil)</option>
                    <option value="2" <?= $semester == 2 ? 'selected' : '' ?>>2 (Genap)</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold text-muted">Tahun Ajaran</label>
                <select name="tahun_ajaran" class="form-select" onchange="this.form.submit()">
                    <?php
                    $ta_res = $koneksi->query("SELECT DISTINCT tahun_ajaran FROM tahun_pelajaran ORDER BY tahun_ajaran DESC");
                    while($t = $ta_res->fetch_assoc()) {
                        $sel = ($tahun_ajaran == $t['tahun_ajaran']) ? 'selected' : '';
                        echo "<option value='{$t['tahun_ajaran']}' $sel>{$t['tahun_ajaran']}</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i> Filter</button>
            </div>
        </form>
    </div>
</div>

<!-- Info Banner -->
<div class="alert alert-info border-0 shadow-sm mb-4">
    <div class="d-flex align-items-center">
        <i class="fas fa-info-circle fa-2x me-3 text-info"></i>
        <div>
            <h6 class="fw-bold mb-1">Informasi Pengisian Catatan & Kenaikan Kelas</h6>
            <p class="mb-0 text-muted" style="font-size: 0.9rem;">
                Halaman ini digunakan untuk menginput <strong>Catatan Wali Kelas</strong> dan <strong>Catatan Kokurikuler (P5)</strong>.
                Keterangan kenaikan kelas pada rapor Semester 2 akan diambil secara otomatis berdasarkan status di menu <strong>Kenaikan Kelas</strong> atau <strong>Kelulusan/Mutasi</strong>.
            </p>
        </div>
    </div>
</div>

<!-- Input Form -->
<form method="POST">
    <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
    <input type="hidden" name="semester" value="<?= $semester ?>">
    <input type="hidden" name="tahun_ajaran" value="<?= htmlspecialchars($tahun_ajaran) ?>">

    <?php if (count($students) > 0): ?>
        <?php 
        $student_ids = array_column($students, 'id');
        $student_ids_str = implode(',', $student_ids);
        ?>
        <div class="mb-3 text-end">
            <a href="nilai_rapor_cetak_massal.php?siswa_ids=<?= $student_ids_str ?>&kelas_id=<?= $kelas_id ?>&semester=<?= $semester ?>&tahun_ajaran=<?= urlencode($tahun_ajaran) ?>" target="_blank" class="btn btn-warning text-dark fw-bold px-4 py-2 shadow-sm">
                <i class="fas fa-print me-1"></i> Cetak Rapor Massal Kelas
            </a>
        </div>
    <?php endif; ?>

    <div class="card card-custom border-0 shadow-sm">
        <div class="card-body-custom p-0">
            <div class="table-responsive">
                <table class="table no-datatable table-hover table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="5%" class="text-center">No</th>
                            <th width="8%" class="text-center">Foto</th>
                            <th width="10%">NISN</th>
                            <th width="20%">Nama Siswa</th>
                            <th width="20%">Catatan Wali Kelas</th>
                            <th width="20%">Catatan Kokurikuler (P5)</th>
                            <th width="12%" class="text-center">Kehadiran (S/I/A)</th>
                            <th width="5%" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($students) > 0): $no=1; foreach($students as $s): ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td class="text-center">
                                <?php if($s['photo']): ?>
                                    <img src="uploads/siswa/<?= htmlspecialchars($s['photo']) ?>" alt="Foto" width="45" height="45" class="rounded-circle object-fit-cover shadow-sm">
                                <?php else: ?>
                                    <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto shadow-sm" style="width: 45px; height: 45px;">
                                        <i class="fas fa-user"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($s['nisn']) ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($s['nama']) ?></td>
                            <td>
                                <textarea name="catatan[<?= $s['id'] ?>]" class="form-control" rows="2" placeholder="Masukkan catatan wali kelas mengenai perkembangan siswa ini..."><?= htmlspecialchars($s['catatan'] ?? '') ?></textarea>
                            </td>
                            <td>
                                <textarea name="catatan_kokurikuler[<?= $s['id'] ?>]" class="form-control" rows="2" placeholder="Masukkan catatan kokurikuler (P5) mengenai proyek siswa ini..."><?= htmlspecialchars($s['catatan_kokurikuler'] ?? '') ?></textarea>
                            </td>
                            <td>
                                <div class="d-flex gap-1 justify-content-center">
                                    <div style="width: 32%;" title="Sakit">
                                        <input type="number" name="sakit[<?= $s['id'] ?>]" class="form-control form-control-sm px-1 text-center" min="0" placeholder="S" value="<?= $s['sakit'] ?? 0 ?>">
                                    </div>
                                    <div style="width: 32%;" title="Izin">
                                        <input type="number" name="izin[<?= $s['id'] ?>]" class="form-control form-control-sm px-1 text-center" min="0" placeholder="I" value="<?= $s['izin'] ?? 0 ?>">
                                    </div>
                                    <div style="width: 32%;" title="Alpa">
                                        <input type="number" name="alpa[<?= $s['id'] ?>]" class="form-control form-control-sm px-1 text-center" min="0" placeholder="A" value="<?= $s['alpa'] ?? 0 ?>">
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <a href="nilai_siswa.php?siswa_id=<?= $s['id'] ?>&kelas_id=<?= $kelas_id ?>&semester=<?= $semester ?>&tahun_ajaran=<?= urlencode($tahun_ajaran) ?>" target="_blank" class="btn btn-sm btn-warning text-white fw-bold" title="Cetak Rapor Siswa">
                                    <i class="fas fa-print"></i> Rapor
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="fas fa-info-circle me-1"></i> Tidak ada siswa aktif di kelas ini.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3 text-end mb-5">
        <button type="submit" name="simpan_catatan" class="btn btn-success fw-bold px-4 py-2 text-white shadow-sm" <?= count($students) == 0 ? 'disabled' : '' ?>>
            <i class="fas fa-save me-1"></i> Simpan Catatan
        </button>
    </div>
</form>

<?php include 'layouts/footer.php'; ?>
