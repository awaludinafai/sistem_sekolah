<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'waka', 'tendik']);

// Edit Tanggal Rapor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_tanggal'])) {
    $id = (int)$_POST['id'];
    $tgl1 = $_POST['tanggal_rapor_1'] !== '' ? "'" . bersihkan_input($_POST['tanggal_rapor_1']) . "'" : "NULL";
    $tgl2 = $_POST['tanggal_rapor_2'] !== '' ? "'" . bersihkan_input($_POST['tanggal_rapor_2']) . "'" : "NULL";
    
    $koneksi->query("UPDATE tahun_pelajaran SET tanggal_rapor_1 = $tgl1, tanggal_rapor_2 = $tgl2 WHERE id = $id");
    header("Location: pengaturan.php?msg=date_updated");
    exit;
}

// Tambah Tahun Pelajaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    $ta = bersihkan_input($_POST['tahun_ajaran']);
    $smt = 1; // Default to 1 (semester removed from form)

    // Cek apakah sudah ada
    $cek = $koneksi->query("SELECT id FROM tahun_pelajaran WHERE tahun_ajaran = '$ta'");
    if ($cek->num_rows > 0) {
        header("Location: pengaturan.php?msg=duplicate");
        exit;
    }

    $koneksi->query("INSERT INTO tahun_pelajaran (tahun_ajaran, semester, status) VALUES ('$ta', $smt, 'Nonaktif')");
    header("Location: pengaturan.php?msg=added");
    exit;
}

// Toggle Status Aktif/Nonaktif
if (isset($_GET['toggle_status'])) {
    $id = (int)$_GET['toggle_status'];
    
    $cek = $koneksi->query("SELECT status FROM tahun_pelajaran WHERE id = $id");
    if ($cek->num_rows > 0) {
        $status_sekarang = $cek->fetch_assoc()['status'];
        $status_baru = ($status_sekarang == 'Aktif') ? 'Nonaktif' : 'Aktif';
        
        $koneksi->query("UPDATE tahun_pelajaran SET status = '$status_baru' WHERE id = $id");
        
        $msg = ($status_baru == 'Aktif') ? 'activated' : 'deactivated';
        header("Location: pengaturan.php?msg=" . $msg);
        exit;
    }
}

