<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek']);

// Proses Tambah
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    $nama = bersihkan_input($_POST['nama_jurusan']);
    $ket = bersihkan_input($_POST['keterangan']);
    
    $stmt = $koneksi->prepare("INSERT INTO jurusan (nama_jurusan, keterangan) VALUES (?, ?)");
    $stmt->bind_param("ss", $nama, $ket);
    $stmt->execute();
    header("Location: jurusan.php?msg=added");
    exit;
}

// Proses Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    $id = (int)$_POST['id'];
    $nama = bersihkan_input($_POST['nama_jurusan']);
    $ket = bersihkan_input($_POST['keterangan']);
    
    $stmt = $koneksi->prepare("UPDATE jurusan SET nama_jurusan=?, keterangan=? WHERE id=?");
    $stmt->bind_param("ssi", $nama, $ket, $id);
    $stmt->execute();
    header("Location: jurusan.php?msg=updated");
    exit;
}

// Proses Hapus
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $koneksi->query("DELETE FROM jurusan WHERE id=$id");
    header("Location: jurusan.php?msg=deleted");
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

$query = "SELECT * FROM jurusan ORDER BY nama_jurusan ASC";
$result = $koneksi->query($query);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Jurusan / Program Keahlian</h3>
    <div>
        <a href="export_excel.php?type=jurusan" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <a href="cetak_semua.php?type=jurusan" target="_blank" class="btn btn-warning text-dark fw-bold me-2">
            <i class="fas fa-print me-1"></i> Cetak Semua
        </a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fas fa-plus-circle me-1"></i> Tambah Jurusan
        </button>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Data jurusan berhasil <?= $_GET['msg'] == 'added' ? 'ditambahkan' : ($_GET['msg'] == 'updated' ? 'diperbarui' : 'dihapus') ?>.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="5%" class="text-center">No</th>
                        <th>Nama Jurusan</th>
                        <th>Keterangan</th>
                        <th width="15%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $modals = ''; if($result->num_rows > 0): $no = 1; while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center"><?= $no++; ?></td>
                        <td class="fw-bold text-primary"><?= htmlspecialchars($row['nama_jurusan']); ?></td>
                        <td><?= htmlspecialchars($row['keterangan'] ?: '-'); ?></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>"><i class="fas fa-edit"></i> Edit</button>
                            <a href="jurusan.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus jurusan ini? Kelas yang terhubung akan menjadi tanpa jurusan.')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>

                    <!-- Edit Modal -->
                    <?php ob_start(); ?>
                    <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <form class="modal-content" method="POST">
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit Jurusan</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body text-start">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Jurusan (Misal: IPA, RPL, TKR)</label>
                                        <input type="text" name="nama_jurusan" class="form-control" required value="<?= htmlspecialchars($row['nama_jurusan']) ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Keterangan Singkat</label>
                                        <textarea name="keterangan" class="form-control" rows="2"><?= htmlspecialchars($row['keterangan']) ?></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" name="edit" class="btn btn-primary">Simpan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php $modals .= ob_get_clean(); ?>

                    <?php endwhile; else: ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data jurusan. (Boleh dikosongkan untuk SD/SMP Umum)</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $modals ?>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Jurusan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama Jurusan (Misal: IPA, RPL, TKR)</label>
                    <input type="text" name="nama_jurusan" class="form-control" required placeholder="Rekayasa Perangkat Lunak">
                </div>
                <div class="mb-3">
                    <label class="form-label">Keterangan Singkat</label>
                    <textarea name="keterangan" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="add" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
