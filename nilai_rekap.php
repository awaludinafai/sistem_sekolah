<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum']);

$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;
$tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;

if ($kelas_id == 0) {
    header("Location: nilai.php");
    exit;
}

// Ambil info kelas
$k_stmt = $koneksi->prepare("SELECT * FROM kelas WHERE id = ?");
$k_stmt->bind_param("i", $kelas_id);
$k_stmt->execute();
$kelas = $k_stmt->get_result()->fetch_assoc();

// Ambil semua mapel untuk kelas ini
$mapels = [];
$m_res = $koneksi->query("
    SELECT m.id, m.nama_mapel 
    FROM mapel m 
    JOIN mapel_kelas mk ON m.id = mk.mapel_id 
    WHERE mk.kelas_id = $kelas_id 
    ORDER BY m.nama_mapel ASC
");
while ($m = $m_res->fetch_assoc()) $mapels[] = $m;

// Ambil semua siswa di kelas ini beserta nilainya (pivot / matriks)
$siswas = [];
$query = "SELECT id, nisn, nama FROM siswa WHERE kelas_id = $kelas_id ORDER BY nama ASC";
$s_res = $koneksi->query($query);
while ($s = $s_res->fetch_assoc()) {
    $s_id = $s['id'];
    $nilai_mapel = [];
    $total_nilai = 0;
    $jumlah_mapel_dinilai = 0;
    $jumlah_tuntas = 0;
    
    // Ambil nilai per mapel untuk siswa ini
    $n_query = "
        SELECT mapel_id, nilai_akhir, status_tuntas 
        FROM nilai 
        WHERE siswa_id = $s_id AND semester = $semester AND tahun_ajaran = '$tahun_ajaran'
    ";
    $n_res = $koneksi->query($n_query);
    while ($n = $n_res->fetch_assoc()) {
        $nilai_mapel[$n['mapel_id']] = [
            'nilai' => $n['nilai_akhir'],
            'status' => $n['status_tuntas']
        ];
        if ($n['nilai_akhir'] !== NULL) {
            $total_nilai += $n['nilai_akhir'];
            $jumlah_mapel_dinilai++;
            if ($n['status_tuntas'] == 'Tuntas') $jumlah_tuntas++;
        }
    }
    
    $s['nilai'] = $nilai_mapel;
    $s['rata_rata'] = $jumlah_mapel_dinilai > 0 ? ($total_nilai / $jumlah_mapel_dinilai) : 0;
    $s['mapel_tuntas'] = $jumlah_tuntas;
    $siswas[] = $s;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-0 text-secondary fw-bold">Rekapitulasi Nilai Kelas</h3>
        <p class="mb-0 text-muted">Kelas: <strong><?= htmlspecialchars($kelas['nama_kelas']) ?></strong> | Wali: <strong><?= htmlspecialchars($kelas['wali_kelas'] ?? 'Belum ada') ?></strong></p>
    </div>
    <a href="nilai.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card card-custom mb-4">
    <div class="card-body-custom py-3">
        <form method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
            
            <div class="col-md-3">
                <label class="form-label fw-bold">Semester</label>
                <select name="semester" class="form-select" onchange="this.form.submit()">
                    <option value="1" <?= $semester == 1 ? 'selected' : '' ?>>1 (Ganjil)</option>
                    <option value="2" <?= $semester == 2 ? 'selected' : '' ?>>2 (Genap)</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold">Tahun Ajaran</label>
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
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i> Filter</button>
            </div>
            <div class="col-md-4 text-end">
                <a href="export_excel.php?type=nilai_rekap&kelas_id=<?= $kelas_id ?>&semester=<?= $semester ?>&tahun_ajaran=<?= urlencode($tahun_ajaran) ?>" class="btn btn-success me-2">
                    <i class="fas fa-file-excel me-1"></i> Export Excel
                </a>
                <button type="button" class="btn btn-primary" onclick="window.print()"><i class="fas fa-print me-1"></i> Cetak Rekap</button>
            </div>
        </form>
    </div>
</div>

<div class="card card-custom">
    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-hover table-bordered table-striped align-middle mb-0" style="min-width: 1500px;">
                <thead class="table-primary text-center align-middle">
                    <tr>
                        <th rowspan="2" width="3%">No</th>
                        <th rowspan="2" width="10%">NISN</th>
                        <th rowspan="2" width="15%" class="text-start">Nama Siswa</th>
                        <th colspan="<?= count($mapels) ?>">Mata Pelajaran (Nilai Akhir)</th>
                        <th rowspan="2" width="7%">Rata-rata</th>
                        <th rowspan="2" width="7%">Jml Tuntas</th>
                    </tr>
                    <tr>
                        <?php foreach($mapels as $m): ?>
                            <th><div style="writing-mode: vertical-rl; transform: rotate(180deg); height: 120px; white-space: nowrap; margin: 0 auto;"><?= htmlspecialchars($m['nama_mapel']) ?></div></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($siswas) > 0): $no=1; foreach($siswas as $s): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td class="text-center"><?= htmlspecialchars($s['nisn']) ?></td>
                        <td class="fw-bold text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($s['nama']) ?>"><?= htmlspecialchars($s['nama']) ?></td>
                        
                        <?php foreach($mapels as $m): 
                            $m_id = $m['id'];
                            $n_akhir = $s['nilai'][$m_id]['nilai'] ?? NULL;
                            $n_status = $s['nilai'][$m_id]['status'] ?? '';
                            $color = $n_status == 'Belum Tuntas' ? 'text-danger fw-bold' : 'text-dark';
                        ?>
                            <td class="text-center <?= $color ?>">
                                <?= $n_akhir !== NULL ? number_format($n_akhir, 1) : '-' ?>
                            </td>
                        <?php endforeach; ?>
                        
                        <td class="text-center bg-light fw-bold text-primary"><?= number_format($s['rata_rata'], 1) ?></td>
                        <td class="text-center bg-light">
                            <span class="badge <?= $s['mapel_tuntas'] == count($mapels) ? 'bg-success' : 'bg-warning text-dark' ?>">
                                <?= $s['mapel_tuntas'] ?> / <?= count($mapels) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="<?= count($mapels) + 5 ?>" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    @media print {
        body * { visibility: hidden; }
        .card, .card * { visibility: visible; }
        .card { position: absolute; left: 0; top: 0; width: 100%; }
        .btn, form, .navbar, .sidebar { display: none !important; }
    }
</style>

<?php include 'layouts/footer.php'; ?>
