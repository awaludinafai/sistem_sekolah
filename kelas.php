<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum']);

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $nama_kelas = bersihkan_input($_POST['nama_kelas']);
        $tingkat = (int)$_POST['tingkat'];
        $wali_kelas_id = !empty($_POST['wali_kelas_id']) ? (int)$_POST['wali_kelas_id'] : NULL;
        $jurusan_id = !empty($_POST['jurusan_id']) ? (int)$_POST['jurusan_id'] : NULL;
        
        $stmt = $koneksi->prepare("INSERT INTO kelas (nama_kelas, tingkat, wali_kelas_id, jurusan_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siii", $nama_kelas, $tingkat, $wali_kelas_id, $jurusan_id);
        $stmt->execute();
        header("Location: kelas.php?msg=added");
        exit;
    } elseif (isset($_POST['edit'])) {
        $id = (int)$_POST['id'];
        $nama_kelas = bersihkan_input($_POST['nama_kelas']);
        $tingkat = (int)$_POST['tingkat'];
        $wali_kelas_id = !empty($_POST['wali_kelas_id']) ? (int)$_POST['wali_kelas_id'] : NULL;
        $jurusan_id = !empty($_POST['jurusan_id']) ? (int)$_POST['jurusan_id'] : NULL;
        
        $stmt = $koneksi->prepare("UPDATE kelas SET nama_kelas=?, tingkat=?, wali_kelas_id=?, jurusan_id=? WHERE id=?");
        $stmt->bind_param("siiii", $nama_kelas, $tingkat, $wali_kelas_id, $jurusan_id, $id);
        $stmt->execute();
        header("Location: kelas.php?msg=updated");
        exit;
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $koneksi->query("DELETE FROM kelas WHERE id = $id");
    header("Location: kelas.php?msg=deleted");
    exit;
}

// Handle Bulk Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_delete'])) {
    if (!empty($_POST['ids'])) {
        $ids_array = array_map('intval', explode(',', $_POST['ids']));
        $ids_list = implode(',', $ids_array);
        $koneksi->query("DELETE FROM kelas WHERE id IN ($ids_list)");
        header("Location: kelas.php?msg=deleted");
    } else {
        header("Location: kelas.php");
    }
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Ambil data guru untuk dropdown wali kelas
$guru_result = $koneksi->query("SELECT id, nama FROM guru ORDER BY nama ASC");
$gurus = [];
while ($g = $guru_result->fetch_assoc()) {
    $gurus[] = $g;
}

// Ambil data jurusan
$jurusan_result = $koneksi->query("SELECT id, nama_jurusan FROM jurusan ORDER BY nama_jurusan ASC");
$jurusans = [];
while ($j = $jurusan_result->fetch_assoc()) {
    $jurusans[] = $j;
}

