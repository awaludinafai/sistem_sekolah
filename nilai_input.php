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
$m_stmt = $koneksi->prepare("SELECT * FROM mapel WHERE id = ?");
$m_stmt->bind_param("i", $mapel_id);
$m_stmt->execute();
$mapel = $m_stmt->get_result()->fetch_assoc();

// Ambil info kelas
$k_stmt = $koneksi->prepare("SELECT * FROM kelas WHERE id = ?");
$k_stmt->bind_param("i", $kelas_id);
$k_stmt->execute();
$kelas = $k_stmt->get_result()->fetch_assoc();

$kkm = isset($mapel['kkm']) ? (int)$mapel['kkm'] : 75;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_nilai'])) {
    $smt = (int)$_POST['semester'];
    $ta = bersihkan_input($_POST['tahun_ajaran']);
    
    foreach ($_POST['siswa_id'] as $s_id) {
        $s_id = (int)$s_id;
        
        $t1 = $_POST['tugas_1'][$s_id] !== '' ? (float)$_POST['tugas_1'][$s_id] : NULL;
        $t2 = $_POST['tugas_2'][$s_id] !== '' ? (float)$_POST['tugas_2'][$s_id] : NULL;
        $t3 = $_POST['tugas_3'][$s_id] !== '' ? (float)$_POST['tugas_3'][$s_id] : NULL;
        $t4 = $_POST['tugas_4'][$s_id] !== '' ? (float)$_POST['tugas_4'][$s_id] : NULL;
        $t5 = $_POST['tugas_5'][$s_id] !== '' ? (float)$_POST['tugas_5'][$s_id] : NULL;
        
        $uh1 = $_POST['uh_1'][$s_id] !== '' ? (float)$_POST['uh_1'][$s_id] : NULL;
        $uh2 = $_POST['uh_2'][$s_id] !== '' ? (float)$_POST['uh_2'][$s_id] : NULL;
        $uh3 = $_POST['uh_3'][$s_id] !== '' ? (float)$_POST['uh_3'][$s_id] : NULL;
        $uh4 = $_POST['uh_4'][$s_id] !== '' ? (float)$_POST['uh_4'][$s_id] : NULL;
        $uh5 = $_POST['uh_5'][$s_id] !== '' ? (float)$_POST['uh_5'][$s_id] : NULL;
        
        $uts = $_POST['uts'][$s_id] !== '' ? (float)$_POST['uts'][$s_id] : NULL;
        $uas = $_POST['uas'][$s_id] !== '' ? (float)$_POST['uas'][$s_id] : NULL;
        
        $ct = bersihkan_input($_POST['catatan_tercapai'][$s_id]);
        $cbt = bersihkan_input($_POST['catatan_belum_tercapai'][$s_id]);
        
        // Hitung rata-rata tugas
        $tugas_arr = [];
        if($t1 !== NULL) $tugas_arr[] = $t1;
        if($t2 !== NULL) $tugas_arr[] = $t2;
        if($t3 !== NULL) $tugas_arr[] = $t3;
        if($t4 !== NULL) $tugas_arr[] = $t4;
        if($t5 !== NULL) $tugas_arr[] = $t5;
        $rata_tugas = count($tugas_arr) > 0 ? array_sum($tugas_arr) / count($tugas_arr) : 0;
        
        // Hitung rata-rata ulangan harian
        $uh_arr = [];
        if($uh1 !== NULL) $uh_arr[] = $uh1;
        if($uh2 !== NULL) $uh_arr[] = $uh2;
        if($uh3 !== NULL) $uh_arr[] = $uh3;
        if($uh4 !== NULL) $uh_arr[] = $uh4;
        if($uh5 !== NULL) $uh_arr[] = $uh5;
        $rata_uh = count($uh_arr) > 0 ? array_sum($uh_arr) / count($uh_arr) : 0;
        
        $val_uts = $uts !== NULL ? $uts : 0;
        $val_uas = $uas !== NULL ? $uas : 0;
        
        // Hitung nilai absen secara dinamis dari database
        $absen_q = $koneksi->query("
            SELECT COUNT(id) as total, SUM(CASE WHEN status='Alpa' THEN 1 ELSE 0 END) as alpa 
            FROM absensi_mapel 
            WHERE siswa_id = $s_id AND mapel_id = $mapel_id AND semester = $smt AND tahun_ajaran = '$ta'
        ");
        $absen_data = $absen_q ? $absen_q->fetch_assoc() : null;
        $tot_p = $absen_data ? (int)$absen_data['total'] : 0;
        $tot_a = $absen_data ? (int)$absen_data['alpa'] : 0;
        $nilai_absen = 100;
        if ($tot_p > 0) {
            $nilai_absen = (($tot_p - $tot_a) / $tot_p) * 100;
        }

        // Hitung nilai akhir berdasarkan persentase
        $p_tugas = ($mapel['persen_tugas'] ?? 0) / 100;
        $p_uh = ($mapel['persen_uh'] ?? 0) / 100;
        $p_uts = ($mapel['persen_uts'] ?? 0) / 100;
        $p_uas = ($mapel['persen_uas'] ?? 0) / 100;
        $p_absen = ($mapel['persen_absen'] ?? 0) / 100;
        
        $nilai_akhir = ($rata_tugas * $p_tugas) + ($rata_uh * $p_uh) + ($val_uts * $p_uts) + ($val_uas * $p_uas) + ($nilai_absen * $p_absen);
        $status_tuntas = $nilai_akhir >= $kkm ? 'Tuntas' : 'Belum Tuntas';
        
        // Insert atau Update Nilai
        $sql = "INSERT INTO nilai (siswa_id, mapel_id, kelas_id, semester, tahun_ajaran, tugas_1, tugas_2, tugas_3, tugas_4, tugas_5, uh_1, uh_2, uh_3, uh_4, uh_5, uts, uas, absen, nilai_akhir, status_tuntas, catatan_tercapai, catatan_belum_tercapai)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                kelas_id=?, tugas_1=?, tugas_2=?, tugas_3=?, tugas_4=?, tugas_5=?, uh_1=?, uh_2=?, uh_3=?, uh_4=?, uh_5=?, uts=?, uas=?, absen=?, nilai_akhir=?, status_tuntas=?, catatan_tercapai=?, catatan_belum_tercapai=?";
                
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param("iiiisddddddddddddddsssiddddddddddddddsss", 
            $s_id, $mapel_id, $kelas_id, $smt, $ta, $t1, $t2, $t3, $t4, $t5, $uh1, $uh2, $uh3, $uh4, $uh5, $uts, $uas, $nilai_absen, $nilai_akhir, $status_tuntas, $ct, $cbt,
            $kelas_id, $t1, $t2, $t3, $t4, $t5, $uh1, $uh2, $uh3, $uh4, $uh5, $uts, $uas, $nilai_absen, $nilai_akhir, $status_tuntas, $ct, $cbt
        );
        $stmt->execute();
    }
    header("Location: nilai_input.php?kelas_id=$kelas_id&mapel_id=$mapel_id&semester=$smt&tahun_ajaran=$ta&msg=success");
    exit;
}

