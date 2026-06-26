<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'waka', 'tendik', 'guru']);

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$mapel_id = isset($_GET['mapel_id']) ? (int)$_GET['mapel_id'] : 0;
$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;
$tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;
$tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

if ($kelas_id <= 0 || $mapel_id <= 0) {
    header("Location: absensi_mapel.php");
    exit;
}

// Ambil data mapel & kelas
$mapel_q = $koneksi->query("SELECT * FROM mapel WHERE id = $mapel_id");
$mapel = $mapel_q ? $mapel_q->fetch_assoc() : null;
$kelas_q = $koneksi->query("SELECT * FROM kelas WHERE id = $kelas_id");
$kelas = $kelas_q ? $kelas_q->fetch_assoc() : null;

if (!$mapel || !$kelas) {
    header("Location: absensi_mapel.php");
    exit;
}

// Batasi hak akses guru: hanya boleh menginput nilai mapel yang dia ampu
if ($role == 'guru') {
    $stmt_g = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmt_g->bind_param("i", $_SESSION['user_id']);
    $stmt_g->execute();
    $res_g = $stmt_g->get_result()->fetch_assoc();
    $guru_id = $res_g ? $res_g['id'] : 0;
    
    if ($mapel['guru_id'] != $guru_id) {
        echo "<script>alert('Akses ditolak! Anda hanya dapat mengisi absensi untuk mata pelajaran yang Anda ampu.'); window.location.href='absensi_mapel.php';</script>";
        exit;
    }
}

// POST Handler: Simpan Absensi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_absen'])) {
    $tgl_input = bersihkan_input($_POST['tanggal']);
    
    if (isset($_POST['status']) && is_array($_POST['status'])) {
        foreach ($_POST['status'] as $s_id => $status) {
            $s_id = (int)$s_id;
            $keterangan = isset($_POST['keterangan'][$s_id]) ? bersihkan_input($_POST['keterangan'][$s_id]) : '';
            
            // Insert atau Update Absensi Mapel
            $stmt = $koneksi->prepare("
                INSERT INTO absensi_mapel (tanggal, siswa_id, mapel_id, kelas_id, semester, tahun_ajaran, status, keterangan) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE status = ?, keterangan = ?
            ");
            $stmt->bind_param("siiiisssss", $tgl_input, $s_id, $mapel_id, $kelas_id, $semester, $tahun_ajaran, $status, $keterangan, $status, $keterangan);
            $stmt->execute();
        }
        
        // Redirect dengan pesan sukses
        header("Location: absensi_mapel_input.php?kelas_id=$kelas_id&mapel_id=$mapel_id&semester=$semester&tahun_ajaran=" . urlencode($tahun_ajaran) . "&tanggal=$tgl_input&msg=success");
        exit;
    }
}

// Ambil daftar siswa dan data absensi mapel pada tanggal terpilih
$siswas = [];
$query = "
    SELECT s.id, s.nisn, s.nama, s.jenis_kelamin,
           COALESCE(am.status, 'Hadir') as status_absen,
           am.keterangan
    FROM siswa s
    LEFT JOIN absensi_mapel am ON s.id = am.siswa_id AND am.mapel_id = $mapel_id AND am.tanggal = '$tanggal' AND am.semester = $semester AND am.tahun_ajaran = '$tahun_ajaran'
    WHERE s.kelas_id = $kelas_id
    ORDER BY s.nama ASC
