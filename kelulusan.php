<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'waka', 'tendik']);

// Handle Delete Document
if (isset($_GET['delete_doc']) && isset($_GET['id'])) {
    $doc_field = bersihkan_input($_GET['delete_doc']);
    $siswa_id = (int)$_GET['id'];
    $kelas_id = (int)($_GET['kelas_id'] ?? 0);
    
    if (in_array($doc_field, ['doc_skl', 'doc_transkrip', 'doc_ijazah', 'doc_biodata'])) {
        // Fetch current filename
        $stmt = $koneksi->prepare("SELECT `$doc_field` FROM siswa WHERE id = ?");
        $stmt->bind_param("i", $siswa_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        if ($res && !empty($res[$doc_field])) {
            $filename = $res[$doc_field];
            $filepath = 'uploads/siswa/' . $filename;
            if (file_exists($filepath)) {
                unlink($filepath);
            }
            // Set field to NULL in DB
            $koneksi->query("UPDATE siswa SET `$doc_field` = NULL WHERE id = $siswa_id");
        }
        header("Location: kelulusan.php?msg=doc_deleted&kelas_id=$kelas_id");
        exit;
    }
}

// Handle Bulk Update Kelulusan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_lulus'])) {
    if (isset($_POST['siswa_id']) && is_array($_POST['siswa_id']) && isset($_POST['status_lulus_bulk'])) {
        $status_baru = bersihkan_input($_POST['status_lulus_bulk']);
        $ids = array_map('intval', $_POST['siswa_id']);
        
        if (!empty($ids) && in_array($status_baru, ['Belum Lulus', 'Lulus', 'Tidak Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi'])) {
            $id_str = implode(',', $ids);
            if ($status_baru == 'Lulus' || $status_baru == 'Lulus Tertunda') {
                $tahun_lulus_bulk = !empty($_POST['tahun_lulus_bulk']) ? bersihkan_input($_POST['tahun_lulus_bulk']) : $tahun_ajaran_aktif;
                $koneksi->query("UPDATE siswa SET status_lulus = '$status_baru', tahun_lulus = '$tahun_lulus_bulk' WHERE id IN ($id_str)");
            } else {
                $koneksi->query("UPDATE siswa SET status_lulus = '$status_baru', tahun_lulus = NULL WHERE id IN ($id_str)");
            }
            header("Location: kelulusan.php?msg=bulk_updated&kelas_id=" . ($_POST['kelas_id'] ?? 0));
            exit;
        }
    }
}

