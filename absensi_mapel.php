<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'waka', 'tendik', 'guru']);

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;
$tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;
$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;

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
            SELECT m.id as mapel_id, m.nama_mapel, k.id as kelas_id, k.nama_kelas, k.tingkat, m.persen_absen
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
        SELECT m.id as mapel_id, m.nama_mapel, k.id as kelas_id, k.nama_kelas, k.tingkat, m.persen_absen, g.nama as guru_pengampu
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
    <h3 class="mb-0 text-secondary fw-bold">Absensi Berbasis Mata Pelajaran</h3>
</div>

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
                    $tahun_res = $koneksi->query("SELECT DISTINCT tahun_ajaran FROM tahun_pelajaran ORDER BY tahun_ajaran DESC");
                    while ($t = $tahun_res->fetch_assoc()) {
                        $sel = ($tahun_ajaran == $t['tahun_ajaran']) ? 'selected' : '';
                        echo "<option value='" . htmlspecialchars($t['tahun_ajaran']) . "' $sel>" . htmlspecialchars($t['tahun_ajaran']) . "</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted">Kelas</label>
                <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                    <option value="0">-- Semua Kelas --</option>
                    <?php
                    $k_res = $koneksi->query("SELECT id, nama_kelas FROM kelas ORDER BY tingkat, nama_kelas");
                    if ($k_res && $k_res->num_rows > 0) {
                        while ($k = $k_res->fetch_assoc()) {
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

<div class="row">
    <?php if(count($mapels) > 0): ?>
        <?php foreach($mapels as $m): ?>
        <div class="col-md-4 col-lg-3 mb-4">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-primary text-white py-3 border-0">
                    <h5 class="card-title mb-0 fw-bold"><?= htmlspecialchars($m['nama_kelas']) ?></h5>
                    <small class="opacity-75">Tingkat <?= htmlspecialchars($m['tingkat']) ?></small>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <h6 class="fw-bold text-dark mb-1"><?= htmlspecialchars($m['nama_mapel']) ?></h6>
                        <?php if($role != 'guru'): ?>
                            <p class="text-muted small mb-2"><i class="fas fa-user-tie me-1"></i> <?= htmlspecialchars($m['guru_pengampu'] ?? 'Belum ada guru') ?></p>
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <span class="badge <?= $m['persen_absen'] > 0 ? 'bg-success' : 'bg-secondary' ?> text-white">
                                <i class="fas fa-calculator me-1"></i> 
                                Bobot Nilai Kehadiran: <?= (int)$m['persen_absen'] ?>%
                            </span>
                            <?php if((int)$m['persen_absen'] == 0): ?>
                                <div class="text-muted small mt-1"><i class="fas fa-info-circle me-1"></i> Absensi tidak memengaruhi Nilai Rapor.</div>
                            <?php else: ?>
                                <div class="text-success small mt-1 fw-bold"><i class="fas fa-check-circle me-1"></i> Absensi memengaruhi Nilai Rapor (<?= (int)$m['persen_absen'] ?>%).</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <a href="absensi_mapel_input.php?kelas_id=<?= $m['kelas_id'] ?>&mapel_id=<?= $m['mapel_id'] ?>&semester=<?= $semester ?>&tahun_ajaran=<?= urlencode($tahun_ajaran) ?>" class="btn btn-primary btn-sm fw-bold">
                            <i class="fas fa-clipboard-check me-1"></i> Input / Edit Absensi
                        </a>
                        <a href="absensi_mapel_rekap.php?kelas_id=<?= $m['kelas_id'] ?>&mapel_id=<?= $m['mapel_id'] ?>&semester=<?= $semester ?>&tahun_ajaran=<?= urlencode($tahun_ajaran) ?>" class="btn btn-outline-primary btn-sm fw-bold">
                            <i class="fas fa-chart-bar me-1"></i> Rekap Absensi
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i> Belum ada mata pelajaran yang diampu. Pastikan Anda sudah didaftarkan pada mata pelajaran di menu Master Data.
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'layouts/footer.php'; ?>
