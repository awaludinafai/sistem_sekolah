<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $nama_ekskul = bersihkan_input($_POST['nama_ekskul']);
        $pembina_id = !empty($_POST['pembina_id']) ? (int)$_POST['pembina_id'] : NULL;
        
        $stmt = $koneksi->prepare("INSERT INTO ekskul (nama_ekskul, pembina_id) VALUES (?, ?)");
        $stmt->bind_param("si", $nama_ekskul, $pembina_id);
        $stmt->execute();
        header("Location: ekskul.php?msg=added");
        exit;
    } elseif (isset($_POST['edit'])) {
        $id = (int)$_POST['id'];
        $nama_ekskul = bersihkan_input($_POST['nama_ekskul']);
        $pembina_id = !empty($_POST['pembina_id']) ? (int)$_POST['pembina_id'] : NULL;
        
        $stmt = $koneksi->prepare("UPDATE ekskul SET nama_ekskul=?, pembina_id=? WHERE id=?");
        $stmt->bind_param("sii", $nama_ekskul, $pembina_id, $id);
        $stmt->execute();
        header("Location: ekskul.php?msg=updated");
        exit;
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $koneksi->query("DELETE FROM ekskul WHERE id = $id");
    header("Location: ekskul.php?msg=deleted");
    exit;
}

// Handle Bulk Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_delete'])) {
    if (!empty($_POST['ids'])) {
        $ids_array = array_map('intval', explode(',', $_POST['ids']));
        $ids_list = implode(',', $ids_array);
        $koneksi->query("DELETE FROM ekskul WHERE id IN ($ids_list)");
        header("Location: ekskul.php?msg=deleted");
    } else {
        header("Location: ekskul.php");
    }
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Ambil data guru
$gurus = [];
$g_res = $koneksi->query("SELECT id, nama FROM guru ORDER BY nama");
while ($g = $g_res->fetch_assoc()) $gurus[] = $g;

$query = "SELECT e.*, g.nama as pembina FROM ekskul e LEFT JOIN guru g ON e.pembina_id = g.id ORDER BY e.nama_ekskul ASC";
$result = $koneksi->query($query);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Data Ekstrakurikuler</h3>
    <div>
        <form method="POST" id="form-bulk-delete" class="d-inline-block me-2" style="display: none;">
            <input type="hidden" name="ids" id="selected-ids">
            <button type="submit" name="bulk_delete" id="btn-bulk-delete" class="btn btn-danger fw-bold" onclick="return confirm('Hapus semua data ekstrakurikuler yang dicentang?')">
                <i class="fas fa-trash me-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
            </button>
        </form>
        <a href="export_excel.php?type=ekskul" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <a href="cetak_semua.php?type=ekskul" target="_blank" class="btn btn-warning text-dark fw-bold me-2">
            <i class="fas fa-print me-1"></i> Cetak Semua
        </a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fas fa-plus-circle me-1"></i> Tambah Ekskul
        </button>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Data ekstrakurikuler berhasil <?= $_GET['msg'] == 'added' ? 'ditambahkan' : ($_GET['msg'] == 'updated' ? 'diperbarui' : 'dihapus') ?>.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body-custom">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="3%" class="text-center no-sort"><input type="checkbox" id="check-all" class="form-check-input"></th>
                        <th width="5%" class="text-center">No</th>
                        <th>Nama Ekstrakurikuler</th>
                        <th>Guru Pembina</th>
                        <th width="15%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $modals = ''; if($result->num_rows > 0): $no = 1; while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center">
                            <input type="checkbox" class="row-checkbox form-check-input" value="<?= $row['id']; ?>">
                        </td>
                        <td class="text-center"><?= $no++; ?></td>
                        <td class="fw-bold text-primary"><?= htmlspecialchars($row['nama_ekskul']); ?></td>
                        <td><?= htmlspecialchars($row['pembina'] ?? 'Belum Diatur'); ?></td>
                        <td>
                            <a href="ekskul_anggota.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-success text-white" title="Kelola Anggota"><i class="fas fa-users"></i></a>
                            <button class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>" title="Edit Ekskul"><i class="fas fa-edit"></i></button>
                            <a href="ekskul.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus ekskul ini?')" title="Hapus"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>

                    <!-- Edit Modal -->
                    <?php ob_start(); ?>
                    <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <form class="modal-content" method="POST">
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit Ekskul</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Ekstrakurikuler *</label>
                                        <input type="text" name="nama_ekskul" class="form-control" required value="<?= htmlspecialchars($row['nama_ekskul']) ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Guru Pembina</label>
                                        <select name="pembina_id" class="form-select">
                                            <option value="">-- Pilih Pembina --</option>
                                            <?php foreach($gurus as $g): ?>
                                                <option value="<?= $g['id'] ?>" <?= $row['pembina_id'] == $g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['nama']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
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
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data ekskul</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $modals; ?>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Tambah Ekstrakurikuler</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama Ekstrakurikuler *</label>
                    <input type="text" name="nama_ekskul" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Guru Pembina</label>
                    <select name="pembina_id" class="form-select">
                        <option value="">-- Pilih Pembina --</option>
                        <?php foreach($gurus as $g): ?>
                            <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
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
