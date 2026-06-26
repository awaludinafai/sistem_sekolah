<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'waka', 'tendik']);

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Filter
$filter_kelas = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$jenis_rekap = isset($_GET['jenis_rekap']) ? $_GET['jenis_rekap'] : 'semester';
$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;
$tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;

$where = "WHERE s.status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi')"; // Hanya siswa aktif
if ($filter_kelas > 0) {
    $where .= " AND s.kelas_id = $filter_kelas";
}

if ($jenis_rekap == 'tahunan') {
    $query = "
        SELECT 
            s.id as siswa_id, s.nisn, s.nis, s.nama, s.jenis_kelamin, k.nama_kelas, k.tingkat, j.nama_jurusan,
            AVG(n.nilai_akhir) as rata_rata,
            COUNT(n.id) as total_mapel,
            SUM(CASE WHEN n.status_tuntas = 'Tuntas' THEN 1 ELSE 0 END) as total_tuntas
        FROM siswa s
        LEFT JOIN kelas k ON s.kelas_id = k.id
        LEFT JOIN jurusan j ON k.jurusan_id = j.id
        LEFT JOIN nilai n ON s.id = n.siswa_id AND n.tahun_ajaran = '$tahun_ajaran'
        $where
        GROUP BY s.id
        ORDER BY k.tingkat ASC, k.nama_kelas ASC, s.nama ASC
    ";
} else {
    $query = "
        SELECT 
            s.id as siswa_id, s.nisn, s.nis, s.nama, s.jenis_kelamin, k.nama_kelas, k.tingkat, j.nama_jurusan,
            AVG(n.nilai_akhir) as rata_rata,
            COUNT(n.id) as total_mapel,
            SUM(CASE WHEN n.status_tuntas = 'Tuntas' THEN 1 ELSE 0 END) as total_tuntas
        FROM siswa s
        LEFT JOIN kelas k ON s.kelas_id = k.id
        LEFT JOIN jurusan j ON k.jurusan_id = j.id
        LEFT JOIN nilai n ON s.id = n.siswa_id AND n.semester = $semester AND n.tahun_ajaran = '$tahun_ajaran'
        $where
        GROUP BY s.id
        ORDER BY k.tingkat ASC, k.nama_kelas ASC, s.nama ASC
    ";
}
$result = $koneksi->query($query);

$kelas_res = $koneksi->query("SELECT id, nama_kelas FROM kelas ORDER BY tingkat, nama_kelas");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Rekap Penilaian Siswa Keseluruhan</h3>
    <div>
        <a href="nilai_rekap_keseluruhan_cetak.php?kelas_id=<?= $filter_kelas ?>&jenis_rekap=<?= $jenis_rekap ?>&semester=<?= $semester ?>&tahun_ajaran=<?= urlencode($tahun_ajaran) ?>" target="_blank" class="btn btn-warning text-dark fw-bold me-2">
            <i class="fas fa-print me-1"></i> Cetak Rekap Keseluruhan
        </a>
        <button type="button" id="btnCetakMassal" class="btn btn-success fw-bold">
            <i class="fas fa-print me-1"></i> Cetak Rapor Massal
        </button>
    </div>
</div>

<div class="card card-custom mb-4">
    <div class="card-body-custom py-3">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label fw-bold">Jenis Rekap</label>
                <select name="jenis_rekap" id="jenis_rekap" class="form-select" onchange="toggleSemester(); this.form.submit();">
                    <option value="semester" <?= $jenis_rekap == 'semester' ? 'selected' : '' ?>>Per Semester</option>
                    <option value="tahunan" <?= $jenis_rekap == 'tahunan' ? 'selected' : '' ?>>Per Tahun (Tahunan)</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold">Filter Kelas</label>
                <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                    <option value="0">-- Semua Kelas --</option>
                    <?php while($k = $kelas_res->fetch_assoc()): ?>
                        <option value="<?= $k['id'] ?>" <?= $filter_kelas == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kelas']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-2" id="semester_box">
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
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i> Saring Data</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleSemester() {
    var jenis = document.getElementById('jenis_rekap').value;
    var semBox = document.getElementById('semester_box');
    if (jenis === 'tahunan') {
        semBox.style.display = 'none';
    } else {
        semBox.style.display = 'block';
    }
}
document.addEventListener('DOMContentLoaded', toggleSemester);
</script>


