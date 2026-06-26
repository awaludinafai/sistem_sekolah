<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru']);

$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$mapel_id = isset($_GET['mapel_id']) ? (int)$_GET['mapel_id'] : 0;
$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;
$tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;

if ($kelas_id == 0 || $mapel_id == 0) {
    header("Location: nilai.php");
    exit;
}

// Ambil info mapel
$m_stmt = $koneksi->prepare("
    SELECT m.*, g.nama as guru_pengampu 
    FROM mapel m 
    LEFT JOIN guru g ON m.guru_id = g.id 
    WHERE m.id = ?
");
$m_stmt->bind_param("i", $mapel_id);
$m_stmt->execute();
$mapel = $m_stmt->get_result()->fetch_assoc();

// Ambil info kelas
$k_stmt = $koneksi->prepare("SELECT * FROM kelas WHERE id = ?");
$k_stmt->bind_param("i", $kelas_id);
$k_stmt->execute();
$kelas = $k_stmt->get_result()->fetch_assoc();

if (!$mapel || !$kelas) {
    die("Mata pelajaran atau kelas tidak ditemukan.");
}

$kkm = isset($mapel['kkm']) ? (int)$mapel['kkm'] : 75;

// Ambil siswa dan nilainya
$siswas = [];
$query = "
    SELECT s.id as siswa_id, s.nisn, s.nis, s.nama, s.jenis_kelamin, n.*
    FROM siswa s
    LEFT JOIN nilai n ON s.id = n.siswa_id AND n.mapel_id = $mapel_id AND n.semester = $semester AND n.tahun_ajaran = '$tahun_ajaran'
    WHERE s.kelas_id = $kelas_id AND s.status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi')
    ORDER BY s.nama ASC
";
$s_res = $koneksi->query($query);
while ($s = $s_res->fetch_assoc()) {
    // Hitung rata-rata tugas
    $tugas_arr = [];
    if($s['tugas_1'] !== NULL) $tugas_arr[] = (float)$s['tugas_1'];
    if($s['tugas_2'] !== NULL) $tugas_arr[] = (float)$s['tugas_2'];
    if($s['tugas_3'] !== NULL) $tugas_arr[] = (float)$s['tugas_3'];
    if($s['tugas_4'] !== NULL) $tugas_arr[] = (float)$s['tugas_4'];
    if($s['tugas_5'] !== NULL) $tugas_arr[] = (float)$s['tugas_5'];
    $s['rata_tugas'] = count($tugas_arr) > 0 ? array_sum($tugas_arr) / count($tugas_arr) : NULL;
    
    // Hitung rata-rata ulangan harian
    $uh_arr = [];
    if($s['uh_1'] !== NULL) $uh_arr[] = (float)$s['uh_1'];
    if($s['uh_2'] !== NULL) $uh_arr[] = (float)$s['uh_2'];
    if($s['uh_3'] !== NULL) $uh_arr[] = (float)$s['uh_3'];
    if($s['uh_4'] !== NULL) $uh_arr[] = (float)$s['uh_4'];
    if($s['uh_5'] !== NULL) $uh_arr[] = (float)$s['uh_5'];
    $s['rata_uh'] = count($uh_arr) > 0 ? array_sum($uh_arr) / count($uh_arr) : NULL;
    
    $siswas[] = $s;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-0 text-secondary fw-bold">Rekapitulasi Nilai Mata Pelajaran</h3>
        <p class="mb-0 text-muted">
            Mata Pelajaran: <strong><?= htmlspecialchars($mapel['nama_mapel']) ?></strong> | 
            Kelas: <strong><?= htmlspecialchars($kelas['nama_kelas']) ?></strong> | 
            Guru: <strong><?= htmlspecialchars($mapel['guru_pengampu'] ?? 'Belum ditentukan') ?></strong>
        </p>
    </div>
    <div>
        <a href="nilai_rekap_mapel_cetak.php?kelas_id=<?= $kelas_id ?>&mapel_id=<?= $mapel_id ?>&semester=<?= $semester ?>&tahun_ajaran=<?= urlencode($tahun_ajaran) ?>" target="_blank" class="btn btn-warning text-dark fw-bold me-2">
            <i class="fas fa-print me-1"></i> Cetak Rekap
        </a>
        <a href="nilai.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Kembali
        </a>
    </div>
</div>

<div class="card card-custom mb-4">
    <div class="card-body-custom py-3">
        <form method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
            <input type="hidden" name="mapel_id" value="<?= $mapel_id ?>">
            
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
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i> Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="alert alert-info border-0 shadow-sm mb-4">
    <i class="fas fa-info-circle me-2"></i> <strong>Sistem Pembobotan Nilai:</strong> 
    Tugas: <?= $mapel['persen_tugas'] ?? 0 ?>% | 
    Ulangan Harian: <?= $mapel['persen_uh'] ?? 0 ?>% | 
    UTS: <?= $mapel['persen_uts'] ?? 0 ?>% | 
    UAS: <?= $mapel['persen_uas'] ?? 0 ?>%<?= ($mapel['persen_absen'] ?? 0) > 0 ? ' | Kehadiran: ' . $mapel['persen_absen'] . '%' : '' ?> 
    <span class="ms-3 badge bg-light text-dark fs-7">KKM: <?= $kkm ?></span>
</div>

<div class="card card-custom">
    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-hover table-bordered table-striped align-middle mb-0 text-nowrap" style="min-width: 1400px;">
                <thead class="table-primary text-center align-middle">
                    <tr>
                        <th rowspan="2" width="3%">No</th>
                        <th rowspan="2" width="15%">Nama Siswa</th>
                        <th colspan="6">Nilai Tugas</th>
                        <th colspan="6">Ulangan Harian</th>
                        <th rowspan="2" width="5%">UTS</th>
                        <th rowspan="2" width="5%">UAS</th>
                        <?php if (($mapel['persen_absen'] ?? 0) > 0): ?>
                            <th rowspan="2" width="5%">Absen</th>
                        <?php endif; ?>
                        <th rowspan="2" width="7%">Nilai Akhir</th>
                        <th rowspan="2" width="10%">Status Ketuntasan</th>
                        <th rowspan="2" width="15%">Catatan Guru</th>
                    </tr>
                    <tr>
                        <th width="3%">T1</th>
                        <th width="3%">T2</th>
                        <th width="3%">T3</th>
                        <th width="3%">T4</th>
                        <th width="3%">T5</th>
                        <th width="5%" class="bg-light text-primary">Rata<sup>2</sup></th>
                        <th width="3%">U1</th>
                        <th width="3%">U2</th>
                        <th width="3%">U3</th>
                        <th width="3%">U4</th>
                        <th width="3%">U5</th>
                        <th width="5%" class="bg-light text-primary">Rata<sup>2</sup></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($siswas) > 0): $no=1; foreach($siswas as $s): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td>
                            <div class="fw-bold"><?= htmlspecialchars($s['nama']) ?></div>
                            <small class="text-muted">NISN: <?= htmlspecialchars($s['nisn'] ?: '-') ?></small>
                        </td>
                        
                        <!-- Nilai Tugas -->
                        <td class="text-center"><?= $s['tugas_1'] !== NULL ? round($s['tugas_1']) : '-' ?></td>
                        <td class="text-center"><?= $s['tugas_2'] !== NULL ? round($s['tugas_2']) : '-' ?></td>
                        <td class="text-center"><?= $s['tugas_3'] !== NULL ? round($s['tugas_3']) : '-' ?></td>
                        <td class="text-center"><?= $s['tugas_4'] !== NULL ? round($s['tugas_4']) : '-' ?></td>
                        <td class="text-center"><?= $s['tugas_5'] !== NULL ? round($s['tugas_5']) : '-' ?></td>
                        <td class="text-center bg-light fw-bold text-primary"><?= $s['rata_tugas'] !== NULL ? number_format($s['rata_tugas'], 1) : '-' ?></td>
                        
                        <!-- Ulangan Harian -->
                        <td class="text-center"><?= $s['uh_1'] !== NULL ? round($s['uh_1']) : '-' ?></td>
                        <td class="text-center"><?= $s['uh_2'] !== NULL ? round($s['uh_2']) : '-' ?></td>
                        <td class="text-center"><?= $s['uh_3'] !== NULL ? round($s['uh_3']) : '-' ?></td>
                        <td class="text-center"><?= $s['uh_4'] !== NULL ? round($s['uh_4']) : '-' ?></td>
                        <td class="text-center"><?= $s['uh_5'] !== NULL ? round($s['uh_5']) : '-' ?></td>
                        <td class="text-center bg-light fw-bold text-primary"><?= $s['rata_uh'] !== NULL ? number_format($s['rata_uh'], 1) : '-' ?></td>
                        
                        <!-- UTS & UAS -->
                        <td class="text-center fw-bold"><?= $s['uts'] !== NULL ? round($s['uts']) : '-' ?></td>
                        <td class="text-center fw-bold"><?= $s['uas'] !== NULL ? round($s['uas']) : '-' ?></td>
                        <?php if (($mapel['persen_absen'] ?? 0) > 0): ?>
                            <td class="text-center fw-bold"><?= $s['absen'] !== NULL ? number_format($s['absen'], 1) . '%' : '-' ?></td>
                        <?php endif; ?>
                        
                        <!-- Nilai Akhir -->
                        <td class="text-center bg-light">
                            <?php if($s['nilai_akhir'] !== NULL): ?>
                                <h6 class="mb-0 fw-bold <?= $s['status_tuntas'] == 'Tuntas' ? 'text-success' : 'text-danger' ?>"><?= number_format($s['nilai_akhir'], 1) ?></h6>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        
                        <!-- Status Ketuntasan -->
                        <td class="text-center">
                            <?php if($s['nilai_akhir'] !== NULL): ?>
                                <span class="badge <?= $s['status_tuntas'] == 'Tuntas' ? 'bg-success' : 'bg-danger' ?> px-2 py-1">
                                    <?= $s['status_tuntas'] ?>
                                </span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        
                        <!-- Catatan Guru -->
                        <td>
                            <?php if(!empty($s['catatan_tercapai'])): ?>
                                <div class="small text-success"><i class="fas fa-check-circle me-1"></i> <?= htmlspecialchars($s['catatan_tercapai']) ?></div>
                            <?php endif; ?>
                            <?php if(!empty($s['catatan_belum_tercapai'])): ?>
                                <div class="small text-danger mt-1"><i class="fas fa-times-circle me-1"></i> <?= htmlspecialchars($s['catatan_belum_tercapai']) ?></div>
                            <?php endif; ?>
                            <?php if(empty($s['catatan_tercapai']) && empty($s['catatan_belum_tercapai'])): ?>
                                <span class="text-muted small">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td colspan="<?= ($mapel['persen_absen'] ?? 0) > 0 ? 20 : 19 ?>" class="text-center text-muted py-4">Belum ada data siswa atau nilai pada periode ini.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