$query = "
    SELECT s.id as siswa_id_asli, s.nisn, s.nama, n.*,
           COALESCE(
               (SELECT COUNT(am.id) FROM absensi_mapel am 
                WHERE am.siswa_id = s.id AND am.mapel_id = $mapel_id AND am.semester = $semester AND am.tahun_ajaran = '$tahun_ajaran'), 
               0
           ) as total_pertemuan,
           COALESCE(
               (SELECT COUNT(am.id) FROM absensi_mapel am 
                WHERE am.siswa_id = s.id AND am.mapel_id = $mapel_id AND am.semester = $semester AND am.tahun_ajaran = '$tahun_ajaran' AND am.status = 'Alpa'), 
               0
           ) as total_alpa
    FROM siswa s
    LEFT JOIN nilai n ON s.id = n.siswa_id AND n.mapel_id = $mapel_id AND n.semester = $semester AND n.tahun_ajaran = '$tahun_ajaran'
    WHERE s.kelas_id = $kelas_id
    ORDER BY s.nama ASC
";
$s_res = $koneksi->query($query);
while ($s = $s_res->fetch_assoc()) $siswas[] = $s;

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-0 text-secondary fw-bold">Input Nilai Siswa</h3>
        <p class="mb-0 text-muted">Mata Pelajaran: <strong><?= htmlspecialchars($mapel['nama_mapel']) ?></strong> | Kelas: <strong><?= htmlspecialchars($kelas['nama_kelas']) ?></strong></p>
    </div>
    <a href="nilai.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
