<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'waka', 'tendik', 'guru']);

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;
$tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;
$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;

// Proses Reset Nilai
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_nilai'])) {
    if (has_role_akses(['admin', 'kepsek', 'kurikulum'])) {
        $r_semester = (int)$_POST['r_semester'];
        $r_tahun_ajaran = bersihkan_input($_POST['r_tahun_ajaran']);
        
        $stmt = $koneksi->prepare("DELETE FROM nilai WHERE semester = ? AND tahun_ajaran = ?");
        $stmt->bind_param("is", $r_semester, $r_tahun_ajaran);
        if ($stmt->execute()) {
            $deleted = $stmt->affected_rows;
            header("Location: nilai.php?msg=reset_success&count=$deleted&semester=$semester&tahun_ajaran=" . urlencode($tahun_ajaran));
            exit;
        }
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';


// Ambil kelas & mapel sesuai role
$mapels = [];
if ($role == 'guru') {
    // Guru hanya lihat mapel yang dia ampu
    $g_query = "SELECT id FROM guru WHERE user_id = $user_id";
    $g_res = $koneksi->query($g_query);
    if ($g_res->num_rows > 0) {
        $guru_id = $g_res->fetch_assoc()['id'];
        $where_kelas = $kelas_id > 0 ? "AND k.id = $kelas_id" : "";
        $query = "
            SELECT m.id as mapel_id, m.nama_mapel, k.id as kelas_id, k.nama_kelas, k.tingkat
            FROM mapel m
            JOIN mapel_kelas mk ON m.id = mk.mapel_id
            JOIN kelas k ON mk.kelas_id = k.id
            WHERE m.guru_id = $guru_id $where_kelas
            ORDER BY k.tingkat, k.nama_kelas, m.nama_mapel
        ";
        $m_res = $koneksi->query($query);
        while ($m = $m_res->fetch_assoc()) $mapels[] = $m;
    }
} else {
    // Admin, Kurikulum, Kepsek, Waka, Tendik bisa lihat semua mapel & kelas
    $where_kelas = $kelas_id > 0 ? "WHERE k.id = $kelas_id" : "";
    $query = "
        SELECT m.id as mapel_id, m.nama_mapel, k.id as kelas_id, k.nama_kelas, k.tingkat, g.nama as guru_pengampu
        FROM mapel m
        JOIN mapel_kelas mk ON m.id = mk.mapel_id
        JOIN kelas k ON mk.kelas_id = k.id
        LEFT JOIN guru g ON m.guru_id = g.id
        $where_kelas
        ORDER BY k.tingkat, k.nama_kelas, m.nama_mapel
    ";
    $m_res = $koneksi->query($query);
    while ($m = $m_res->fetch_assoc()) $mapels[] = $m;
}

?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Penilaian (Rapor)</h3>
    <?php if(has_role_akses(['admin', 'kepsek', 'kurikulum'])): ?>
        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#resetModal">
            <i class="fas fa-trash-alt me-1"></i> Bersihkan Nilai
        </button>
    <?php endif; ?>
</div>

<?php if(isset($_GET['msg']) && $_GET['msg'] == 'reset_success'): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Berhasil menghapus/membersihkan <strong><?= (int)$_GET['count'] ?></strong> data nilai untuk semester dan tahun ajaran yang dipilih.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filter Card -->
<div class="card card-custom mb-4 border-0 shadow-sm">
    <div class="card-body-custom py-3">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted">Semester</label>
                <select name="semester" class="form-select" onchange="this.form.submit()">
                    <option value="1" <?= $semester == 1 ? 'selected' : '' ?>>1 (Ganjil)</option>
                    <option value="2" <?= $semester == 2 ? 'selected' : '' ?>>2 (Genap)</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted">Tahun Pelajaran</label>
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
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted">Filter Kelas</label>
                <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                    <option value="0">-- Semua Kelas --</option>
                    <?php
                    // Fetch classes based on role
                    if ($role == 'guru' && isset($guru_id)) {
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
                        while($k = $k_res->fetch_assoc()) {
                            $sel = ($kelas_id == $k['id']) ? 'selected' : '';
                            echo "<option value='{$k['id']}' $sel>{$k['nama_kelas']}</option>";
                        }
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i> Saring Data</button>
            </div>
        </form>
    </div>
</div>

<?php if(has_role_akses(['admin', 'kepsek', 'kurikulum'])): ?>
<div class="mb-4 d-flex justify-content-start align-items-center">
    <?php if($kelas_id > 0): ?>
        <a href="nilai_rekap.php?kelas_id=<?= $kelas_id ?>&semester=<?= $semester ?>&tahun_ajaran=<?= urlencode($tahun_ajaran) ?>" class="btn btn-info text-white">
            <i class="fas fa-chart-bar me-2"></i> Rekap Nilai Kelas
        </a>
    <?php else: ?>
        <button class="btn btn-info text-white" disabled title="Silakan pilih Filter Kelas terlebih dahulu">
            <i class="fas fa-chart-bar me-2"></i> Rekap Nilai Kelas (Pilih Kelas Terlebih Dahulu)
        </button>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="row">
    <?php if(count($mapels) > 0): ?>
        <?php foreach($mapels as $m): ?>
        <div class="col-md-4 col-lg-3 mb-4">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-primary text-white py-3 border-0">
                    <h5 class="card-title mb-0 fw-bold"><?= htmlspecialchars($m['nama_kelas']) ?></h5>
                    <small class="opacity-75">Tingkat <?= htmlspecialchars($m['tingkat']) ?></small>
                </div>
                <div class="card-body">
                    <h6 class="fw-bold text-dark mb-1"><?= htmlspecialchars($m['nama_mapel']) ?></h6>
                    <?php if($role != 'guru'): ?>
                        <p class="text-muted small mb-3"><i class="fas fa-user-tie me-1"></i> <?= htmlspecialchars($m['guru_pengampu'] ?? 'Belum ada guru') ?></p>
                    <?php else: ?>
                        <hr class="mt-2 mb-3">
                    <?php endif; ?>
                    
                    <div class="d-grid gap-2">
                        <?php if(has_role_akses(['admin', 'guru', 'kurikulum'])): ?>
                            <a href="nilai_input.php?kelas_id=<?= $m['kelas_id'] ?>&mapel_id=<?= $m['mapel_id'] ?>&semester=<?= $semester ?>&tahun_ajaran=<?= urlencode($tahun_ajaran) ?>" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-edit me-1"></i> Input Nilai
                            </a>
                        <?php endif; ?>
                        
                        <a href="nilai_rekap_mapel.php?kelas_id=<?= $m['kelas_id'] ?>&mapel_id=<?= $m['mapel_id'] ?>&semester=<?= $semester ?>&tahun_ajaran=<?= urlencode($tahun_ajaran) ?>" class="btn btn-outline-success btn-sm">
                            <i class="fas fa-file-invoice me-1"></i> Rekap Nilai Mapel
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i> Belum ada mata pelajaran yang diampu. Jika Anda guru baru, pastikan Anda sudah didaftarkan pada mata pelajaran di menu Master Data.
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Reset Nilai -->
<div class="modal fade" id="resetModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i> Bersihkan Data Nilai</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted">Pilih Semester dan Tahun Ajaran dari data nilai yang ingin Anda hapus. Tindakan ini <strong>tidak dapat dibatalkan</strong>!</p>
                <div class="mb-3">
                    <label class="form-label fw-bold">Semester</label>
                    <select name="r_semester" class="form-select" required>
                        <option value="1">1 (Ganjil)</option>
                        <option value="2">2 (Genap)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Tahun Ajaran</label>
                    <select name="r_tahun_ajaran" class="form-select" required>
                        <?php
                        $ta_res = $koneksi->query("SELECT DISTINCT tahun_ajaran FROM tahun_pelajaran ORDER BY tahun_ajaran DESC");
                        while($t = $ta_res->fetch_assoc()) {
                            $sel = ($tahun_ajaran_aktif == $t['tahun_ajaran']) ? 'selected' : '';
                            echo "<option value='{$t['tahun_ajaran']}' $sel>{$t['tahun_ajaran']}</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="reset_nilai" class="btn btn-danger" onclick="return confirm('APAKAH ANDA YAKIN INGIN MENGHAPUS SEMUA NILAI PADA TAHUN AJARAN TERSEBUT? Data tidak akan bisa dikembalikan.');">Ya, Bersihkan</button>
            </div>
        </form>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