<div class="card card-custom">
    <div class="card-body-custom">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th width="3%" class="text-center"><input type="checkbox" id="checkAll"></th>
                        <th width="5%">No</th>
                        <th>NISN / NIS</th>
                        <th>Nama Lengkap</th>
                        <th>Kelas</th>
                        <th>L/P</th>
                        <th class="text-center">Jml Mapel Dinilai</th>
                        <th class="text-center">Jml Mapel Tuntas</th>
                        <th class="text-center">Rata-rata Nilai</th>
                        <th class="text-center">Status Ketuntasan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if($result && $result->num_rows > 0): 
                        $no = 1; 
                        while($row = $result->fetch_assoc()): 
                            $rata = $row['rata_rata'] !== NULL ? round($row['rata_rata'], 1) : '-';
                            $status_tuntas = '-';
                            $badge_class = 'bg-secondary';
                            
                            if ($row['total_mapel'] > 0) {
                                if ($row['total_tuntas'] == $row['total_mapel']) {
                                    $status_tuntas = 'Tuntas Semua';
                                    $badge_class = 'bg-success';
                                } else {
                                    $status_tuntas = 'Belum Tuntas Semua';
                                    $badge_class = 'bg-danger';
                                }
                            }
                    ?>
                    <tr>
                        <td class="text-center">
                            <input type="checkbox" class="check-item" value="<?= $row['siswa_id']; ?>">
                        </td>
                        <td><?= $no++; ?></td>
                        <td>
                            <?= htmlspecialchars($row['nisn'] ?: '-'); ?>
                            <?= !empty($row['nis']) ? '<br><small class="text-muted">NIS: '.htmlspecialchars($row['nis']).'</small>' : '' ?>
                        </td>
                        <td class="fw-bold"><?= htmlspecialchars($row['nama']); ?></td>
                        <td>
                            <span class="badge bg-secondary rounded-pill px-3 py-2">
                                <?= htmlspecialchars($row['nama_kelas'] ?? 'Belum Diatur'); ?>
                                <?= !empty($row['nama_jurusan']) ? '<br><small>('.htmlspecialchars($row['nama_jurusan']).')</small>' : '' ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($row['jenis_kelamin'] ?? '-'); ?></td>
                        <td class="text-center fw-bold"><?= $row['total_mapel'] ?></td>
                        <td class="text-center fw-bold text-success"><?= $row['total_tuntas'] ?></td>
                        <td class="text-center fw-bold fs-6 text-primary"><?= $rata ?></td>
                        <td class="text-center">
                            <span class="badge <?= $badge_class ?> px-3 py-2"><?= $status_tuntas ?></span>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">Belum ada data rekap nilai ditemukan.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkAll = document.getElementById('checkAll');
    const checkItems = document.querySelectorAll('.check-item');
    const btnCetakMassal = document.getElementById('btnCetakMassal');

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            checkItems.forEach(item => {
                item.checked = checkAll.checked;
            });
        });
    }

    if (btnCetakMassal) {
        btnCetakMassal.addEventListener('click', function() {
            const checkedIds = [];
            checkItems.forEach(item => {
                if (item.checked) {
                    checkedIds.push(item.value);
                }
            });

            if (checkedIds.length === 0) {
                alert('Silakan pilih minimal satu siswa untuk dicetak rapornya.');
                return;
            }

            const idsParam = checkedIds.join(',');
            const semester = '<?= $semester ?>';
            const tahunAjaran = '<?= urlencode($tahun_ajaran) ?>';
            const kelasId = '<?= $filter_kelas ?>';
            
            const url = `nilai_rapor_cetak_massal.php?siswa_ids=${idsParam}&semester=${semester}&tahun_ajaran=${tahunAjaran}&kelas_id=${kelasId}`;
            window.open(url, '_blank');
        });
    }
});
</script>

<?php include 'layouts/footer.php'; ?>
