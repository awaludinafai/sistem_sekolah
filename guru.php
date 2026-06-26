<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum']);

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Ambil info file foto
    $stmt = $koneksi->prepare("SELECT photo, user_id FROM guru WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $guru = $stmt->get_result()->fetch_assoc();
    
    if ($guru) {
        // Hapus foto jika ada
        if (!empty($guru['photo']) && file_exists('uploads/guru/' . $guru['photo'])) {
            unlink('uploads/guru/' . $guru['photo']);
        }
        
        // Hapus data guru
        $koneksi->query("DELETE FROM guru WHERE id = $id");
        
        // Opsional: Hapus user loginnya juga jika otomatis dibuat
        if ($guru['user_id']) {
            $koneksi->query("DELETE FROM users WHERE id = " . $guru['user_id']);
        }
        
        header("Location: guru.php?msg=deleted");
        exit;
    }
}

// Handle Bulk Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_delete'])) {
    if (!empty($_POST['ids'])) {
        $ids_array = array_map('intval', explode(',', $_POST['ids']));
        $ids_list = implode(',', $ids_array);
        
        // Ambil info file foto dan user_id untuk semua guru yang dipilih
        $res = $koneksi->query("SELECT photo, user_id FROM guru WHERE id IN ($ids_list)");
        if ($res) {
            $user_ids = [];
            while ($guru = $res->fetch_assoc()) {
                if (!empty($guru['photo']) && file_exists('uploads/guru/' . $guru['photo'])) {
                    @unlink('uploads/guru/' . $guru['photo']);
                }
                if ($guru['user_id']) {
                    $user_ids[] = $guru['user_id'];
                }
            }
            // Hapus data guru
            $koneksi->query("DELETE FROM guru WHERE id IN ($ids_list)");
            
            // Hapus user login-nya
            if (!empty($user_ids)) {
                $user_ids_list = implode(',', $user_ids);
                $koneksi->query("DELETE FROM users WHERE id IN ($user_ids_list)");
            }
            
            header("Location: guru.php?msg=deleted");
        } else {
            header("Location: guru.php");
        }
    } else {
        header("Location: guru.php");
    }
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

$query = "SELECT * FROM guru ORDER BY nama ASC";
$result = $koneksi->query($query);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Data Guru & Tendik</h3>
    <div>
        <form method="POST" id="form-bulk-delete" class="d-inline-block me-2" style="display: none;">
            <input type="hidden" name="ids" id="selected-ids">
            <button type="submit" name="bulk_delete" id="btn-bulk-delete" class="btn btn-danger fw-bold" onclick="return confirm('Hapus semua data guru yang dicentang?')">
                <i class="fas fa-trash me-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
            </button>
        </form>
        <a href="import_csv.php?type=guru" class="btn btn-outline-primary fw-bold me-2">
            <i class="fas fa-file-import me-1"></i> Import Excel
        </a>
        <a href="export_excel.php?type=guru" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <a href="guru_cetak_semua.php" target="_blank" class="btn btn-warning text-dark fw-bold me-2">
            <i class="fas fa-print me-1"></i> Cetak Semua Data
        </a>
        <a href="guru_form.php" class="btn btn-primary">
            <i class="fas fa-plus-circle me-1"></i> Tambah Data
        </a>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <?php if($_GET['msg'] == 'added'): ?>
        <div class="alert alert-success">Data guru berhasil ditambahkan.</div>
    <?php elseif($_GET['msg'] == 'updated'): ?>
        <div class="alert alert-success">Data guru berhasil diperbarui.</div>
    <?php elseif($_GET['msg'] == 'deleted'): ?>
        <div class="alert alert-success">Data guru berhasil dihapus.</div>
    <?php endif; ?>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body-custom">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="3%" class="text-center no-sort"><input type="checkbox" id="check-all" class="form-check-input"></th>
                        <th width="5%">No</th>
                        <th width="10%">Foto</th>
                        <th>NIP/NIK</th>
                        <th>Nama Lengkap</th>
                        <th>Jenis PTK</th>
                        <th>No HP</th>
                        <th width="15%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($result->num_rows > 0): ?>
                        <?php $no = 1; while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td class="text-center"><input type="checkbox" class="row-checkbox form-check-input" value="<?= $row['id']; ?>"></td>
                            <td><?= $no++; ?></td>
                            <td>
                                <?php if($row['photo']): ?>
                                    <img src="uploads/guru/<?= htmlspecialchars($row['photo']); ?>" alt="Foto" width="50" height="50" class="rounded-circle object-fit-cover">
                                <?php else: ?>
                                    <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                        <i class="fas fa-user"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><?= htmlspecialchars($row['nip'] ?: '-'); ?></div>
                                <div class="small text-muted">NIK: <?= htmlspecialchars($row['nik']); ?></div>
                            </td>
                            <td class="fw-bold"><?= htmlspecialchars($row['nama']); ?></td>
                            <td><?= htmlspecialchars($row['jenis_gtk']); ?></td>
                            <td><?= htmlspecialchars($row['no_hp']); ?></td>
                            <td>
                                <a href="guru_profil.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-success text-white" title="Lihat Profil">
                                    <i class="fas fa-eye"></i> Profil
                                </a>
                                <a href="guru_form.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-info text-white" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="guru_cetak.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-warning text-white" title="Cetak Biodata" target="_blank">
                                    <i class="fas fa-print"></i>
                                </a>
                                <a href="guru.php?delete=<?= $row['id']; ?>" class="btn btn-sm btn-danger" title="Hapus" onclick="return confirm('Yakin ingin menghapus data ini?');">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Belum ada data guru/tendik</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
