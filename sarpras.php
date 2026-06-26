<?php
require_once 'koneksi.php';
cek_akses(['admin']);

// Auto-update Database (sarpras condition counts)
$updates = [
    "ALTER TABLE sarpras ADD COLUMN baik INT NOT NULL DEFAULT 0",
    "ALTER TABLE sarpras ADD COLUMN rusak_ringan INT NOT NULL DEFAULT 0",
    "ALTER TABLE sarpras ADD COLUMN rusak_berat INT NOT NULL DEFAULT 0"
];
foreach ($updates as $q) {
    try { $koneksi->query($q); } catch (Exception $e) {}
}

// Migration for existing data
try {
    $koneksi->query("UPDATE sarpras SET baik = jumlah WHERE baik = 0 AND rusak_ringan = 0 AND rusak_berat = 0 AND kondisi = 'Baik' AND jumlah > 0");
    $koneksi->query("UPDATE sarpras SET rusak_ringan = jumlah WHERE baik = 0 AND rusak_ringan = 0 AND rusak_berat = 0 AND kondisi = 'Rusak Ringan' AND jumlah > 0");
    $koneksi->query("UPDATE sarpras SET rusak_berat = jumlah WHERE baik = 0 AND rusak_ringan = 0 AND rusak_berat = 0 AND kondisi = 'Rusak Berat' AND jumlah > 0");
} catch (Exception $e) {}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $nama_barang = bersihkan_input($_POST['nama_barang']);
        $kode_barang = bersihkan_input($_POST['kode_barang']);
        $kategori = bersihkan_input($_POST['kategori']);
        $baik = (int)$_POST['baik'];
        $rusak_ringan = (int)$_POST['rusak_ringan'];
        $rusak_berat = (int)$_POST['rusak_berat'];
        $jumlah = $baik + $rusak_ringan + $rusak_berat;
        
        // Determine dominant condition
        if ($baik >= $rusak_ringan && $baik >= $rusak_berat) {
            $kondisi = 'Baik';
        } elseif ($rusak_ringan >= $baik && $rusak_ringan >= $rusak_berat) {
            $kondisi = 'Rusak Ringan';
        } else {
            $kondisi = 'Rusak Berat';
        }
        
        $lokasi = bersihkan_input($_POST['lokasi']);
        $tanggal_perolehan = bersihkan_input($_POST['tanggal_perolehan']);
        
        $stmt = $koneksi->prepare("INSERT INTO sarpras (nama_barang, kode_barang, kategori, jumlah, baik, rusak_ringan, rusak_berat, kondisi, lokasi, tanggal_perolehan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssiiiisss", $nama_barang, $kode_barang, $kategori, $jumlah, $baik, $rusak_ringan, $rusak_berat, $kondisi, $lokasi, $tanggal_perolehan);
        $stmt->execute();
        header("Location: sarpras.php?msg=added");
        exit;
    } elseif (isset($_POST['edit'])) {
        $id = (int)$_POST['id'];
        $nama_barang = bersihkan_input($_POST['nama_barang']);
        $kode_barang = bersihkan_input($_POST['kode_barang']);
        $kategori = bersihkan_input($_POST['kategori']);
        $baik = (int)$_POST['baik'];
        $rusak_ringan = (int)$_POST['rusak_ringan'];
        $rusak_berat = (int)$_POST['rusak_berat'];
        $jumlah = $baik + $rusak_ringan + $rusak_berat;
        
        // Determine dominant condition
        if ($baik >= $rusak_ringan && $baik >= $rusak_berat) {
            $kondisi = 'Baik';
        } elseif ($rusak_ringan >= $baik && $rusak_ringan >= $rusak_berat) {
            $kondisi = 'Rusak Ringan';
        } else {
            $kondisi = 'Rusak Berat';
        }
        
        $lokasi = bersihkan_input($_POST['lokasi']);
        $tanggal_perolehan = bersihkan_input($_POST['tanggal_perolehan']);
        
        $stmt = $koneksi->prepare("UPDATE sarpras SET nama_barang=?, kode_barang=?, kategori=?, jumlah=?, baik=?, rusak_ringan=?, rusak_berat=?, kondisi=?, lokasi=?, tanggal_perolehan=? WHERE id=?");
        $stmt->bind_param("sssiiiisssi", $nama_barang, $kode_barang, $kategori, $jumlah, $baik, $rusak_ringan, $rusak_berat, $kondisi, $lokasi, $tanggal_perolehan, $id);
        $stmt->execute();
        header("Location: sarpras.php?msg=updated");
        exit;
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $koneksi->query("DELETE FROM sarpras WHERE id = $id");
    header("Location: sarpras.php?msg=deleted");
    exit;
}

// Handle Bulk Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_delete'])) {
    if (!empty($_POST['ids'])) {
        $ids_array = array_map('intval', explode(',', $_POST['ids']));
        $ids_list = implode(',', $ids_array);
        $koneksi->query("DELETE FROM sarpras WHERE id IN ($ids_list)");
        header("Location: sarpras.php?msg=deleted");
    } else {
        header("Location: sarpras.php");
    }
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