// Hapus
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    // Jangan hapus jika statusnya aktif
    $cek = $koneksi->query("SELECT status FROM tahun_pelajaran WHERE id = $id");
    if ($cek->num_rows > 0) {
        if ($cek->fetch_assoc()['status'] == 'Aktif') {
            header("Location: pengaturan.php?msg=error_delete_active");
            exit;
        }
        $koneksi->query("DELETE FROM tahun_pelajaran WHERE id = $id");
        header("Location: pengaturan.php?msg=deleted");
        exit;
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Ambil semua tahun pelajaran
$tahun_list = [];
$res = $koneksi->query("SELECT * FROM tahun_pelajaran ORDER BY tahun_ajaran DESC, semester DESC");
while ($row = $res->fetch_assoc()) {
    $tahun_list[] = $row;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Pengaturan Tahun Pelajaran</h3>
    <div>
        <a href="export_excel.php?type=tahun_pelajaran" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <a href="cetak_semua.php?type=tahun_pelajaran" target="_blank" class="btn btn-warning text-dark fw-bold">
            <i class="fas fa-print me-1"></i> Cetak Semua
        </a>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-<?php echo strpos($_GET['msg'], 'error') !== false ? 'danger' : (strpos($_GET['msg'], 'duplicate') !== false ? 'warning' : 'success'); ?> alert-dismissible fade show">
        <?php 
            if($_GET['msg'] == 'added') echo "Tahun pelajaran berhasil ditambahkan.";
            elseif($_GET['msg'] == 'activated') echo "Tahun pelajaran berhasil diaktifkan.";
            elseif($_GET['msg'] == 'deactivated') echo "Tahun pelajaran berhasil dinonaktifkan.";
            elseif($_GET['msg'] == 'deleted') echo "Tahun pelajaran berhasil dihapus.";
            elseif($_GET['msg'] == 'duplicate') echo "Tahun pelajaran ini sudah ada!";
            elseif($_GET['msg'] == 'error_delete_active') echo "Tidak dapat menghapus tahun pelajaran yang sedang aktif!";
            elseif($_GET['msg'] == 'date_updated') echo "Tanggal pembagian rapor berhasil diperbarui.";
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Form Tambah -->
    <div class="col-md-4 mb-4">
        <div class="card card-custom">
            <div class="card-header bg-primary text-white py-3 border-0">
                <h5 class="mb-0 fw-bold"><i class="fas fa-plus-circle me-2"></i> Tambah Tahun Pelajaran</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Tahun Ajaran</label>
                        <input type="text" name="tahun_ajaran" class="form-control" placeholder="Contoh: 2023/2024" required>
                    </div>
                    <button type="submit" name="tambah" class="btn btn-primary fw-bold w-100">
                        <i class="fas fa-save me-1"></i> Simpan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Daftar Tahun Pelajaran -->
    <div class="col-md-8 mb-4">
        <div class="card card-custom">
            <div class="card-header bg-white py-3 border-0">
                <h5 class="mb-0 fw-bold text-secondary"><i class="fas fa-list me-2"></i> Daftar Tahun Pelajaran</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th width="5%" class="text-center">No</th>
                                <th>Tahun Ajaran</th>
                                <th>Tanggal Rapor Ganjil</th>
                                <th>Tanggal Rapor Genap</th>
                                <th class="text-center">Status</th>
                                <th width="25%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($tahun_list) > 0): $no=1; foreach($tahun_list as $t): ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($t['tahun_ajaran']) ?></td>
                                <td><?= $t['tanggal_rapor_1'] ? date('d-m-Y', strtotime($t['tanggal_rapor_1'])) : '<span class="text-muted fst-italic">Belum diatur</span>' ?></td>
                                <td><?= $t['tanggal_rapor_2'] ? date('d-m-Y', strtotime($t['tanggal_rapor_2'])) : '<span class="text-muted fst-italic">Belum diatur</span>' ?></td>
                                <td class="text-center">
                                    <?php if($t['status'] == 'Aktif'): ?>
                                        <span class="badge bg-success px-3 py-2"><i class="fas fa-check-circle me-1"></i> Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary px-3 py-2">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#editTanggalModal<?= $t['id'] ?>" title="Atur Tanggal Rapor">
                                        <i class="fas fa-calendar-alt"></i> Tanggal
                                    </button>
                                    <?php if($t['status'] != 'Aktif'): ?>
                                        <a href="pengaturan.php?toggle_status=<?= $t['id'] ?>" class="btn btn-sm btn-success" title="Aktifkan"><i class="fas fa-toggle-off"></i></a>
                                        <a href="pengaturan.php?hapus=<?= $t['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus tahun pelajaran ini?')" title="Hapus"><i class="fas fa-trash"></i></a>
                                    <?php else: ?>
                                        <a href="pengaturan.php?toggle_status=<?= $t['id'] ?>" class="btn btn-sm btn-warning text-dark" title="Nonaktifkan"><i class="fas fa-toggle-on"></i></a>
                                        <button class="btn btn-sm btn-outline-secondary" disabled title="Tidak bisa menghapus yang aktif"><i class="fas fa-trash"></i></button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data tahun pelajaran.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Tanggal (Rendered outside table to prevent stacking context/transparency issues) -->
<?php foreach($tahun_list as $t): ?>
<div class="modal fade" id="editTanggalModal<?= $t['id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST">
            <input type="hidden" name="id" value="<?= $t['id'] ?>">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-calendar-alt me-2"></i> Atur Tanggal Rapor - TA <?= htmlspecialchars($t['tahun_ajaran']) ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-start">
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark">Tanggal Rapor Semester 1 (Ganjil)</label>
                    <input type="date" name="tanggal_rapor_1" class="form-control" value="<?= htmlspecialchars($t['tanggal_rapor_1'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark">Tanggal Rapor Semester 2 (Genap)</label>
                    <input type="date" name="tanggal_rapor_2" class="form-control" value="<?= htmlspecialchars($t['tanggal_rapor_2'] ?? '') ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="edit_tanggal" class="btn btn-info text-white fw-bold">
                    <i class="fas fa-save me-1"></i> Simpan Tanggal
                </button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<?php include 'layouts/footer.php'; ?>
