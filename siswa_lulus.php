<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum']);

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
        
        header("Location: siswa_lulus.php?msg=deleted");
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
            
            header("Location: siswa_lulus.php?msg=deleted");
        } else {
            header("Location: siswa_lulus.php");
        }
    } else {
        header("Location: siswa_lulus.php");
    }
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Filter Kelas & Tahun Lulus
$filter_kelas = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$filter_tahun = isset($_GET['tahun_lulus']) ? $_GET['tahun_lulus'] : '';

$where = "WHERE s.status_lulus IN ('Lulus', 'Lulus Tertunda')";
if ($filter_kelas > 0) {
    $where .= " AND s.kelas_id = $filter_kelas";
}
if (!empty($filter_tahun)) {
    $where .= " AND s.tahun_lulus = '" . $koneksi->real_escape_string($filter_tahun) . "'";
}

$query = "
    SELECT s.*, k.nama_kelas, k.tingkat, j.nama_jurusan 
    FROM siswa s 
    LEFT JOIN kelas k ON s.kelas_id = k.id 
    LEFT JOIN jurusan j ON k.jurusan_id = j.id
    $where
    ORDER BY s.tahun_lulus DESC, k.tingkat ASC, k.nama_kelas ASC, s.nama ASC
";
$result = $koneksi->query($query);

$kelas_res = $koneksi->query("SELECT id, nama_kelas FROM kelas ORDER BY tingkat, nama_kelas");
$tahun_res = $koneksi->query("SELECT DISTINCT tahun_lulus FROM siswa WHERE status_lulus IN ('Lulus', 'Lulus Tertunda') AND tahun_lulus IS NOT NULL AND tahun_lulus != '' ORDER BY tahun_lulus DESC");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Daftar Siswa Sudah Lulus / Alumni</h3>
    <div>
        <form method="POST" id="form-bulk-delete" class="d-inline-block me-2" style="display: none;">
            <input type="hidden" name="ids" id="selected-ids">
            <button type="submit" name="bulk_delete" id="btn-bulk-delete" class="btn btn-danger fw-bold" onclick="return confirm('Hapus semua data siswa lulus yang dicentang?')">
                <i class="fas fa-trash me-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
            </button>
        </form>
        <a href="export_excel.php?type=siswa&status=lulus&kelas_id=<?= $filter_kelas ?>&tahun_lulus=<?= urlencode($filter_tahun) ?>" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <a href="siswa_lulus_cetak.php?kelas_id=<?= $filter_kelas ?>&tahun_lulus=<?= urlencode($filter_tahun) ?>" target="_blank" class="btn btn-warning text-dark fw-bold me-2">
            <i class="fas fa-print me-1"></i> Cetak Rekap Kelulusan
        </a>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Data siswa berhasil <?= $_GET['msg'] == 'deleted' ? 'dihapus' : ($_GET['msg'] == 'updated' ? 'diperbarui' : 'ditambahkan') ?>.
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
                <label class="me-2 fw-bold text-muted text-nowrap">Filter Tahun Lulus:</label>
                <select name="tahun_lulus" class="form-select w-auto" onchange="this.form.submit()">
                    <option value="">-- Semua Tahun --</option>
                    <?php while($t = $tahun_res->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($t['tahun_lulus']) ?>" <?= $filter_tahun == $t['tahun_lulus'] ? 'selected' : '' ?>><?= htmlspecialchars($t['tahun_lulus']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<div class="card card-custom">
    <div class="card-body-custom">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th width="3%" class="text-center no-sort"><input type="checkbox" id="check-all" class="form-check-input"></th>
                        <th width="5%">No</th>
                        <th width="8%">Foto</th>
                        <th width="15%" class="text-center">Aksi</th>
                        <th>NISN</th>
                        <th>Nama Lengkap</th>
                        <th>Kelas Terakhir</th>
                        <th>Tahun Lulus</th>
                        <th>Status</th>
                        <th>L/P</th>
                        <th>No HP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($result->num_rows > 0): $no = 1; while($row = $result->fetch_assoc()): ?>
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
                            <a href="siswa_profil.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-success text-white" title="Lihat Profil"><i class="fas fa-eye"></i> Profil</a>
                            <a href="siswa_form.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-info text-white" title="Edit Biodata"><i class="fas fa-edit"></i></a>
                            <a href="siswa_cetak.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-warning text-white" title="Cetak Biodata Rapor" target="_blank"><i class="fas fa-print"></i></a>
                            <a href="siswa_lulus.php?delete=<?= $row['id']; ?>" class="btn btn-sm btn-danger" title="Hapus" onclick="return confirm('Yakin ingin menghapus data siswa ini?');"><i class="fas fa-trash"></i></a>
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
                        <td class="fw-bold text-primary"><?= htmlspecialchars($row['tahun_lulus'] ?: '-'); ?></td>
                        <td>
                            <?php if ($row['status_lulus'] == 'Lulus'): ?>
                                <span class="badge bg-success px-3 py-2">Lulus</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark px-3 py-2">Lulus Tertunda</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($row['jenis_kelamin'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($row['no_hp'] ?? '-'); ?></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="11" class="text-center text-muted py-4">Belum ada data siswa lulus ditemukan</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