$query = "SELECT * FROM sarpras ORDER BY id DESC";
$result = $koneksi->query($query);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Sarana & Prasarana (Inventaris)</h3>
    <div>
        <form method="POST" id="form-bulk-delete" class="d-inline-block me-2" style="display: none;">
            <input type="hidden" name="ids" id="selected-ids">
            <button type="submit" name="bulk_delete" id="btn-bulk-delete" class="btn btn-danger fw-bold" onclick="return confirm('Hapus semua data inventaris yang dicentang?')">
                <i class="fas fa-trash me-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
            </button>
        </form>
        <a href="export_excel.php?type=sarpras" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <a href="cetak_semua.php?type=sarpras" target="_blank" class="btn btn-warning text-dark fw-bold me-2">
            <i class="fas fa-print me-1"></i> Cetak Semua
        </a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fas fa-plus-circle me-1"></i> Tambah Barang
        </button>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Data inventaris berhasil <?= $_GET['msg'] == 'added' ? 'ditambahkan' : ($_GET['msg'] == 'updated' ? 'diperbarui' : 'dihapus') ?>.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="3%" class="text-center no-sort"><input type="checkbox" id="check-all" class="form-check-input"></th>
                        <th width="5%" class="text-center">No</th>
                        <th width="10%">Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Lokasi/Ruang</th>
                        <th width="8%" class="text-center text-success">Baik</th>
                        <th width="8%" class="text-center text-warning">R. Ringan</th>
                        <th width="8%" class="text-center text-danger">R. Berat</th>
                        <th width="8%" class="text-center">Total</th>
                        <th width="12%">Tgl Perolehan</th>
                        <th width="10%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $modals = ''; if($result->num_rows > 0): $no = 1; while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center">
                            <input type="checkbox" class="row-checkbox form-check-input" value="<?= $row['id']; ?>">
                        </td>
                        <td class="text-center"><?= $no++; ?></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($row['kode_barang']); ?></span></td>
                        <td class="fw-bold text-primary"><?= htmlspecialchars($row['nama_barang']); ?></td>
                        <td><?= htmlspecialchars($row['kategori']); ?></td>
                        <td><?= htmlspecialchars($row['lokasi']); ?></td>
                        <td class="text-center text-success fw-bold"><?= $row['baik']; ?></td>
                        <td class="text-center text-warning fw-bold"><?= $row['rusak_ringan']; ?></td>
                        <td class="text-center text-danger fw-bold"><?= $row['rusak_berat']; ?></td>
                        <td class="text-center fw-bold fs-5"><?= $row['jumlah']; ?></td>
                        <td><?= $row['tanggal_perolehan'] ? date('d/m/Y', strtotime($row['tanggal_perolehan'])) : '-' ?></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>" title="Edit"><i class="fas fa-edit"></i></button>
                            <a href="sarpras.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus barang ini dari inventaris?')" title="Hapus"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>

                    <!-- Edit Modal -->
                    <?php ob_start(); ?>
                    <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <form class="modal-content" method="POST">
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit Barang Inventaris</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Nama Barang *</label>
                                            <input type="text" name="nama_barang" class="form-control" required value="<?= htmlspecialchars($row['nama_barang']) ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Kode Barang</label>
                                            <input type="text" name="kode_barang" class="form-control" value="<?= htmlspecialchars($row['kode_barang']) ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Kategori</label>
                                            <input type="text" name="kategori" class="form-control" placeholder="Elektronik, Mebel, Buku, dll" value="<?= htmlspecialchars($row['kategori']) ?>">
                                        </div>
                                        <div class="col-md-2 mb-3">
                                            <label class="form-label">Baik *</label>
                                            <input type="number" name="baik" class="form-control" required min="0" value="<?= $row['baik'] ?>">
                                        </div>
                                        <div class="col-md-2 mb-3">
                                            <label class="form-label">Rusak Ringan *</label>
                                            <input type="number" name="rusak_ringan" class="form-control" required min="0" value="<?= $row['rusak_ringan'] ?>">
                                        </div>
                                        <div class="col-md-2 mb-3">
                                            <label class="form-label">Rusak Berat *</label>
                                            <input type="number" name="rusak_berat" class="form-control" required min="0" value="<?= $row['rusak_berat'] ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Lokasi / Ruangan</label>
                                            <input type="text" name="lokasi" class="form-control" placeholder="Ruang Guru, Gudang, dll" value="<?= htmlspecialchars($row['lokasi']) ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Tanggal Perolehan</label>
                                            <input type="date" name="tanggal_perolehan" class="form-control" value="<?= htmlspecialchars($row['tanggal_perolehan']) ?>">
                                        </div>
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
                    <tr><td colspan="12" class="text-center text-muted py-5">Belum ada data barang inventaris.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $modals; ?>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Tambah Barang Inventaris</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama Barang *</label>
                        <input type="text" name="nama_barang" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Kode Barang</label>
                        <input type="text" name="kode_barang" class="form-control">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Kategori</label>
                        <input type="text" name="kategori" class="form-control" placeholder="Elektronik, Mebel, Buku, dll">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Baik *</label>
                        <input type="number" name="baik" class="form-control" required min="0" value="0">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Rusak Ringan *</label>
                        <input type="number" name="rusak_ringan" class="form-control" required min="0" value="0">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Rusak Berat *</label>
                        <input type="number" name="rusak_berat" class="form-control" required min="0" value="0">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Lokasi / Ruangan</label>
                        <input type="text" name="lokasi" class="form-control" placeholder="Ruang Guru, Gudang, dll">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal Perolehan</label>
                        <input type="date" name="tanggal_perolehan" class="form-control">
                    </div>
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