";
$s_res = $koneksi->query($query);
if ($s_res && $s_res->num_rows > 0) {
    while ($s = $s_res->fetch_assoc()) {
        $siswas[] = $s;
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Presensi Mata Pelajaran</h3>
    <a href="absensi_mapel.php?semester=<?= $semester ?>&tahun_ajaran=<?= urlencode($tahun_ajaran) ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
</div>

<?php if(isset($_GET['msg']) && $_GET['msg'] == 'success'): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-1"></i> Presensi siswa berhasil disimpan.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Info Card Mapel -->
<div class="card card-custom mb-4 border-0 shadow-sm">
    <div class="card-body-custom p-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h5 class="fw-bold text-primary mb-1"><?= htmlspecialchars($mapel['nama_mapel']) ?></h5>
                <p class="text-muted mb-0">
                    Kelas: <strong><?= htmlspecialchars($kelas['nama_kelas']) ?></strong> | 
                    Semester: <strong><?= $semester ?> (<?= $semester == 1 ? 'Ganjil' : 'Genap' ?>)</strong> | 
                    Tahun Pelajaran: <strong><?= htmlspecialchars($tahun_ajaran) ?></strong>
                </p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <span class="badge bg-light text-dark p-2 border border-secondary">
                    Bobot Penilaian: <?= (int)$mapel['persen_absen'] ?>%
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Saring Tanggal -->
<div class="card card-custom mb-4 border-0 shadow-sm">
    <div class="card-body-custom py-3">
        <form method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
            <input type="hidden" name="mapel_id" value="<?= $mapel_id ?>">
            <input type="hidden" name="semester" value="<?= $semester ?>">
            <input type="hidden" name="tahun_ajaran" value="<?= htmlspecialchars($tahun_ajaran) ?>">
            <div class="col-md-4">
                <label class="form-label fw-bold text-muted">Tanggal Pertemuan</label>
                <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($tanggal) ?>" required onchange="this.form.submit()">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-calendar-alt me-1"></i> Tampilkan Tanggal</button>
            </div>
        </form>
    </div>
</div>

<div class="card card-custom border-0 shadow-sm">
    <div class="card-header-custom border-bottom py-3 bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold text-secondary">
            <i class="fas fa-users me-2 text-primary"></i> Daftar Hadir Siswa - <?= date('d M Y', strtotime($tanggal)) ?>
        </h5>
    </div>
    <div class="card-body-custom p-4">
        <form method="POST">
            <input type="hidden" name="tanggal" value="<?= htmlspecialchars($tanggal) ?>">
            
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="table-light text-center fw-bold">
                        <tr>
                            <th width="5%">No</th>
                            <th width="15%" class="text-start">NISN</th>
                            <th width="30%" class="text-start">Nama Siswa</th>
                            <th width="8%">L/P</th>
                            <th width="22%">Presensi</th>
                            <th width="20%">Keterangan Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($siswas) > 0): $no=1; foreach($siswas as $s): ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td><?= htmlspecialchars($s['nisn'] ?: '-') ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($s['nama']) ?></td>
                            <td class="text-center"><?= $s['jenis_kelamin'] == 'Laki-laki' ? 'L' : 'P' ?></td>
                            <td>
                                <div class="d-flex justify-content-center gap-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="status[<?= $s['id'] ?>]" id="hadir_<?= $s['id'] ?>" value="Hadir" <?= $s['status_absen'] == 'Hadir' ? 'checked' : '' ?>>
                                        <label class="form-check-label text-success fw-bold" for="hadir_<?= $s['id'] ?>">H</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="status[<?= $s['id'] ?>]" id="sakit_<?= $s['id'] ?>" value="Sakit" <?= $s['status_absen'] == 'Sakit' ? 'checked' : '' ?>>
                                        <label class="form-check-label text-info fw-bold" for="sakit_<?= $s['id'] ?>">S</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="status[<?= $s['id'] ?>]" id="izin_<?= $s['id'] ?>" value="Izin" <?= $s['status_absen'] == 'Izin' ? 'checked' : '' ?>>
                                        <label class="form-check-label text-warning fw-bold" for="izin_<?= $s['id'] ?>">I</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="status[<?= $s['id'] ?>]" id="alpa_<?= $s['id'] ?>" value="Alpa" <?= $s['status_absen'] == 'Alpa' ? 'checked' : '' ?>>
                                        <label class="form-check-label text-danger fw-bold" for="alpa_<?= $s['id'] ?>">A</label>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <input type="text" name="keterangan[<?= $s['id'] ?>]" class="form-control form-control-sm" placeholder="Catatan opsional" value="<?= htmlspecialchars($s['keterangan'] ?? '') ?>">
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if(count($siswas) > 0): ?>
            <div class="text-end mt-4">
                <button type="submit" name="simpan_absen" class="btn btn-primary px-4 fw-bold">
                    <i class="fas fa-save me-1"></i> Simpan Presensi
                </button>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
