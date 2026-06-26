<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum']);

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Ambil info file untuk dihapus
    $stmt = $koneksi->prepare("SELECT photo, doc_ijazah, doc_skl, doc_bantuan, user_id FROM siswa WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $siswa = $stmt->get_result()->fetch_assoc();
    
    if ($siswa) {
        $files = [$siswa['photo'], $siswa['doc_ijazah'], $siswa['doc_skl']];
        if (!empty($siswa['doc_bantuan'])) {
            $bantuans = json_decode($siswa['doc_bantuan'], true);
            if(is_array($bantuans)) {
                $files = array_merge($files, $bantuans);
            }
        }

        foreach ($files as $f) {
            if (!empty($f) && file_exists('uploads/siswa/' . $f)) {
                unlink('uploads/siswa/' . $f);
            }
        }
        
        $koneksi->query("DELETE FROM siswa WHERE id = $id");
        if ($siswa['user_id']) {
            $koneksi->query("DELETE FROM users WHERE id = " . $siswa['user_id']);
        }
        
        header("Location: siswa_mutasi.php?msg=deleted");
        exit;
    }
}

// Handle Bulk Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_delete'])) {
    if (!empty($_POST['ids'])) {
        $ids_array = array_map('intval', explode(',', $_POST['ids']));
        $ids_list = implode(',', $ids_array);
        
        // Ambil info file untuk dihapus dan user_id untuk semua siswa terpilih
        $res = $koneksi->query("SELECT photo, doc_ijazah, doc_skl, doc_bantuan, user_id FROM siswa WHERE id IN ($ids_list)");
        if ($res) {
            $user_ids = [];
            while ($siswa = $res->fetch_assoc()) {
                $files = [$siswa['photo'], $siswa['doc_ijazah'], $siswa['doc_skl']];
                if (!empty($siswa['doc_bantuan'])) {
                    $bantuans = json_decode($siswa['doc_bantuan'], true);
                    if(is_array($bantuans)) {
                        $files = array_merge($files, $bantuans);
                    }
                }
                foreach ($files as $f) {
                    if (!empty($f) && file_exists('uploads/siswa/' . $f)) {
                        @unlink('uploads/siswa/' . $f);
                    }
                }
                if ($siswa['user_id']) {
                    $user_ids[] = $siswa['user_id'];
                }
            }
            // Hapus data siswa
            $koneksi->query("DELETE FROM siswa WHERE id IN ($ids_list)");
            
            // Hapus user login-nya
            if (!empty($user_ids)) {
                $user_ids_list = implode(',', $user_ids);
                $koneksi->query("DELETE FROM users WHERE id IN ($user_ids_list)");
            }
            
            header("Location: siswa_mutasi.php?msg=deleted");
        } else {
            header("Location: siswa_mutasi.php");
        }
    } else {
        header("Location: siswa_mutasi.php");
    }
    exit;
}

// Handle quick status update (restore or change status)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $id = (int)$_POST['id'];
    $status_baru = bersihkan_input($_POST['status_lulus']);
    
    $stmt = $koneksi->prepare("UPDATE siswa SET status_lulus = ? WHERE id = ?");
    $stmt->bind_param("si", $status_baru, $id);
    $stmt->execute();
    
    header("Location: siswa_mutasi.php?msg=updated");
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Filter Kelas & Status Mutasi
$filter_kelas = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$filter_status = isset($_GET['status_mutasi']) ? bersihkan_input($_GET['status_mutasi']) : '';

$where = "WHERE s.status_lulus IN ('Keluar', 'Mutasi')";
if ($filter_kelas > 0) {
    $where .= " AND s.kelas_id = $filter_kelas";
}
if (!empty($filter_status)) {
    $where .= " AND s.status_lulus = '$filter_status'";
}

$query = "
    SELECT s.*, k.nama_kelas, k.tingkat, j.nama_jurusan 
    FROM siswa s 
    LEFT JOIN kelas k ON s.kelas_id = k.id 
    LEFT JOIN jurusan j ON k.jurusan_id = j.id
    $where
    ORDER BY k.tingkat ASC, k.nama_kelas ASC, s.nama ASC
";
$result = $koneksi->query($query);

$kelas_res = $koneksi->query("SELECT id, nama_kelas FROM kelas ORDER BY tingkat, nama_kelas");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Daftar Siswa Keluar / Mutasi</h3>
    <div>
        <form method="POST" id="form-bulk-delete" class="d-inline-block me-2" style="display: none;">
            <input type="hidden" name="ids" id="selected-ids">
            <button type="submit" name="bulk_delete" id="btn-bulk-delete" class="btn btn-danger fw-bold" onclick="return confirm('Hapus semua data siswa mutasi yang dicentang?')">
                <i class="fas fa-trash me-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
            </button>
        </form>
        <a href="export_excel.php?type=siswa&status=mutasi&kelas_id=<?= $filter_kelas ?>&status_mutasi=<?= urlencode($filter_status) ?>" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <a href="siswa_mutasi_cetak.php?kelas_id=<?= $filter_kelas ?>&status_mutasi=<?= urlencode($filter_status) ?>" target="_blank" class="btn btn-warning text-dark fw-bold me-2">
            <i class="fas fa-print me-1"></i> Cetak Rekap Mutasi
        </a>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Data siswa berhasil <?= $_GET['msg'] == 'deleted' ? 'dihapus' : ($_GET['msg'] == 'updated' ? 'diperbarui' : 'diproses') ?>.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom mb-4">
    <div class="card-body-custom py-3">
        <form method="GET" class="row g-3 align-items-center">
            <div class="col-auto d-flex align-items-center">
                <label class="me-2 fw-bold text-muted text-nowrap">Filter Kelas:</label>
                <select name="kelas_id" class="form-select w-auto" onchange="this.form.submit()">
                    <option value="0">-- Semua Kelas --</option>
                    <?php 
                    $kelas_res->data_seek(0);
                    while($k = $kelas_res->fetch_assoc()): 
                    ?>
                        <option value="<?= $k['id'] ?>" <?= $filter_kelas == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kelas']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-auto d-flex align-items-center">
                <label class="me-2 fw-bold text-muted text-nowrap">Status:</label>
                <select name="status_mutasi" class="form-select w-auto" onchange="this.form.submit()">
                    <option value="">-- Semua Status --</option>
                    <option value="Keluar" <?= $filter_status == 'Keluar' ? 'selected' : '' ?>>Keluar</option>
                    <option value="Mutasi" <?= $filter_status == 'Mutasi' ? 'selected' : '' ?>>Mutasi</option>
                </select>
            </div>
        </form>
    </div>
