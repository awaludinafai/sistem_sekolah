<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'bendahara', 'guru']);

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Auto Migrate Database Keuangan (menghindari error jika user lupa menjalankan alter script)
$cek_kolom = $koneksi->query("SHOW COLUMNS FROM keuangan LIKE 'user_id'");
if ($cek_kolom->num_rows == 0) {
    $koneksi->query("TRUNCATE TABLE keuangan");
    try { $koneksi->query("ALTER TABLE keuangan DROP COLUMN jenis"); } catch (Exception $e) {}
    try { $koneksi->query("ALTER TABLE keuangan DROP COLUMN kategori"); } catch (Exception $e) {}
    try { $koneksi->query("ALTER TABLE keuangan DROP COLUMN keterangan"); } catch (Exception $e) {}
    
    try {
        $koneksi->query("ALTER TABLE keuangan 
            ADD COLUMN nama_barang VARCHAR(255) NOT NULL AFTER id,
            ADD COLUMN jumlah_barang INT(11) NOT NULL DEFAULT 1 AFTER nama_barang,
            ADD COLUMN tempat_belanja VARCHAR(255) NULL AFTER nominal,
            ADD COLUMN orang_berkaitan VARCHAR(255) NOT NULL AFTER tempat_belanja,
            ADD COLUMN user_id INT(11) NULL AFTER orang_berkaitan
        ");
    } catch(Exception $e) {}
    
    try { $koneksi->query("ALTER TABLE keuangan ADD COLUMN nota VARCHAR(255) NULL AFTER tanggal"); } catch (Exception $e) {}
    
    header("Location: keuangan.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    $nama_barang = bersihkan_input($_POST['nama_barang']);
    $jumlah_barang = (int)$_POST['jumlah_barang'];
    $nominal = (float)$_POST['nominal'];
    $tanggal = bersihkan_input($_POST['tanggal']);
    $tempat_belanja = bersihkan_input($_POST['tempat_belanja']);
    $orang_berkaitan = bersihkan_input($_POST['orang_berkaitan']);
    
    // Upload Nota
    $nota_file = null;
    if (isset($_FILES['nota']) && $_FILES['nota']['error'] == 0) {
        $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($_FILES['nota']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $subfolder = date('Y/m');
            $upload_dir = 'uploads/nota/' . $subfolder . '/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $filename = 'nota_' . time() . '_' . uniqid() . '.' . $ext;
            $nota_file = $subfolder . '/' . $filename;
            move_uploaded_file($_FILES['nota']['tmp_name'], 'uploads/nota/' . $nota_file);
        }
    }
    
    $stmt = $koneksi->prepare("INSERT INTO keuangan (nama_barang, jumlah_barang, nominal, tempat_belanja, orang_berkaitan, tanggal, nota, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sidssssi", $nama_barang, $jumlah_barang, $nominal, $tempat_belanja, $orang_berkaitan, $tanggal, $nota_file, $user_id);
    $stmt->execute();
    header("Location: keuangan.php?msg=added");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    $id = (int)$_POST['id'];
    
    // Cek kepemilikan jika guru
    $cek = $koneksi->query("SELECT nota, user_id FROM keuangan WHERE id = $id")->fetch_assoc();
    if ($cek && ($role != 'guru' || $cek['user_id'] == $user_id)) {
        $nama_barang = bersihkan_input($_POST['nama_barang']);
        $jumlah_barang = (int)$_POST['jumlah_barang'];
        $nominal = (float)$_POST['nominal'];
        $tanggal = bersihkan_input($_POST['tanggal']);
        $tempat_belanja = bersihkan_input($_POST['tempat_belanja']);
        $orang_berkaitan = bersihkan_input($_POST['orang_berkaitan']);
        
        $nota_file = $cek['nota'];
        if (isset($_FILES['nota']) && $_FILES['nota']['error'] == 0) {
            $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
            $ext = strtolower(pathinfo($_FILES['nota']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $subfolder = date('Y/m');
                $upload_dir = 'uploads/nota/' . $subfolder . '/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                $filename = 'nota_' . time() . '_' . uniqid() . '.' . $ext;
                $new_nota = $subfolder . '/' . $filename;
                if (move_uploaded_file($_FILES['nota']['tmp_name'], 'uploads/nota/' . $new_nota)) {
                    if ($cek['nota'] && file_exists('uploads/nota/' . $cek['nota'])) {
                        @unlink('uploads/nota/' . $cek['nota']);
                    }
                    $nota_file = $new_nota;
                }
            }
        }
        
        $stmt = $koneksi->prepare("UPDATE keuangan SET nama_barang=?, jumlah_barang=?, nominal=?, tempat_belanja=?, orang_berkaitan=?, tanggal=?, nota=? WHERE id=?");
        $stmt->bind_param("sidssssi", $nama_barang, $jumlah_barang, $nominal, $tempat_belanja, $orang_berkaitan, $tanggal, $nota_file, $id);
        $stmt->execute();
        header("Location: keuangan.php?msg=updated");
    } else {
        header("Location: keuangan.php?msg=error_access");
    }
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Cek kepemilikan jika guru
    $cek = $koneksi->query("SELECT nota, user_id FROM keuangan WHERE id = $id")->fetch_assoc();
    if ($cek && ($role != 'guru' || $cek['user_id'] == $user_id)) {
        if ($cek['nota'] && file_exists('uploads/nota/' . $cek['nota'])) {
            @unlink('uploads/nota/' . $cek['nota']);
        }
        $koneksi->query("DELETE FROM keuangan WHERE id = $id");
        header("Location: keuangan.php?msg=deleted");
    } else {
        header("Location: keuangan.php?msg=error_access");
    }
    exit;
}

// Handle Bulk Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_delete'])) {
    if (!empty($_POST['ids'])) {
        $ids_array = array_map('intval', explode(',', $_POST['ids']));
        $ids_list = implode(',', $ids_array);
        
        // Fetch files to unlink and check permissions if guru
        if ($role == 'guru') {
            $check_res = $koneksi->query("SELECT id, nota FROM keuangan WHERE id IN ($ids_list) AND user_id = $user_id");
        } else {
            $check_res = $koneksi->query("SELECT id, nota FROM keuangan WHERE id IN ($ids_list)");
        }
        
        $valid_ids = [];
        while ($row = $check_res->fetch_assoc()) {
            $valid_ids[] = $row['id'];
            if ($row['nota'] && file_exists('uploads/nota/' . $row['nota'])) {
                @unlink('uploads/nota/' . $row['nota']);
            }
        }
        
        if (!empty($valid_ids)) {
            $valid_ids_list = implode(',', $valid_ids);
            $koneksi->query("DELETE FROM keuangan WHERE id IN ($valid_ids_list)");
            header("Location: keuangan.php?msg=deleted");
        } else {
            header("Location: keuangan.php?msg=error_access");
        }
    } else {
        header("Location: keuangan.php");
    }
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Filter
$filter_bulan = !empty($_GET['bulan']) ? $_GET['bulan'] : date('m');
$filter_tahun = !empty($_GET['tahun']) ? $_GET['tahun'] : date('Y');

$bulan_indonesia = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

if ($role == 'guru') {
    $query = "SELECT * FROM keuangan WHERE user_id = $user_id AND MONTH(tanggal) = '$filter_bulan' AND YEAR(tanggal) = '$filter_tahun' ORDER BY tanggal ASC, id ASC";
} else {
    $query = "SELECT k.*, u.nama_lengkap as penginput FROM keuangan k LEFT JOIN users u ON k.user_id = u.id WHERE MONTH(k.tanggal) = '$filter_bulan' AND YEAR(k.tanggal) = '$filter_tahun' ORDER BY k.tanggal ASC, k.id ASC";
}
$result = $koneksi->query($query);

// Hitung Saldo Total (Pengeluaran)
if ($role == 'guru') {
    $out_bulan = $koneksi->query("SELECT SUM(nominal) as t FROM keuangan WHERE user_id = $user_id AND MONTH(tanggal) = '$filter_bulan' AND YEAR(tanggal) = '$filter_tahun'")->fetch_assoc()['t'] ?? 0;
} else {
    $out_bulan = $koneksi->query("SELECT SUM(nominal) as t FROM keuangan WHERE MONTH(tanggal) = '$filter_bulan' AND YEAR(tanggal) = '$filter_tahun'")->fetch_assoc()['t'] ?? 0;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold"><?= $role == 'guru' ? 'Daftar Pembelanjaan Saya' : 'Laporan Pembelanjaan (Nota)' ?></h3>
    <div>
        <form method="POST" id="form-bulk-delete" class="d-inline-block me-2" style="display: none;">
            <input type="hidden" name="ids" id="selected-ids">
            <button type="submit" name="bulk_delete" id="btn-bulk-delete" class="btn btn-danger fw-bold" onclick="return confirm('Hapus semua data pembelanjaan yang dicentang?')">
                <i class="fas fa-trash me-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
            </button>
        </form>
        <a href="export_excel.php?type=keuangan&bulan=<?= $filter_bulan ?>&tahun=<?= $filter_tahun ?>" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <a href="cetak_semua.php?type=keuangan&bulan=<?= $filter_bulan ?>&tahun=<?= $filter_tahun ?>" target="_blank" class="btn btn-warning text-dark fw-bold me-2">
            <i class="fas fa-print me-1"></i> Cetak Semua
        </a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fas fa-plus-circle me-1"></i> Input Pembelanjaan
        </button>
    </div>
</div>

<!-- Ringkasan Saldo -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card bg-danger text-white h-100 border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4 text-center">
                <p class="mb-1 fw-bold text-uppercase" style="font-size: 0.8rem; letter-spacing: 1px;">Total Pembelanjaan Bulan Ini</p>
                <h3 class="mb-0 fw-bold">Rp <?= number_format($out_bulan, 0, ',', '.') ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-custom h-100 mb-0">
            <div class="card-body-custom d-flex align-items-center justify-content-center">
                <form method="GET" class="d-flex gap-2 w-100">
                    <select name="bulan" class="form-select">
                        <?php foreach($bulan_indonesia as $m => $nama_bulan): ?>
                            <option value="<?= $m ?>" <?= $filter_bulan == $m ? 'selected' : '' ?>><?= $nama_bulan ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="tahun" class="form-select">
                        <?php 
                        $years_res = $koneksi->query("SELECT DISTINCT YEAR(tanggal) as thn FROM keuangan ORDER BY thn DESC");
                        $years_list = [];
                        while ($yr = $years_res->fetch_assoc()) {
                            if (!empty($yr['thn'])) {
                                $years_list[] = (int)$yr['thn'];
                            }
                        }
                        if (!in_array((int)date('Y'), $years_list)) {
                            $years_list[] = (int)date('Y');
                        }
                        if (!in_array((int)$filter_tahun, $years_list)) {
                            $years_list[] = (int)$filter_tahun;
                        }
                        rsort($years_list);
                        foreach($years_list as $yr): 
                        ?>
                            <option value="<?= $yr ?>" <?= $filter_tahun == $yr ? 'selected' : '' ?>><?= $yr ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-secondary">Filter</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-<?= strpos($_GET['msg'], 'error') !== false ? 'danger' : 'success' ?> alert-dismissible fade show">
        <?php 
            if($_GET['msg'] == 'added') echo "Data pembelanjaan berhasil ditambahkan.";
            elseif($_GET['msg'] == 'updated') echo "Data pembelanjaan berhasil diperbarui.";
            elseif($_GET['msg'] == 'deleted') echo "Data pembelanjaan berhasil dihapus.";
            elseif($_GET['msg'] == 'error_access') echo "Anda tidak memiliki akses untuk mengubah data ini!";
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0">
                <thead class="table-light text-center">
                    <tr>
                        <th width="3%" class="text-center no-sort"><input type="checkbox" id="check-all" class="form-check-input"></th>
                        <th width="5%">No</th>
                        <th width="10%">Tanggal</th>
                        <?php if($role != 'guru'): ?>
                        <th width="15%">Penginput</th>
                        <?php endif; ?>
                        <th width="20%">Barang & Jumlah</th>
                        <th width="15%">Pihak/Tertuju</th>
                        <th width="10%">Tempat Belanja</th>
                        <th width="10%">Total Nominal</th>
                        <th width="10%">Bukti Nota</th>
                        <th width="5%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $modals = ''; if($result->num_rows > 0): $no = 1; while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center">
                            <input type="checkbox" class="row-checkbox form-check-input" value="<?= $row['id']; ?>">
                        </td>
                        <td class="text-center"><?= $no++; ?></td>
                        <td class="text-center"><?= date('d M Y', strtotime($row['tanggal'])) ?></td>
                        <?php if($role != 'guru'): ?>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($row['penginput'] ?? 'User Dihapus') ?></span></td>
                        <?php endif; ?>
                        <td>
                            <strong class="text-primary"><?= htmlspecialchars($row['nama_barang']) ?></strong><br>
                            <small class="text-muted">Qty: <?= $row['jumlah_barang'] ?></small>
                        </td>
                        <td><?= $row['orang_berkaitan'] ? htmlspecialchars($row['orang_berkaitan']) : '-' ?></td>
                        <td><?= htmlspecialchars($row['tempat_belanja'] ?: '-') ?></td>
                        <td class="text-end fw-bold">Rp <?= number_format($row['nominal'], 0, ',', '.') ?></td>
                        <td class="text-center">
                            <?php if($row['nota']): ?>
                                <a href="uploads/nota/<?= $row['nota'] ?>" target="_blank" class="btn btn-sm btn-outline-info" title="Lihat Nota"><i class="fas fa-file-invoice"></i> Lihat</a>
                            <?php else: ?>
                                <span class="badge bg-light text-dark border">Tanpa Nota</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <div class="btn-group gap-1">
                                <button type="button" class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>" title="Edit"><i class="fas fa-edit"></i></button>
                                <a href="keuangan.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus data pembelanjaan ini?')" title="Hapus"><i class="fas fa-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    
                    <?php ob_start(); ?>
                    <!-- Edit Modal -->
                    <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <form class="modal-content" method="POST" enctype="multipart/form-data">
                                <div class="modal-header bg-info text-white">
                                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i> Edit Pembelanjaan</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body text-start">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Nama Barang *</label>
                                            <input type="text" name="nama_barang" class="form-control" required value="<?= htmlspecialchars($row['nama_barang']) ?>">
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">Jumlah Barang *</label>
                                            <input type="number" name="jumlah_barang" class="form-control" required min="1" value="<?= $row['jumlah_barang'] ?>">
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">Tanggal Beli *</label>
                                            <input type="date" name="tanggal" class="form-control" required value="<?= $row['tanggal'] ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Total Harga (Rp) *</label>
                                            <input type="number" name="nominal" class="form-control" required min="0" value="<?= $row['nominal'] ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Tempat Belanja (Toko)</label>
                                            <input type="text" name="tempat_belanja" class="form-control" value="<?= htmlspecialchars($row['tempat_belanja'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Pihak Tertuju / Berkaitan</label>
                                            <input type="text" name="orang_berkaitan" class="form-control" value="<?= htmlspecialchars($row['orang_berkaitan'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Upload Bukti Nota (Baru)</label>
                                            <input type="file" name="nota" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                            <?php if($row['nota']): ?>
                                                <small class="text-success"><i class="fas fa-check-circle"></i> Ada nota tersimpan: <a href="uploads/nota/<?= $row['nota'] ?>" target="_blank"><?= $row['nota'] ?></a></small>
                                            <?php else: ?>
                                                <small class="text-muted">Format: PDF, JPG, PNG.</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" name="edit" class="btn btn-info text-white fw-bold">Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php $modals .= ob_get_clean(); ?>

                    <?php endwhile; else: ?>
                    <tr><td colspan="<?= $role == 'guru' ? '9' : '10' ?>" class="text-center text-muted py-5">Belum ada data pembelanjaan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $modals ?>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST" enctype="multipart/form-data">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-cart-plus me-2"></i> Input Pembelanjaan Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-start">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama Barang *</label>
                        <input type="text" name="nama_barang" class="form-control" required placeholder="Contoh: Kertas HVS A4">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Jumlah Barang *</label>
                        <input type="number" name="jumlah_barang" class="form-control" required min="1" value="1">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Tanggal Beli *</label>
                        <input type="date" name="tanggal" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Total Harga (Rp) *</label>
                        <input type="number" name="nominal" class="form-control" required min="0" placeholder="Total biaya">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tempat Belanja (Toko)</label>
                        <input type="text" name="tempat_belanja" class="form-control" placeholder="Contoh: Toko Buku Merdeka">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Pihak Tertuju / Berkaitan</label>
                        <input type="text" name="orang_berkaitan" class="form-control" placeholder="Contoh: Panitia Lomba / Tata Usaha (Opsional)">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Upload Bukti Nota</label>
                        <input type="file" name="nota" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        <small class="text-muted">Format: PDF, JPG, PNG.</small>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="add" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<?php 
// Buat folder nota jika belum ada
if (!is_dir('uploads/nota')) {
    mkdir('uploads/nota', 0777, true);
}
include 'layouts/footer.php'; 
?>
