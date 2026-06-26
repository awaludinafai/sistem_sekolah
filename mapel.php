<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru']);

if (isset($_GET['delete'])) {
    if ($_SESSION['role'] == 'guru') {
        header("Location: mapel.php");
        exit;
    }
    $id = (int)$_GET['delete'];
    $koneksi->query("DELETE FROM mapel WHERE id = $id");
    header("Location: mapel.php?msg=deleted");
    exit;
}

// Handle Bulk Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_delete'])) {
    if ($_SESSION['role'] == 'guru') {
        header("Location: mapel.php");
        exit;
    }
    if (!empty($_POST['ids'])) {
        $ids_array = array_map('intval', explode(',', $_POST['ids']));
        $ids_list = implode(',', $ids_array);
        $koneksi->query("DELETE FROM mapel WHERE id IN ($ids_list)");
        header("Location: mapel.php?msg=deleted");
    } else {
        header("Location: mapel.php");
    }
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

$where_guru = "";
if ($_SESSION['role'] == 'guru') {
    // Ambil ID Guru
    $stmt = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $guru_id = $res ? $res['id'] : 0;
    $where_guru = "WHERE m.guru_id = $guru_id";
}

$query = "
    SELECT m.*, g.nama as guru_pengampu, 
    (SELECT GROUP_CONCAT(k.nama_kelas SEPARATOR ', ') 
     FROM mapel_kelas mk 
     JOIN kelas k ON mk.kelas_id = k.id 
     WHERE mk.mapel_id = m.id) as daftar_kelas
    FROM mapel m 
    LEFT JOIN guru g ON m.guru_id = g.id 
    $where_guru
    ORDER BY m.no_urut ASC, m.nama_mapel ASC
";
$result = $koneksi->query($query);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold"><?= $_SESSION['role'] == 'guru' ? 'Persentase Nilai Mapel' : 'Data Mata Pelajaran' ?></h3>
    <div>
        <?php if ($_SESSION['role'] != 'guru'): ?>
        <form method="POST" id="form-bulk-delete" class="d-inline-block me-2" style="display: none;">
            <input type="hidden" name="ids" id="selected-ids">
            <button type="submit" name="bulk_delete" id="btn-bulk-delete" class="btn btn-danger fw-bold" onclick="return confirm('Hapus semua data mapel yang dicentang?')">
                <i class="fas fa-trash me-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
            </button>
        </form>
        <?php endif; ?>
        <a href="export_excel.php?type=mapel" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <a href="cetak_semua.php?type=mapel" target="_blank" class="btn btn-warning text-dark fw-bold me-2">
            <i class="fas fa-print me-1"></i> Cetak Semua
        </a>
        <?php if ($_SESSION['role'] != 'guru'): ?>
        <a href="mapel_form.php" class="btn btn-primary">
            <i class="fas fa-plus-circle me-1"></i> Tambah Mapel
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Data mata pelajaran berhasil <?= $_GET['msg'] == 'added' ? 'ditambahkan' : ($_GET['msg'] == 'updated' ? 'diperbarui' : 'dihapus') ?>.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body-custom">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <?php if ($_SESSION['role'] != 'guru'): ?>
                            <th width="3%" class="text-center no-sort"><input type="checkbox" id="check-all" class="form-check-input"></th>
                        <?php endif; ?>
                        <th width="5%">No</th>
                        <th width="8%" class="text-center">No Urut</th>
                        <th>Kode</th>
                        <th>Nama Mata Pelajaran</th>
                        <th>Guru Pengampu</th>
                        <th>Kelas Terhubung</th>
                        <th>Persentase Nilai</th>
                        <th width="12%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($result->num_rows > 0): $no = 1; while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <?php if ($_SESSION['role'] != 'guru'): ?>
                            <td class="text-center"><input type="checkbox" class="row-checkbox form-check-input" value="<?= $row['id']; ?>"></td>
                        <?php endif; ?>
                        <td><?= $no++; ?></td>
                        <td class="text-center fw-bold"><?= $row['no_urut']; ?></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($row['kode_mapel']); ?></span></td>
                        <td class="fw-bold text-primary"><?= htmlspecialchars($row['nama_mapel']); ?></td>
                        <td><?= htmlspecialchars($row['guru_pengampu'] ?? 'Belum Diatur'); ?></td>
                        <td>
                            <?php if($row['daftar_kelas']): ?>
                                <small><?= htmlspecialchars($row['daftar_kelas']); ?></small>
                            <?php else: ?>
                                <small class="text-muted"><i>Belum ada kelas</i></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="small">
                                <span class="text-info">Tugas: <?= $row['persen_tugas'] ?>%</span> | 
                                <span class="text-success">UH: <?= $row['persen_uh'] ?? 0 ?>%</span> | 
                                <span class="text-warning">UTS: <?= $row['persen_uts'] ?>%</span> | 
                                <span class="text-danger">UAS: <?= $row['persen_uas'] ?>%</span> | 
                                <span class="text-primary">Absen: <?= $row['persen_absen'] ?? 0 ?>%</span>
                                <div class="mt-1 fw-bold text-dark">KKM: <?= $row['kkm'] ?? 75 ?></div>
                            </div>
                        </td>
                        <td>
                            <a href="mapel_form.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info text-white" title="Setting Persentase"><i class="fas fa-edit"></i> <?= $_SESSION['role'] == 'guru' ? 'Setting' : '' ?></a>
                            <?php if ($_SESSION['role'] != 'guru'): ?>
                            <a href="mapel.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus mapel ini?')"><i class="fas fa-trash"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="<?= $_SESSION['role'] != 'guru' ? '9' : '8' ?>" class="text-center text-muted py-4">Belum ada data mata pelajaran</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