// Handle Single Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_single'])) {
    $id = (int)$_POST['id'];
    $status_baru = bersihkan_input($_POST['status_lulus']);
    $kelas_id = (int)($_POST['kelas_id'] ?? 0);
    
    $tahun_lulus = null;
    $doc_skl = null;
    $doc_transkrip = null;
    $doc_ijazah = null;
    $doc_biodata = null;
    
    if ($status_baru == 'Lulus' || $status_baru == 'Lulus Tertunda') {
        $tahun_lulus = !empty($_POST['tahun_lulus']) ? bersihkan_input($_POST['tahun_lulus']) : $tahun_ajaran_aktif;
        
        // Handle optional file uploads
        $upload_dir = 'uploads/siswa/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        // Get existing files to preserve if no new file is uploaded
        $stmt_exist = $koneksi->prepare("SELECT doc_skl, doc_transkrip, doc_ijazah, doc_biodata FROM siswa WHERE id = ?");
        $stmt_exist->bind_param("i", $id);
        $stmt_exist->execute();
        $exist_data = $stmt_exist->get_result()->fetch_assoc();
        $doc_skl = $exist_data['doc_skl'] ?? null;
        $doc_transkrip = $exist_data['doc_transkrip'] ?? null;
        $doc_ijazah = $exist_data['doc_ijazah'] ?? null;
        $doc_biodata = $exist_data['doc_biodata'] ?? null;
        
        $subfolder = date('Y/m');
        $upload_dir_sub = $upload_dir . $subfolder . '/';
        if (!is_dir($upload_dir_sub)) mkdir($upload_dir_sub, 0777, true);
        
        if (isset($_FILES['doc_skl']) && $_FILES['doc_skl']['error'] == 0) {
            $name = $subfolder . '/' . time() . '_skl_' . uniqid() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['doc_skl']['name']);
            if (move_uploaded_file($_FILES['doc_skl']['tmp_name'], $upload_dir . $name)) {
                if ($exist_data['doc_skl'] && file_exists($upload_dir . $exist_data['doc_skl'])) {
                    @unlink($upload_dir . $exist_data['doc_skl']);
                }
                $doc_skl = $name;
            }
        }
        
        if (isset($_FILES['doc_transkrip']) && $_FILES['doc_transkrip']['error'] == 0) {
            $name = $subfolder . '/' . time() . '_transkrip_' . uniqid() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['doc_transkrip']['name']);
            if (move_uploaded_file($_FILES['doc_transkrip']['tmp_name'], $upload_dir . $name)) {
                if ($exist_data['doc_transkrip'] && file_exists($upload_dir . $exist_data['doc_transkrip'])) {
                    @unlink($upload_dir . $exist_data['doc_transkrip']);
                }
                $doc_transkrip = $name;
            }
        }

        if (isset($_FILES['doc_ijazah']) && $_FILES['doc_ijazah']['error'] == 0) {
            $name = $subfolder . '/' . time() . '_ijazah_' . uniqid() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['doc_ijazah']['name']);
            if (move_uploaded_file($_FILES['doc_ijazah']['tmp_name'], $upload_dir . $name)) {
                if ($exist_data['doc_ijazah'] && file_exists($upload_dir . $exist_data['doc_ijazah'])) {
                    @unlink($upload_dir . $exist_data['doc_ijazah']);
                }
                $doc_ijazah = $name;
            }
        }

        if (isset($_FILES['doc_biodata']) && $_FILES['doc_biodata']['error'] == 0) {
            $name = $subfolder . '/' . time() . '_biodata_' . uniqid() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['doc_biodata']['name']);
            if (move_uploaded_file($_FILES['doc_biodata']['tmp_name'], $upload_dir . $name)) {
                if ($exist_data['doc_biodata'] && file_exists($upload_dir . $exist_data['doc_biodata'])) {
                    @unlink($upload_dir . $exist_data['doc_biodata']);
                }
                $doc_biodata = $name;
            }
        }
    } else {
        // Delete files if reverted back to Belum Lulus or Tidak Lulus
        $stmt_exist = $koneksi->prepare("SELECT doc_skl, doc_transkrip, doc_ijazah, doc_biodata FROM siswa WHERE id = ?");
        $stmt_exist->bind_param("i", $id);
        $stmt_exist->execute();
        $exist_data = $stmt_exist->get_result()->fetch_assoc();
        if (!empty($exist_data['doc_skl']) && file_exists('uploads/siswa/' . $exist_data['doc_skl'])) {
            @unlink('uploads/siswa/' . $exist_data['doc_skl']);
        }
        if (!empty($exist_data['doc_transkrip']) && file_exists('uploads/siswa/' . $exist_data['doc_transkrip'])) {
            @unlink('uploads/siswa/' . $exist_data['doc_transkrip']);
        }
        if (!empty($exist_data['doc_ijazah']) && file_exists('uploads/siswa/' . $exist_data['doc_ijazah'])) {
            @unlink('uploads/siswa/' . $exist_data['doc_ijazah']);
        }
        if (!empty($exist_data['doc_biodata']) && file_exists('uploads/siswa/' . $exist_data['doc_biodata'])) {
            @unlink('uploads/siswa/' . $exist_data['doc_biodata']);
        }
    }
    
    $stmt = $koneksi->prepare("UPDATE siswa SET status_lulus = ?, tahun_lulus = ?, doc_skl = ?, doc_transkrip = ?, doc_ijazah = ?, doc_biodata = ? WHERE id = ?");
    $stmt->bind_param("ssssssi", $status_baru, $tahun_lulus, $doc_skl, $doc_transkrip, $doc_ijazah, $doc_biodata, $id);
    $stmt->execute();
    header("Location: kelulusan.php?msg=updated&kelas_id=" . $kelas_id);
    exit;
}

