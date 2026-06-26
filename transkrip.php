<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru', 'siswa', 'orang_tua']);

// Pastikan struktur tabel mapel terupdate
try {
    $koneksi->query("ALTER TABLE mapel ADD COLUMN kategori VARCHAR(50) NULL AFTER nama_mapel");
} catch (Exception $e) {}

if (!isset($_GET['id'])) {
    die("ID Siswa tidak ditemukan.");
}

$id = (int)$_GET['id'];

// Cek hak akses jika role siswa/orang_tua
if (in_array($_SESSION['role'], ['siswa', 'orang_tua'])) {
    $stmt = $koneksi->prepare("SELECT id FROM siswa WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $siswa_login = $stmt->get_result()->fetch_assoc();
    if (!$siswa_login || $siswa_login['id'] != $id) {
        die("Akses ditolak.");
    }
}

// Ambil data siswa
$stmt = $koneksi->prepare("
    SELECT s.*, k.nama_kelas, j.nama_jurusan 
    FROM siswa s 
    LEFT JOIN kelas k ON s.kelas_id = k.id 
    LEFT JOIN jurusan j ON k.jurusan_id = j.id
    WHERE s.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();

if (!$siswa) {
    die("Data Siswa tidak ditemukan.");
}

// Ambil semua nilai, diurutkan dari tahun ajaran lama ke baru, lalu semester 1 ke 2
$query_nilai = "
    SELECT n.*, m.nama_mapel, m.kategori 
    FROM nilai n 
    JOIN mapel m ON n.mapel_id = m.id 
    WHERE n.siswa_id = $id AND n.nilai_akhir IS NOT NULL 
    ORDER BY n.tahun_ajaran ASC, n.semester ASC, m.kategori ASC, m.nama_mapel ASC
";
$result_nilai = $koneksi->query($query_nilai);

$transkrip = [];
while ($row = $result_nilai->fetch_assoc()) {
    $key = $row['tahun_ajaran'] . ' - Semester ' . $row['semester'];
    if (!isset($transkrip[$key])) {
        $transkrip[$key] = [];
    }
    $transkrip[$key][] = $row;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Transkrip Nilai (Rekapitulasi)</h3>
    <div>
        <a href="javascript:history.back()" class="btn btn-secondary me-2"><i class="fas fa-arrow-left me-1"></i> Kembali</a>
        <a href="transkrip_cetak.php?id=<?= $siswa['id'] ?>" target="_blank" class="btn btn-warning text-white fw-bold"><i class="fas fa-print me-1"></i> Cetak Transkrip</a>
    </div>
</div>

<div class="card card-custom mb-4 border-0 bg-light shadow-sm">
    <div class="card-body">
        <div class="row text-dark">
            <div class="col-md-3 mb-2">
                <span class="text-muted d-block small">Nama Siswa</span>
                <span class="fw-bold fs-5"><?= htmlspecialchars($siswa['nama']) ?></span>
            </div>
            <div class="col-md-3 mb-2">
                <span class="text-muted d-block small">NISN</span>
                <span class="fw-bold"><?= htmlspecialchars($siswa['nisn'] ?: '-') ?></span>
            </div>
            <div class="col-md-3 mb-2">
                <span class="text-muted d-block small">Kelas Saat Ini</span>
                <span class="badge bg-primary px-3 py-2"><?= htmlspecialchars($siswa['nama_kelas'] ?? 'Lulus/Keluar') ?></span>
            </div>
            <div class="col-md-3 mb-2">
                <span class="text-muted d-block small">Program Keahlian</span>
                <span class="fw-bold"><?= htmlspecialchars($siswa['nama_jurusan'] ?? 'Umum') ?></span>
            </div>
        </div>
    </div>
</div>

<?php if(empty($transkrip)): ?>
    <div class="alert alert-info py-5 text-center">
        <i class="fas fa-folder-open text-primary mb-3" style="font-size: 3rem;"></i>
        <h5>Belum ada data nilai</h5>
        <p class="text-muted mb-0">Siswa ini belum memiliki riwayat nilai akhir di sistem.</p>
    </div>
<?php else: ?>

    <div class="row">
        <?php foreach($transkrip as $periode => $nilais): ?>
            <div class="col-md-6 mb-4">
                <div class="card card-custom h-100 shadow-sm border-0">
                    <div class="card-header bg-primary text-white py-3">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-calendar-alt me-2"></i> <?= htmlspecialchars($periode) ?></h5>
                    </div>
                    <div class="card-body-custom p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th width="5%" class="text-center">No</th>
                                        <th>Mata Pelajaran</th>
                                        <th width="15%" class="text-center">Nilai</th>
                                        <th width="20%" class="text-center">Predikat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                        $no = 1; 
                                        $total_nilai = 0;
                                        foreach($nilais as $n): 
                                            $total_nilai += $n['nilai_akhir'];
                                            
                                            // Predikat simple
                                            $predikat = 'D';
                                            if ($n['nilai_akhir'] >= 90) $predikat = 'A';
                                            elseif ($n['nilai_akhir'] >= 80) $predikat = 'B';
                                            elseif ($n['nilai_akhir'] >= 70) $predikat = 'C';
                                    ?>
                                    <tr>
                                        <td class="text-center"><?= $no++ ?></td>
                                        <td class="fw-medium">
                                            <?= htmlspecialchars($n['nama_mapel']) ?>
                                            <?= $n['kategori'] ? '<br><small class="text-muted">('.htmlspecialchars($n['kategori']).')</small>' : '' ?>
                                        </td>
                                        <td class="text-center fw-bold fs-6 <?= $n['status_tuntas']=='Tuntas'?'text-success':'text-danger' ?>">
                                            <?= round($n['nilai_akhir']) ?>
                                        </td>
                                        <td class="text-center fw-bold"><?= $predikat ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-light fw-bold">
                                    <tr>
                                        <td colspan="2" class="text-end">Rata-rata:</td>
                                        <td class="text-center fs-5 text-primary"><?= count($nilais) > 0 ? round($total_nilai / count($nilais), 1) : 0 ?></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

<?php endif; ?>

<?php include 'layouts/footer.php'; ?>