</div>

<?php if(isset($_GET['msg']) && $_GET['msg'] == 'success'): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-1"></i> Data nilai berhasil disimpan dan dihitung otomatis.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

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

<div class="alert alert-info">
    <i class="fas fa-info-circle me-2"></i> <strong>Sistem Perhitungan:</strong> Nilai Akhir akan dihitung otomatis berdasarkan persentase yang diset (Tugas <?= $mapel['persen_tugas'] ?? 0 ?>%, UH <?= $mapel['persen_uh'] ?? 0 ?>%, UTS <?= $mapel['persen_uts'] ?? 0 ?>%, UAS <?= $mapel['persen_uas'] ?? 0 ?>%<?= ($mapel['persen_absen'] ?? 0) > 0 ? ', Kehadiran ' . $mapel['persen_absen'] . '%' : '' ?>). KKM = <strong><?= $kkm ?></strong>.
</div>

<div class="card card-custom">
    <div class="card-body-custom p-0">
        <form method="POST">
            <input type="hidden" name="semester" value="<?= $semester ?>">
            <input type="hidden" name="tahun_ajaran" value="<?= htmlspecialchars($tahun_ajaran) ?>">
            
            <div class="table-responsive">
                <table class="table no-datatable table-hover table-bordered table-striped align-middle mb-0" style="min-width: 1500px;">
                    <thead class="table-primary text-center align-middle">
                        <tr>
                            <th rowspan="2" width="2%">No</th>
                            <th rowspan="2" width="10%">Nama Siswa</th>
                            <th colspan="5">Nilai Tugas / Harian</th>
                            <th colspan="5">Ulangan Harian</th>
                            <th rowspan="2" width="4%">UTS</th>
                            <th rowspan="2" width="4%">UAS</th>
                            <?php if (($mapel['persen_absen'] ?? 0) > 0): ?>
                                <th rowspan="2" width="4%">Absen</th>
                            <?php endif; ?>
                            <th rowspan="2" width="5%">Nilai Akhir</th>
                            <th colspan="2">Catatan Guru (Opsional)</th>
                        </tr>
                        <tr>
                            <th width="3%">T1</th>
                            <th width="3%">T2</th>
                            <th width="3%">T3</th>
                            <th width="3%">T4</th>
                            <th width="3%">T5</th>
                            <th width="3%">U1</th>
                            <th width="3%">U2</th>
                            <th width="3%">U3</th>
                            <th width="3%">U4</th>
                            <th width="3%">U5</th>
                            <th width="12%">Capaian Tercapai</th>
                            <th width="12%">Belum Tercapai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($siswas) > 0): $no=1; foreach($siswas as $s): ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td>
                                <input type="hidden" name="siswa_id[]" value="<?= $s['siswa_id_asli'] ?>">
                                <div class="fw-bold text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($s['nama']) ?>"><?= htmlspecialchars($s['nama']) ?></div>
                            </td>
                            <td><input type="number" step="0.01" max="100" min="0" name="tugas_1[<?= $s['siswa_id_asli'] ?>]" class="form-control form-control-sm px-1 text-center" value="<?= $s['tugas_1'] ?>"></td>
                            <td><input type="number" step="0.01" max="100" min="0" name="tugas_2[<?= $s['siswa_id_asli'] ?>]" class="form-control form-control-sm px-1 text-center" value="<?= $s['tugas_2'] ?>"></td>
                            <td><input type="number" step="0.01" max="100" min="0" name="tugas_3[<?= $s['siswa_id_asli'] ?>]" class="form-control form-control-sm px-1 text-center" value="<?= $s['tugas_3'] ?>"></td>
                            <td><input type="number" step="0.01" max="100" min="0" name="tugas_4[<?= $s['siswa_id_asli'] ?>]" class="form-control form-control-sm px-1 text-center" value="<?= $s['tugas_4'] ?>"></td>
                            <td><input type="number" step="0.01" max="100" min="0" name="tugas_5[<?= $s['siswa_id_asli'] ?>]" class="form-control form-control-sm px-1 text-center" value="<?= $s['tugas_5'] ?>"></td>
                            
                            <td><input type="number" step="0.01" max="100" min="0" name="uh_1[<?= $s['siswa_id_asli'] ?>]" class="form-control form-control-sm border-warning px-1 text-center" value="<?= $s['uh_1'] ?? '' ?>"></td>
                            <td><input type="number" step="0.01" max="100" min="0" name="uh_2[<?= $s['siswa_id_asli'] ?>]" class="form-control form-control-sm border-warning px-1 text-center" value="<?= $s['uh_2'] ?? '' ?>"></td>
                            <td><input type="number" step="0.01" max="100" min="0" name="uh_3[<?= $s['siswa_id_asli'] ?>]" class="form-control form-control-sm border-warning px-1 text-center" value="<?= $s['uh_3'] ?? '' ?>"></td>
                            <td><input type="number" step="0.01" max="100" min="0" name="uh_4[<?= $s['siswa_id_asli'] ?>]" class="form-control form-control-sm border-warning px-1 text-center" value="<?= $s['uh_4'] ?? '' ?>"></td>
                            <td><input type="number" step="0.01" max="100" min="0" name="uh_5[<?= $s['siswa_id_asli'] ?>]" class="form-control form-control-sm border-warning px-1 text-center" value="<?= $s['uh_5'] ?? '' ?>"></td>
                            
                            <td><input type="number" step="0.01" max="100" min="0" name="uts[<?= $s['siswa_id_asli'] ?>]" class="form-control form-control-sm border-info px-1 text-center fw-bold" value="<?= $s['uts'] ?>"></td>
                            <td><input type="number" step="0.01" max="100" min="0" name="uas[<?= $s['siswa_id_asli'] ?>]" class="form-control form-control-sm border-danger px-1 text-center fw-bold" value="<?= $s['uas'] ?>"></td>
                            <?php if (($mapel['persen_absen'] ?? 0) > 0): ?>
                                <td>
                                    <?php
                                    $tot_p = $s['total_pertemuan'];
                                    $tot_a = $s['total_alpa'];
                                    $nilai_absen_calc = 100;
                                    if ($tot_p > 0) {
                                        $nilai_absen_calc = (($tot_p - $tot_a) / $tot_p) * 100;
                                    }
                                    ?>
                                    <input type="text" class="form-control form-control-sm px-1 text-center bg-light fw-bold" readonly value="<?= number_format($nilai_absen_calc, 1) ?>%" title="Presensi: <?= $tot_p - $tot_a ?>/<?= $tot_p ?> Pertemuan">
                                </td>
                            <?php endif; ?>
                            
                            <td class="text-center bg-light">
                                <?php if($s['nilai_akhir'] !== NULL): ?>
                                    <h5 class="mb-0 fw-bold <?= $s['status_tuntas'] == 'Tuntas' ? 'text-success' : 'text-danger' ?>"><?= number_format($s['nilai_akhir'], 1) ?></h5>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            
                            <td><textarea name="catatan_tercapai[<?= $s['siswa_id_asli'] ?>]" class="form-control form-control-sm" rows="1"><?= htmlspecialchars($s['catatan_tercapai'] ?? '') ?></textarea></td>
                            <td><textarea name="catatan_belum_tercapai[<?= $s['siswa_id_asli'] ?>]" class="form-control form-control-sm" rows="1"><?= htmlspecialchars($s['catatan_belum_tercapai'] ?? '') ?></textarea></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="<?= ($mapel['persen_absen'] ?? 0) > 0 ? 13 : 12 ?>" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if(count($siswas) > 0): ?>
            <div class="card-footer bg-white text-end py-3">
                <button type="submit" name="simpan_nilai" class="btn btn-primary px-5 btn-lg"><i class="fas fa-save me-2"></i> SIMPAN SEMUA NILAI</button>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