</div>

<div class="card card-custom">
    <div class="card-body-custom">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle text-nowrap mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="3%" class="text-center no-sort"><input type="checkbox" id="check-all" class="form-check-input"></th>
                        <th width="5%">No</th>
                        <th width="8%">Foto</th>
                        <th width="15%" class="text-center">Aksi</th>
                        <th>NISN / NIS</th>
                        <th>Nama Lengkap</th>
                        <th>Kelas Terakhir</th>
                        <th>Status</th>
                        <th>L/P</th>
                        <th>No HP</th>
                        <th>Email</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $modals = ''; ?>
                    <?php if($result && $result->num_rows > 0): $no = 1; while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center"><input type="checkbox" class="row-checkbox form-check-input" value="<?= $row['id']; ?>"></td>
                        <td><?= $no++; ?></td>
                        <td>
                            <?php if($row['photo']): ?>
                                <img src="uploads/siswa/<?= htmlspecialchars($row['photo']); ?>" alt="Foto" width="50" height="50" class="rounded-circle object-fit-cover shadow-sm">
                            <?php else: ?>
                                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 50px; height: 50px;">
                                    <i class="fas fa-user"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <div class="btn-group gap-1">
                                <a href="siswa_profil.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-success text-white" title="Lihat Profil"><i class="fas fa-eye"></i> Profil</a>
                                <a href="siswa_form.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-info text-white" title="Edit Biodata"><i class="fas fa-edit"></i></a>
                                <button type="button" class="btn btn-sm btn-warning text-dark fw-bold" data-bs-toggle="modal" data-bs-target="#statusModal<?= $row['id'] ?>" title="Ubah Status"><i class="fas fa-sync-alt"></i> Status</button>
                                <a href="siswa_mutasi.php?delete=<?= $row['id']; ?>" class="btn btn-sm btn-danger" title="Hapus" onclick="return confirm('Yakin ingin menghapus permanen data siswa ini? Semua berkas dan user login siswa akan dihapus.');"><i class="fas fa-trash"></i></a>
                            </div>
                        </td>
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
                        <td>
                            <?php if ($row['status_lulus'] == 'Keluar'): ?>
                                <span class="badge bg-danger px-3 py-2"><i class="fas fa-sign-out-alt me-1"></i> Keluar</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark px-3 py-2"><i class="fas fa-exchange-alt me-1"></i> Mutasi</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($row['jenis_kelamin'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($row['no_hp'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($row['email'] ?? '-'); ?></td>
                    </tr>

                    <?php ob_start(); ?>
                    <!-- Modal Ubah Status Cepat -->
                    <div class="modal fade" id="statusModal<?= $row['id'] ?>" tabindex="-1" aria-labelledby="statusModalLabel<?= $row['id'] ?>" aria-hidden="true">
                        <div class="modal-dialog">
                            <form class="modal-content" method="POST" action="">
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold" id="statusModalLabel<?= $row['id'] ?>">Ubah Status Siswa</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body text-start">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Nama Siswa</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($row['nama']) ?>" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label for="status_lulus_edit<?= $row['id'] ?>" class="form-label fw-bold">Status Baru *</label>
                                        <select name="status_lulus" id="status_lulus_edit<?= $row['id'] ?>" class="form-select" required>
                                            <option value="Belum Lulus" <?= $row['status_lulus'] == 'Belum Lulus' ? 'selected' : '' ?>>Aktif (Belum Lulus)</option>
                                            <option value="Lulus" <?= $row['status_lulus'] == 'Lulus' ? 'selected' : '' ?>>Lulus</option>
                                            <option value="Lulus Tertunda" <?= $row['status_lulus'] == 'Lulus Tertunda' ? 'selected' : '' ?>>Lulus Tertunda</option>
                                            <option value="Tidak Lulus" <?= $row['status_lulus'] == 'Tidak Lulus' ? 'selected' : '' ?>>Tidak Lulus</option>
                                            <option value="Keluar" <?= $row['status_lulus'] == 'Keluar' ? 'selected' : '' ?>>Keluar</option>
                                            <option value="Mutasi" <?= $row['status_lulus'] == 'Mutasi' ? 'selected' : '' ?>>Mutasi</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" name="update_status" class="btn btn-primary fw-bold">Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php $modals .= ob_get_clean(); ?>

                    <?php endwhile; else: ?>
                    <tr><td colspan="11" class="text-center text-muted py-4">Tidak ada data siswa keluar atau mutasi ditemukan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $modals ?>

<?php include 'layouts/footer.php'; ?>