// Ambil data kelas
$query = "SELECT k.*, g.nama as wali_kelas, j.nama_jurusan FROM kelas k LEFT JOIN guru g ON k.wali_kelas_id = g.id LEFT JOIN jurusan j ON k.jurusan_id = j.id ORDER BY k.tingkat ASC, k.nama_kelas ASC";
$result = $koneksi->query($query);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Data Ruangan Kelas</h3>
    <div>
        <form method="POST" id="form-bulk-delete" class="d-inline-block me-2" style="display: none;">
            <input type="hidden" name="ids" id="selected-ids">
            <button type="submit" name="bulk_delete" id="btn-bulk-delete" class="btn btn-danger fw-bold" onclick="return confirm('Hapus semua data kelas yang dicentang?')">
                <i class="fas fa-trash me-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
            </button>
        </form>
        <a href="export_excel.php?type=kelas" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <a href="cetak_semua.php?type=kelas" target="_blank" class="btn btn-warning text-dark fw-bold me-2">
            <i class="fas fa-print me-1"></i> Cetak Semua
        </a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fas fa-plus-circle me-1"></i> Tambah Kelas
        </button>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Data kelas berhasil <?= $_GET['msg'] == 'added' ? 'ditambahkan' : ($_GET['msg'] == 'updated' ? 'diperbarui' : 'dihapus') ?>.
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
                        <th width="5%">No</th>
                        <th>Tingkat</th>
                        <th>Nama Kelas</th>
                        <th>Jurusan</th>
                        <th>Wali Kelas</th>
                        <th width="15%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $modals = ''; 
                    if($result->num_rows > 0): 
                        $no = 1; 
                        while($row = $result->fetch_assoc()): 
                            // Query daftar siswa terdaftar di kelas ini
                            $s_stmt = $koneksi->prepare("SELECT id, nisn, nis, nama, jenis_kelamin FROM siswa WHERE kelas_id = ? AND status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi') ORDER BY nama ASC");
                            $s_stmt->bind_param("i", $row['id']);
                            $s_stmt->execute();
                            $s_res = $s_stmt->get_result();
                            $siswa_kelas = [];
                            while ($sk = $s_res->fetch_assoc()) {
                                $siswa_kelas[] = $sk;
                            }
                    ?>
                    <tr>
                        <td class="text-center"><input type="checkbox" class="row-checkbox form-check-input" value="<?= $row['id']; ?>"></td>
                        <td><?= $no++; ?></td>
                        <td><span class="badge bg-info text-dark fs-6"><?= $row['tingkat']; ?></span></td>
                        <td class="fw-bold text-primary"><?= htmlspecialchars($row['nama_kelas']); ?></td>
                        <td><?= htmlspecialchars($row['nama_jurusan'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($row['wali_kelas'] ?? 'Belum Diatur'); ?></td>
                        <td>
                            <button class="btn btn-sm btn-primary text-white" data-bs-toggle="modal" data-bs-target="#siswaModal<?= $row['id'] ?>" title="Lihat Siswa"><i class="fas fa-users"></i></button>
                            <button class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>" title="Edit Kelas"><i class="fas fa-edit"></i></button>
                            <a href="kelas.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yapus kelas ini?')" title="Hapus Kelas"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>

                    <!-- Modals -->
                    <?php ob_start(); ?>
                    
                    <!-- Siswa Modal -->
                    <div class="modal fade" id="siswaModal<?= $row['id'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header bg-primary text-white">
                                    <h5 class="modal-title"><i class="fas fa-users me-2"></i>Daftar Siswa - <?= htmlspecialchars($row['nama_kelas']) ?></h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body p-0">
                                    <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-secondary">Total Terdaftar: <?= count($siswa_kelas) ?> Siswa Aktif</span>
                                        <a href="siswa.php?kelas_id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-external-link-alt me-1"></i> Kelola di Menu Siswa</a>
                                    </div>
                                    <div class="table-responsive" style="max-height: 400px;">
                                        <table class="table table-hover table-striped align-middle mb-0">
                                            <thead class="table-light sticky-top">
                                                <tr>
                                                    <th width="8%" class="text-center">No</th>
                                                    <th width="25%">NISN / NIS</th>
                                                    <th>Nama Lengkap</th>
                                                    <th width="12%" class="text-center">L/P</th>
                                                    <th width="15%" class="text-center">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if(count($siswa_kelas) > 0): $s_no = 1; foreach($siswa_kelas as $sk): ?>
                                                <tr>
                                                    <td class="text-center"><?= $s_no++ ?></td>
                                                    <td>
                                                        <?= htmlspecialchars($sk['nisn'] ?: '-') ?>
                                                        <?= !empty($sk['nis']) ? '<br><small class="text-muted">NIS: '.htmlspecialchars($sk['nis']).'</small>' : '' ?>
                                                    </td>
                                                    <td class="fw-bold text-dark"><?= htmlspecialchars($sk['nama']) ?></td>
                                                    <td class="text-center"><?= htmlspecialchars($sk['jenis_kelamin'] == 'Laki-laki' ? 'L' : 'P') ?></td>
                                                    <td class="text-center">
                                                        <a href="siswa_profil.php?id=<?= $sk['id'] ?>" class="btn btn-xs btn-success text-white py-1 px-2" style="font-size: 11px;"><i class="fas fa-eye me-1"></i> Profil</a>
                                                    </td>
                                                </tr>
                                                <?php endforeach; else: ?>
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted py-4">Belum ada siswa aktif terdaftar di kelas ini.</td>
                                                </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Edit Modal -->
                    <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <form class="modal-content" method="POST">
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit Kelas</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <div class="mb-3">
                                        <label class="form-label">Tingkat Kelas (1-12) *</label>
                                        <input type="number" name="tingkat" class="form-control" min="1" max="12" required value="<?= $row['tingkat'] ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Nama Kelas *</label>
                                        <input type="text" name="nama_kelas" class="form-control" required value="<?= htmlspecialchars($row['nama_kelas']) ?>" placeholder="Contoh: X IPA 1">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Program Keahlian / Jurusan</label>
                                        <select name="jurusan_id" class="form-select">
                                            <option value="">-- Tidak Ada / Umum --</option>
                                            <?php foreach($jurusans as $jur): ?>
                                                <option value="<?= $jur['id'] ?>" <?= (isset($row['jurusan_id']) && $row['jurusan_id'] == $jur['id']) ? 'selected' : '' ?>><?= htmlspecialchars($jur['nama_jurusan']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Wali Kelas</label>
                                        <select name="wali_kelas_id" class="form-select">
                                            <option value="">-- Pilih Wali Kelas --</option>
                                            <?php foreach($gurus as $g): ?>
                                                <option value="<?= $g['id'] ?>" <?= $row['wali_kelas_id'] == $g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['nama']) ?></option>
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
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data kelas</td></tr>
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
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Tambah Kelas Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Tingkat Kelas (1-12) *</label>
                    <input type="number" name="tingkat" class="form-control" min="1" max="12" required placeholder="Contoh: 10">
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Kelas *</label>
                    <input type="text" name="nama_kelas" class="form-control" required placeholder="Contoh: X IPA 1">
                </div>
                <div class="mb-3">
                    <label class="form-label">Program Keahlian / Jurusan</label>
                    <select name="jurusan_id" class="form-select">
                        <option value="">-- Tidak Ada / Umum --</option>
                        <?php foreach($jurusans as $jur): ?>
                            <option value="<?= $jur['id'] ?>"><?= htmlspecialchars($jur['nama_jurusan']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Wali Kelas</label>
                    <select name="wali_kelas_id" class="form-select">
                        <option value="">-- Pilih Wali Kelas --</option>
                        <?php foreach($gurus as $g): ?>
                            <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="add" class="btn btn-primary">Simpan Kelas</button>
            </div>
        </form>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