// Ambil semua daftar tahun pelajaran dari database
$tahun_pelajaran_res = $koneksi->query("SELECT DISTINCT tahun_ajaran FROM tahun_pelajaran ORDER BY tahun_ajaran DESC");
$tahun_pelajaran_list = [];
while ($tp = $tahun_pelajaran_res->fetch_assoc()) {
    $tahun_pelajaran_list[] = $tp['tahun_ajaran'];
}
// Jika kosong, masukkan tahun ajaran aktif saat ini sebagai fallback
if (empty($tahun_pelajaran_list)) {
    $tahun_pelajaran_list[] = $tahun_ajaran_aktif;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Filter Kelas
$filter_kelas = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$where = $filter_kelas > 0 ? "WHERE s.kelas_id = $filter_kelas" : "";

$query = "
    SELECT s.*, k.nama_kelas, k.tingkat 
    FROM siswa s 
    LEFT JOIN kelas k ON s.kelas_id = k.id 
    $where
    ORDER BY k.tingkat ASC, k.nama_kelas ASC, s.nama ASC
";
$result = $koneksi->query($query);

$kelas_res = $koneksi->query("SELECT id, nama_kelas FROM kelas ORDER BY tingkat, nama_kelas");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Pengumuman Kelulusan</h3>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php 
            if ($_GET['msg'] == 'doc_deleted') {
                echo 'Dokumen berhasil dihapus.';
            } elseif ($_GET['msg'] == 'bulk_updated') {
                echo 'Status kelulusan beberapa siswa berhasil diperbarui.';
            } else {
                echo 'Data status kelulusan berhasil diperbarui.';
            }
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom mb-4">
    <div class="card-body-custom py-3">
        <form method="GET" class="d-flex align-items-center">
            <label class="me-2 fw-bold text-muted">Filter Kelas:</label>
            <select name="kelas_id" class="form-select w-auto me-2" onchange="this.form.submit()">
                <option value="0">-- Pilih Kelas (Disarankan Kelas Akhir) --</option>
                <?php while($k = $kelas_res->fetch_assoc()): ?>
                    <option value="<?= $k['id'] ?>" <?= $filter_kelas == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kelas']) ?></option>
                <?php endwhile; ?>
            </select>
        </form>
    </div>
</div>

<form method="POST" action="">
    <input type="hidden" name="kelas_id" value="<?= $filter_kelas ?>">
    <div class="card card-custom">
        <div class="card-body-custom">
            
            <?php if($filter_kelas > 0): ?>
            <div class="mb-3 d-flex align-items-center bg-light p-3 rounded flex-wrap gap-2">
                <label class="fw-bold me-2">Aksi Massal (Bulk Update):</label>
                <select name="status_lulus_bulk" class="form-select w-auto me-2">
                    <option value="Lulus">Lulus</option>
                    <option value="Lulus Tertunda">Lulus Tertunda</option>
                    <option value="Tidak Lulus">Tidak Lulus</option>
                    <option value="Belum Lulus">Belum Lulus</option>
                    <option value="Keluar">Keluar</option>
                    <option value="Mutasi">Mutasi</option>
                </select>
                <label class="fw-bold me-2 ms-2">Tahun Lulus:</label>
                <select name="tahun_lulus_bulk" class="form-select w-auto me-3" required>
                    <?php foreach ($tahun_pelajaran_list as $tp): ?>
                        <option value="<?= htmlspecialchars($tp) ?>" <?= $tahun_ajaran_aktif == $tp ? 'selected' : '' ?>><?= htmlspecialchars($tp) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" name="update_lulus" class="btn btn-warning fw-bold" onclick="return confirm('Yakin ingin merubah status kelulusan semua siswa yang dicentang?')">Update Terpilih</button>
            </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <?php if($filter_kelas > 0): ?>
                            <th width="5%" class="text-center">
                                <input class="form-check-input" type="checkbox" id="checkAll">
                            </th>
                            <?php endif; ?>
                            <th width="5%">No</th>
                            <th>NISN</th>
                            <th>Nama Lengkap</th>
                            <th>Kelas</th>
                            <th>Tahun Lulus</th>
                            <th>Berkas Kelulusan</th>
                            <th>Status Kelulusan</th>
                            <th width="15%" class="text-center">Aksi (Individu)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $modals = ''; if($result->num_rows > 0): $no = 1; while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <?php if($filter_kelas > 0): ?>
                            <td class="text-center">
                                <input class="form-check-input check-item" type="checkbox" name="siswa_id[]" value="<?= $row['id'] ?>">
                            </td>
                            <?php endif; ?>
                            <td><?= $no++; ?></td>
                            <td><?= htmlspecialchars($row['nisn'] ?: '-'); ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($row['nama']); ?></td>
                            <td>
                                <span class="badge bg-primary rounded-pill px-3 py-2">
                                    <?= htmlspecialchars($row['nama_kelas'] ?? 'Belum Diatur'); ?>
                                </span>
                            </td>
                            <td>
                                <span class="fw-medium text-secondary"><?= htmlspecialchars($row['tahun_lulus'] ?: '-'); ?></span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php if(!empty($row['doc_biodata'])): ?>
                                        <a href="uploads/siswa/<?= htmlspecialchars($row['doc_biodata']) ?>" target="_blank" class="badge bg-info text-white text-decoration-none" title="Lihat Biodata Manual">
                                            <i class="fas fa-user-circle"></i> Bio
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if(!empty($row['doc_skl'])): ?>
                                        <a href="uploads/siswa/<?= htmlspecialchars($row['doc_skl']) ?>" target="_blank" class="badge bg-primary text-white text-decoration-none" title="Lihat SKL">
                                            <i class="fas fa-certificate"></i> SKL
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if(!empty($row['doc_transkrip'])): ?>
                                        <a href="uploads/siswa/<?= htmlspecialchars($row['doc_transkrip']) ?>" target="_blank" class="badge bg-success text-white text-decoration-none" title="Lihat Transkrip Nilai Manual">
                                            <i class="fas fa-file-contract"></i> Nilai
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if(!empty($row['doc_ijazah'])): ?>
                                        <a href="uploads/siswa/<?= htmlspecialchars($row['doc_ijazah']) ?>" target="_blank" class="badge bg-warning text-dark text-decoration-none" title="Lihat Ijazah Resmi">
                                            <i class="fas fa-graduation-cap"></i> Ijazah
                                        </a>
                                    <?php endif; ?>

                                    <?php if(empty($row['doc_biodata']) && empty($row['doc_skl']) && empty($row['doc_transkrip']) && empty($row['doc_ijazah'])): ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php
                                    $st = $row['status_lulus'] ?? 'Belum Lulus';
                                    $b = 'bg-secondary';
                                    if($st == 'Lulus') $b = 'bg-success';
                                    if($st == 'Lulus Tertunda') $b = 'bg-warning text-dark';
                                    if($st == 'Tidak Lulus') $b = 'bg-danger';
                                ?>
                                <span class="badge <?= $b ?> fs-6"><?= $st ?></span>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>"><i class="fas fa-edit"></i> Edit Status</button>
                            </td>
                        </tr>

                        <!-- Edit Modal -->
                        <?php ob_start(); ?>
                        <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <form class="modal-content" method="POST" enctype="multipart/form-data">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Ubah Status Kelulusan</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body text-start">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <input type="hidden" name="kelas_id" value="<?= $filter_kelas ?>">
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Nama Siswa</label>
                                            <input type="text" class="form-control" value="<?= htmlspecialchars($row['nama']) ?>" readonly>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Status Kelulusan *</label>
                                            <select name="status_lulus" class="form-select" required>
                                                <option value="Belum Lulus" <?= $st == 'Belum Lulus' ? 'selected' : '' ?>>Belum Lulus</option>
                                                <option value="Lulus" <?= $st == 'Lulus' ? 'selected' : '' ?>>Lulus</option>
                                                <option value="Lulus Tertunda" <?= $st == 'Lulus Tertunda' ? 'selected' : '' ?>>Lulus Tertunda</option>
                                                <option value="Tidak Lulus" <?= $st == 'Tidak Lulus' ? 'selected' : '' ?>>Tidak Lulus</option>
                                                <option value="Keluar" <?= $st == 'Keluar' ? 'selected' : '' ?>>Keluar</option>
                                                <option value="Mutasi" <?= $st == 'Mutasi' ? 'selected' : '' ?>>Mutasi</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Tahun Kelulusan</label>
                                            <select name="tahun_lulus" class="form-select" required>
                                                <?php foreach ($tahun_pelajaran_list as $tp): ?>
                                                    <option value="<?= htmlspecialchars($tp) ?>" <?= ($row['tahun_lulus'] ?: $tahun_ajaran_aktif) == $tp ? 'selected' : '' ?>><?= htmlspecialchars($tp) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="form-text">Tahun kelulusan di atas akan disimpan jika status diset menjadi 'Lulus' atau 'Lulus Tertunda'.</div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold text-primary">Upload SKL (Surat Keterangan Lulus) - Opsional</label>
                                            <input type="file" name="doc_skl" class="form-control" accept="image/*,.pdf">
                                            <?php if(!empty($row['doc_skl'])): ?>
                                                <div class="form-text text-success d-flex align-items-center justify-content-between mt-1">
                                                    <div>
                                                        <i class="fas fa-check-circle"></i> File SKL tersimpan: 
                                                        <a href="uploads/siswa/<?= htmlspecialchars($row['doc_skl']) ?>" target="_blank" class="fw-bold text-decoration-underline"><?= htmlspecialchars($row['doc_skl']) ?></a>
                                                    </div>
                                                    <a href="kelulusan.php?delete_doc=doc_skl&id=<?= $row['id'] ?>&kelas_id=<?= $filter_kelas ?>" class="text-danger btn btn-sm btn-outline-danger py-0 px-1 ms-2" onclick="return confirm('Hapus dokumen SKL ini?')" title="Hapus Dokumen"><i class="fas fa-trash-alt"></i> Hapus</a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold text-primary">Upload Transkrip Nilai - Opsional</label>
                                            <input type="file" name="doc_transkrip" class="form-control" accept="image/*,.pdf">
                                            <?php if(!empty($row['doc_transkrip'])): ?>
                                                <div class="form-text text-success d-flex align-items-center justify-content-between mt-1">
                                                    <div>
                                                        <i class="fas fa-check-circle"></i> File Transkrip tersimpan: 
                                                        <a href="uploads/siswa/<?= htmlspecialchars($row['doc_transkrip']) ?>" target="_blank" class="fw-bold text-decoration-underline"><?= htmlspecialchars($row['doc_transkrip']) ?></a>
                                                    </div>
                                                    <a href="kelulusan.php?delete_doc=doc_transkrip&id=<?= $row['id'] ?>&kelas_id=<?= $filter_kelas ?>" class="text-danger btn btn-sm btn-outline-danger py-0 px-1 ms-2" onclick="return confirm('Hapus dokumen Transkrip Nilai ini?')" title="Hapus Dokumen"><i class="fas fa-trash-alt"></i> Hapus</a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold text-primary">Upload Ijazah Resmi - Opsional</label>
                                            <input type="file" name="doc_ijazah" class="form-control" accept="image/*,.pdf">
                                            <?php if(!empty($row['doc_ijazah'])): ?>
                                                <div class="form-text text-success d-flex align-items-center justify-content-between mt-1">
                                                    <div>
                                                        <i class="fas fa-check-circle"></i> File Ijazah tersimpan: 
                                                        <a href="uploads/siswa/<?= htmlspecialchars($row['doc_ijazah']) ?>" target="_blank" class="fw-bold text-decoration-underline"><?= htmlspecialchars($row['doc_ijazah']) ?></a>
                                                    </div>
                                                    <a href="kelulusan.php?delete_doc=doc_ijazah&id=<?= $row['id'] ?>&kelas_id=<?= $filter_kelas ?>" class="text-danger btn btn-sm btn-outline-danger py-0 px-1 ms-2" onclick="return confirm('Hapus dokumen Ijazah ini?')" title="Hapus Dokumen"><i class="fas fa-trash-alt"></i> Hapus</a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold text-primary">Upload Biodata Siswa - Opsional</label>
                                            <input type="file" name="doc_biodata" class="form-control" accept="image/*,.pdf">
                                            <?php if(!empty($row['doc_biodata'])): ?>
                                                <div class="form-text text-success d-flex align-items-center justify-content-between mt-1">
                                                    <div>
                                                        <i class="fas fa-check-circle"></i> File Biodata tersimpan: 
                                                        <a href="uploads/siswa/<?= htmlspecialchars($row['doc_biodata']) ?>" target="_blank" class="fw-bold text-decoration-underline"><?= htmlspecialchars($row['doc_biodata']) ?></a>
                                                    </div>
                                                    <a href="kelulusan.php?delete_doc=doc_biodata&id=<?= $row['id'] ?>&kelas_id=<?= $filter_kelas ?>" class="text-danger btn btn-sm btn-outline-danger py-0 px-1 ms-2" onclick="return confirm('Hapus dokumen Biodata ini?')" title="Hapus Dokumen"><i class="fas fa-trash-alt"></i> Hapus</a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="update_single" class="btn btn-primary">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <?php $modals .= ob_get_clean(); ?>

                        <?php endwhile; else: ?>
                        <tr><td colspan="<?= $filter_kelas > 0 ? 9 : 8 ?>" class="text-center text-muted py-4">Belum ada data siswa ditemukan</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</form>

<?= $modals ?>

<script>
document.getElementById('checkAll')?.addEventListener('change', function() {
    var checkboxes = document.querySelectorAll('.check-item');
    for (var checkbox of checkboxes) {
        checkbox.checked = this.checked;
    }
});
</script>

<?php include 'layouts/footer.php'; ?>
