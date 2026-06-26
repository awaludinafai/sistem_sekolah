<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru', 'siswa']);

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Ambil info guru jika role guru
$guru_id = 0;
if ($role == 'guru') {
    $stmt = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $g_res = $stmt->get_result()->fetch_assoc();
    $guru_id = $g_res ? $g_res['id'] : 0;
}

// Ambil info siswa jika role siswa
$siswa_kelas_id = 0;
if ($role == 'siswa') {
    $stmt = $koneksi->prepare("SELECT kelas_id FROM siswa WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $s_res = $stmt->get_result()->fetch_assoc();
    $siswa_kelas_id = $s_res ? $s_res['kelas_id'] : 0;
}

// Handle Upload RPP
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload'])) {
    if ($role != 'guru') {
        header("Location: rpp.php?msg=error_permission");
        exit;
    }
    
    $nama_dokumen = bersihkan_input($_POST['nama_dokumen']);
    $mapel_id = !empty($_POST['mapel_id']) ? (int)$_POST['mapel_id'] : NULL;
    $kelas_id = !empty($_POST['kelas_id']) ? (int)$_POST['kelas_id'] : NULL;
    $keterangan = bersihkan_input($_POST['keterangan']);
    $tanggal_upload = date('Y-m-d');
    
    // Upload File
    $file_name = null;
    if (isset($_FILES['file_rpp']) && $_FILES['file_rpp']['error'] == 0) {
        $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip', 'rar'];
        $ext = strtolower(pathinfo($_FILES['file_rpp']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $subfolder = date('Y/m');
            $upload_dir = 'uploads/rpp/' . $subfolder . '/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $clean_name = preg_replace("/[^a-zA-Z0-9]/", "", pathinfo($_FILES['file_rpp']['name'], PATHINFO_FILENAME));
            $filename = 'rpp_' . time() . '_' . uniqid() . '_' . $clean_name . '.' . $ext;
            $file_name = $subfolder . '/' . $filename;
            move_uploaded_file($_FILES['file_rpp']['tmp_name'], 'uploads/rpp/' . $file_name);
        } else {
            header("Location: rpp.php?msg=error_file_type");
            exit;
        }
    } else {
        header("Location: rpp.php?msg=error_no_file");
        exit;
    }
    
    if ($file_name) {
        $stmt_ins = $koneksi->prepare("INSERT INTO rpp (guru_id, nama_dokumen, mapel_id, kelas_id, file_rpp, tanggal_upload, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt_ins->bind_param("isiisss", $guru_id, $nama_dokumen, $mapel_id, $kelas_id, $file_name, $tanggal_upload, $keterangan);
        $stmt_ins->execute();
        header("Location: rpp.php?msg=added");
    } else {
        header("Location: rpp.php?msg=error_upload");
    }
    exit;
}

// Handle Edit RPP
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    if ($role != 'guru') {
        header("Location: rpp.php?msg=error_permission");
        exit;
    }
    
    $id = (int)$_POST['id'];
    $nama_dokumen = bersihkan_input($_POST['nama_dokumen']);
    $mapel_id = !empty($_POST['mapel_id']) ? (int)$_POST['mapel_id'] : NULL;
    $kelas_id = !empty($_POST['kelas_id']) ? (int)$_POST['kelas_id'] : NULL;
    $keterangan = bersihkan_input($_POST['keterangan']);
    
    // Cek kepemilikan RPP
    $stmt_cek = $koneksi->prepare("SELECT file_rpp, guru_id FROM rpp WHERE id = ?");
    $stmt_cek->bind_param("i", $id);
    $stmt_cek->execute();
    $rpp = $stmt_cek->get_result()->fetch_assoc();
    
    if (!$rpp || $rpp['guru_id'] != $guru_id) {
        header("Location: rpp.php?msg=error_permission");
        exit;
    }
    
    $file_name = $rpp['file_rpp'];
    // Upload File Baru jika ada
    if (isset($_FILES['file_rpp']) && $_FILES['file_rpp']['error'] == 0) {
        $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip', 'rar'];
        $ext = strtolower(pathinfo($_FILES['file_rpp']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $subfolder = date('Y/m');
            $upload_dir = 'uploads/rpp/' . $subfolder . '/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            // Hapus file lama
            $old_filepath = 'uploads/rpp/' . $rpp['file_rpp'];
            if (file_exists($old_filepath)) {
                @unlink($old_filepath);
            }
            
            $clean_name = preg_replace("/[^a-zA-Z0-9]/", "", pathinfo($_FILES['file_rpp']['name'], PATHINFO_FILENAME));
            $filename = 'rpp_' . time() . '_' . uniqid() . '_' . $clean_name . '.' . $ext;
            $file_name = $subfolder . '/' . $filename;
            move_uploaded_file($_FILES['file_rpp']['tmp_name'], 'uploads/rpp/' . $file_name);
        } else {
            header("Location: rpp.php?msg=error_file_type");
            exit;
        }
    }
    
    $stmt_upd = $koneksi->prepare("UPDATE rpp SET nama_dokumen = ?, mapel_id = ?, kelas_id = ?, file_rpp = ?, keterangan = ? WHERE id = ?");
    $stmt_upd->bind_param("siissi", $nama_dokumen, $mapel_id, $kelas_id, $file_name, $keterangan, $id);
    $stmt_upd->execute();
    header("Location: rpp.php?msg=updated");
    exit;
}

// Handle Delete RPP
if (isset($_GET['delete'])) {
    if ($role == 'siswa') {
        header("Location: rpp.php?msg=error_permission");
        exit;
    }
    
    $id = (int)$_GET['delete'];
    
    // Ambil info file RPP
    $stmt_cek = $koneksi->prepare("SELECT file_rpp, guru_id FROM rpp WHERE id = ?");
    $stmt_cek->bind_param("i", $id);
    $stmt_cek->execute();
    $rpp = $stmt_cek->get_result()->fetch_assoc();
    
    if ($rpp) {
        // Cek jika guru hanya bisa delete RPP miliknya sendiri
        if ($role == 'guru' && $rpp['guru_id'] != $guru_id) {
            header("Location: rpp.php?msg=error_permission");
            exit;
        }
        
        $filepath = 'uploads/rpp/' . $rpp['file_rpp'];
        if (file_exists($filepath)) {
            @unlink($filepath);
        }
        
        $koneksi->query("DELETE FROM rpp WHERE id = $id");
        header("Location: rpp.php?msg=deleted");
    } else {
        header("Location: rpp.php?msg=error_not_found");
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
            $check_res = $koneksi->query("SELECT id, file_rpp FROM rpp WHERE id IN ($ids_list) AND guru_id = $guru_id");
        } elseif ($role == 'siswa') {
            header("Location: rpp.php?msg=error_permission");
            exit;
        } else {
            $check_res = $koneksi->query("SELECT id, file_rpp FROM rpp WHERE id IN ($ids_list)");
        }
        
        $valid_ids = [];
        while ($row = $check_res->fetch_assoc()) {
            $valid_ids[] = $row['id'];
            if ($row['file_rpp'] && file_exists('uploads/rpp/' . $row['file_rpp'])) {
                @unlink('uploads/rpp/' . $row['file_rpp']);
            }
        }
        
        if (!empty($valid_ids)) {
            $valid_ids_list = implode(',', $valid_ids);
            $koneksi->query("DELETE FROM rpp WHERE id IN ($valid_ids_list)");
            header("Location: rpp.php?msg=deleted");
        } else {
            header("Location: rpp.php?msg=error_permission");
        }
    } else {
        header("Location: rpp.php");
    }
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Filter
$filter_guru = isset($_GET['filter_guru']) ? (int)$_GET['filter_guru'] : 0;
$filter_mapel = isset($_GET['filter_mapel']) ? (int)$_GET['filter_mapel'] : 0;
$filter_kelas = isset($_GET['filter_kelas']) ? (int)$_GET['filter_kelas'] : 0;

$where_clauses = [];
if ($role == 'guru') {
    $where_clauses[] = "r.guru_id = $guru_id";
} elseif ($role == 'siswa') {
    $where_clauses[] = "(r.kelas_id = $siswa_kelas_id OR r.kelas_id IS NULL OR r.kelas_id = 0)";
} else {
    if ($filter_guru > 0) $where_clauses[] = "r.guru_id = $filter_guru";
}

if ($role != 'siswa') {
    if ($filter_kelas > 0) $where_clauses[] = "r.kelas_id = $filter_kelas";
}
if ($filter_mapel > 0) $where_clauses[] = "r.mapel_id = $filter_mapel";

$where = "";
if (count($where_clauses) > 0) {
    $where = "WHERE " . implode(" AND ", $where_clauses);
}

// Fetch RPP list
$query = "
    SELECT r.*, g.nama as nama_guru, m.nama_mapel, k.nama_kelas
    FROM rpp r
    JOIN guru g ON r.guru_id = g.id
    LEFT JOIN mapel m ON r.mapel_id = m.id
    LEFT JOIN kelas k ON r.kelas_id = k.id
    $where
    ORDER BY r.created_at DESC
";
$result = $koneksi->query($query);

// Data master untuk filter & form
$gurus = [];
if ($role != 'guru' && $role != 'siswa') {
    $g_res = $koneksi->query("SELECT id, nama FROM guru ORDER BY nama ASC");
    while ($g = $g_res->fetch_assoc()) $gurus[] = $g;
}

$mapels = [];
if ($role == 'guru') {
    $m_res = $koneksi->query("SELECT id, nama_mapel FROM mapel WHERE guru_id = $guru_id ORDER BY nama_mapel ASC");
} elseif ($role == 'siswa') {
    $m_res = $koneksi->query("SELECT m.id, m.nama_mapel FROM mapel m JOIN mapel_kelas mk ON m.id = mk.mapel_id WHERE mk.kelas_id = $siswa_kelas_id ORDER BY m.nama_mapel ASC");
} else {
    $m_res = $koneksi->query("SELECT id, nama_mapel FROM mapel ORDER BY nama_mapel ASC");
}
while ($m = $m_res->fetch_assoc()) $mapels[] = $m;

$kelases = [];
if ($role != 'siswa') {
    $k_res = $koneksi->query("SELECT id, nama_kelas FROM kelas ORDER BY tingkat ASC, nama_kelas ASC");
    while ($k = $k_res->fetch_assoc()) $kelases[] = $k;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">RPP / Modul Ajar</h3>
    <div>
        <?php if ($role != 'siswa'): ?>
            <form method="POST" id="form-bulk-delete" class="d-inline-block me-2" style="display: none;">
                <input type="hidden" name="ids" id="selected-ids">
                <button type="submit" name="bulk_delete" id="btn-bulk-delete" class="btn btn-danger fw-bold" onclick="return confirm('Hapus semua dokumen RPP yang dicentang?')">
                    <i class="fas fa-trash me-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
                </button>
            </form>
        <?php endif; ?>
        <?php if ($role == 'guru'): ?>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
                <i class="fas fa-upload me-1"></i> Unggah Dokumen RPP
            </button>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-<?= strpos($_GET['msg'], 'error') !== false ? 'danger' : 'success' ?> alert-dismissible fade show">
        <?php 
            if ($_GET['msg'] == 'added') echo "RPP / Modul Ajar berhasil diunggah.";
            elseif ($_GET['msg'] == 'deleted') echo "Dokumen RPP berhasil dihapus.";
            elseif ($_GET['msg'] == 'updated') echo "RPP / Modul Ajar berhasil diperbarui.";
            elseif ($_GET['msg'] == 'error_file_type') echo "Tipe berkas tidak didukung! Gunakan format PDF, Word, Excel, PPT, atau ZIP/RAR.";
            elseif ($_GET['msg'] == 'error_no_file') echo "Silakan pilih berkas dokumen untuk diunggah.";
            elseif ($_GET['msg'] == 'error_permission') echo "Anda tidak memiliki wewenang untuk melakukan aksi ini.";
            elseif ($_GET['msg'] == 'error_not_found') echo "Dokumen tidak ditemukan.";
            else echo "Proses berhasil.";
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filter Panel -->
<?php if ($role != 'guru' && $role != 'siswa'): ?>
<div class="card card-custom mb-4 border-0 shadow-sm">
    <div class="card-body-custom py-3">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted small text-uppercase">Filter Guru</label>
                <select name="filter_guru" class="form-select select2-enable">
                    <option value="0">-- Semua Guru --</option>
                    <?php foreach ($gurus as $g): ?>
                        <option value="<?= $g['id'] ?>" <?= $filter_guru == $g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted small text-uppercase">Filter Mata Pelajaran</label>
                <select name="filter_mapel" class="form-select select2-enable">
                    <option value="0">-- Semua Mata Pelajaran --</option>
                    <?php foreach ($mapels as $m): ?>
                        <option value="<?= $m['id'] ?>" <?= $filter_mapel == $m['id'] ? 'selected' : '' ?>><?= htmlspecialchars($m['nama_mapel']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold text-muted small text-uppercase">Filter Kelas</label>
                <select name="filter_kelas" class="form-select select2-enable">
                    <option value="0">-- Semua Kelas --</option>
                    <?php foreach ($kelases as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= $filter_kelas == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kelas']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-secondary w-100"><i class="fas fa-filter me-1"></i> Saring Data</button>
            </div>
        </form>
    </div>
</div>
<?php elseif ($role == 'siswa'): ?>
<div class="card card-custom mb-4 border-0 shadow-sm">
    <div class="card-body-custom py-3">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-9">
                <label class="form-label fw-bold text-muted small text-uppercase">Filter Mata Pelajaran</label>
                <select name="filter_mapel" class="form-select select2-enable">
                    <option value="0">-- Semua Mata Pelajaran --</option>
                    <?php foreach ($mapels as $m): ?>
                        <option value="<?= $m['id'] ?>" <?= $filter_mapel == $m['id'] ? 'selected' : '' ?>><?= htmlspecialchars($m['nama_mapel']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-secondary w-100"><i class="fas fa-filter me-1"></i> Saring Data</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Tabel / Card Data RPP -->
<?php if ($role == 'siswa'): ?>
    <!-- CARD GRID LAYOUT FOR SISWA (Seperti materi_siswa.php) -->
    <div class="row">
        <?php if ($result && $result->num_rows > 0): while ($row = $result->fetch_assoc()): ?>
            <?php 
            $ext = strtolower(pathinfo($row['file_rpp'], PATHINFO_EXTENSION));
            ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100 border-0 shadow-sm user-card-custom" style="border-radius: 15px; transition: transform 0.2s;">
                    <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between align-items-start">
                        <div>
                            <span class="badge bg-primary mb-2 fw-normal" style="font-size: 0.75rem;"><?= htmlspecialchars($row['nama_mapel'] ?: '-') ?></span>
                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 0.95rem;"><?= htmlspecialchars($row['nama_dokumen']) ?></h6>
                        </div>
                        <?php if ($row['nama_kelas']): ?>
                            <span class="badge bg-info text-white" style="font-size: 0.75rem;"><?= htmlspecialchars($row['nama_kelas']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small mb-3">
                            <i class="far fa-calendar-alt me-1"></i> <?= date('d M Y', strtotime($row['tanggal_upload'])) ?> &nbsp;
                            <i class="fas fa-user-tie ms-2 me-1"></i> <?= htmlspecialchars($row['nama_guru']) ?>
                        </p>
                        <div class="bg-light p-3 rounded mb-3" style="font-size: 0.9rem; min-height: 80px;">
                            <?= nl2br(htmlspecialchars($row['keterangan'])) ?: '<span class="text-muted fst-italic">Tidak ada keterangan/catatan.</span>' ?>
                        </div>
                    </div>
                    <div class="card-footer bg-white border-0 pb-3 pt-0 text-center">
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-outline-info rounded-pill btn-preview" data-file="uploads/rpp/<?= htmlspecialchars($row['file_rpp']) ?>" data-ext="<?= $ext ?>" data-title="<?= htmlspecialchars($row['nama_dokumen']) ?>">
                                <i class="fas fa-eye me-2"></i> Pratinjau RPP
                            </button>
                            <a href="uploads/rpp/<?= htmlspecialchars($row['file_rpp']) ?>" target="_blank" class="btn btn-outline-primary rounded-pill">
                                <i class="fas fa-file-download me-2"></i> Unduh RPP
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; else: ?>
            <div class="col-12">
                <div class="alert alert-info text-center py-5 rounded-4 shadow-sm">
                    <i class="fas fa-folder-open text-primary mb-3" style="font-size: 3rem;"></i>
                    <h5>Belum ada dokumen RPP / Modul Ajar</h5>
                    <p class="text-muted">Guru belum mengunggah RPP / Modul Ajar untuk kelas Anda saat ini.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php else: ?>
    <!-- TABEL LAYOUT FOR NON-SISWA -->
    <div class="card card-custom">
        <div class="card-body-custom p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="3%" class="text-center no-sort"><input type="checkbox" id="check-all" class="form-check-input"></th>
                            <th width="5%" class="text-center">No</th>
                            <th>Nama Dokumen / RPP</th>
                            <?php if ($role != 'guru'): ?>
                                <th>Nama Guru</th>
                            <?php endif; ?>
                            <th>Mata Pelajaran</th>
                            <th width="10%">Kelas</th>
                            <th width="15%">Tanggal Upload</th>
                            <th>Keterangan</th>
                            <th width="12%" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $edit_modals = ''; if ($result && $result->num_rows > 0): $no = 1; while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td class="text-center">
                                <?php if ($role == 'admin' || ($role == 'guru' && $row['guru_id'] == $guru_id)): ?>
                                    <input type="checkbox" class="row-checkbox form-check-input" value="<?= $row['id']; ?>">
                                <?php else: ?>
                                    <input type="checkbox" class="form-check-input" disabled title="Tidak memiliki akses hapus">
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?= $no++; ?></td>
                            <td>
                                <strong class="text-primary"><?= htmlspecialchars($row['nama_dokumen']) ?></strong>
                            </td>
                            <?php if ($role != 'guru'): ?>
                                <td class="fw-semibold text-secondary"><?= htmlspecialchars($row['nama_guru']) ?></td>
                            <?php endif; ?>
                            <td><?= htmlspecialchars($row['nama_mapel'] ?: '-') ?></td>
                            <td>
                                <?php if ($row['nama_kelas']): ?>
                                    <span class="badge bg-info text-white"><?= htmlspecialchars($row['nama_kelas']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d M Y', strtotime($row['tanggal_upload'])) ?></td>
                            <td><small class="text-muted"><?= htmlspecialchars($row['keterangan'] ?: '-') ?></small></td>
                            <td class="text-center">
                                <?php 
                                $ext = strtolower(pathinfo($row['file_rpp'], PATHINFO_EXTENSION));
                                ?>
                                <div class="btn-group gap-1">
                                    <button type="button" class="btn btn-sm btn-info text-white btn-preview" data-file="uploads/rpp/<?= htmlspecialchars($row['file_rpp']) ?>" data-ext="<?= $ext ?>" data-title="<?= htmlspecialchars($row['nama_dokumen']) ?>" title="Preview Dokumen"><i class="fas fa-eye"></i></button>
                                    <a href="uploads/rpp/<?= htmlspecialchars($row['file_rpp']) ?>" target="_blank" class="btn btn-sm btn-success text-white" title="Unduh Berkas"><i class="fas fa-download"></i></a>
                                    <?php if ($role == 'guru' && $row['guru_id'] == $guru_id): ?>
                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>" title="Edit RPP"><i class="fas fa-edit"></i></button>
                                    <?php endif; ?>
                                    <?php if ($role == 'admin' || ($role == 'guru' && $row['guru_id'] == $guru_id)): ?>
                                        <a href="rpp.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus dokumen RPP ini?')" title="Hapus"><i class="fas fa-trash"></i></a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                        <?php if ($role == 'guru' && $row['guru_id'] == $guru_id): ?>
                            <?php ob_start(); ?>
                            <!-- Edit Modal -->
                            <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form class="modal-content" method="POST" enctype="multipart/form-data">
                                        <div class="modal-header bg-primary text-white">
                                            <h5 class="modal-title"><i class="fas fa-edit me-2"></i> Edit RPP / Modul Ajar</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-start">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Nama RPP / Modul Ajar *</label>
                                                <input type="text" name="nama_dokumen" class="form-control" required value="<?= htmlspecialchars($row['nama_dokumen']) ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Mata Pelajaran *</label>
                                                <select name="mapel_id" class="form-select" required>
                                                    <option value="">-- Pilih Mata Pelajaran --</option>
                                                    <?php foreach ($mapels as $m): ?>
                                                        <option value="<?= $m['id'] ?>" <?= $row['mapel_id'] == $m['id'] ? 'selected' : '' ?>><?= htmlspecialchars($m['nama_mapel']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Kelas *</label>
                                                <select name="kelas_id" class="form-select" required>
                                                    <option value="">-- Pilih Kelas --</option>
                                                    <?php foreach ($kelases as $k): ?>
                                                        <option value="<?= $k['id'] ?>" <?= $row['kelas_id'] == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kelas']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Pilih File Baru (Opsional)</label>
                                                <input type="file" name="file_rpp" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.rar">
                                                <div class="form-text text-muted">Biarkan kosong jika tidak ingin mengganti file.</div>
                                                <?php if ($row['file_rpp']): ?>
                                                    <div class="form-text text-success mt-1">
                                                        <i class="fas fa-check-circle"></i> File tersimpan: 
                                                        <a href="uploads/rpp/<?= htmlspecialchars($row['file_rpp']) ?>" target="_blank" class="fw-bold text-decoration-underline"><?= htmlspecialchars($row['file_rpp']) ?></a>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Keterangan Tambahan</label>
                                                <textarea name="keterangan" class="form-control" rows="3"><?= htmlspecialchars($row['keterangan'] ?? '') ?></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="edit" class="btn btn-primary fw-bold">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php $edit_modals .= ob_get_clean(); ?>
                        <?php endif; ?>
                        <?php endwhile; else: ?>
                        <tr><td colspan="<?= $role == 'guru' ? '8' : '9' ?>" class="text-center text-muted py-5">Belum ada dokumen RPP / Modul Ajar yang diunggah.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?= $edit_modals ?>
<?php endif; ?>

<style>
.user-card-custom:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
}
</style>

<!-- Upload Modal (Only for Guru) -->
<?php if ($role == 'guru'): ?>
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" enctype="multipart/form-data">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-upload me-2"></i> Unggah RPP / Modul Ajar</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-start">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nama RPP / Modul Ajar *</label>
                    <input type="text" name="nama_dokumen" class="form-control" required placeholder="Contoh: RPP Matematika Kelas 7 Ganjil">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Mata Pelajaran *</label>
                    <select name="mapel_id" class="form-select" required>
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        <?php foreach ($mapels as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nama_mapel']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Kelas *</label>
                    <select name="kelas_id" class="form-select" required>
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($kelases as $k): ?>
                            <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kelas']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Pilih File RPP *</label>
                    <input type="file" name="file_rpp" class="form-control" required accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.rar">
                    <div class="form-text">Format didukung: PDF, Word, Excel, PPT, ZIP, RAR. Maksimal 10MB.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Keterangan Tambahan</label>
                    <textarea name="keterangan" class="form-control" rows="3" placeholder="Deskripsi dokumen (opsional)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="upload" class="btn btn-primary fw-bold">Unggah Dokumen</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-labelledby="previewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="previewModalLabel">Preview Dokumen</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 position-relative">
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal" style="position: absolute; top: 15px; right: 25px; z-index: 1050; border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(0,0,0,0.3); border: 2px solid #fff;" title="Tutup Preview">
                    <i class="fas fa-times" style="font-size: 18px; color: #fff;"></i>
                </button>
                <div id="preview-container" style="height: 600px; width: 100%;">
                    <!-- Preview content goes here -->
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Gunakan event delegation agar tombol preview tetap berfungsi saat berganti halaman (pagination) atau difilter di DataTables
    document.addEventListener('click', function(event) {
        var button = event.target.closest('.btn-preview');
        if (button) {
            event.preventDefault();
            var file = button.getAttribute('data-file');
            var ext = button.getAttribute('data-ext');
            var title = button.getAttribute('data-title');
            
            document.getElementById('previewModalLabel').textContent = 'Preview: ' + title;
            
            var container = document.getElementById('preview-container');
            container.innerHTML = '';
            
            if (ext === 'pdf') {
                container.innerHTML = '<iframe src="' + file + '" style="width:100%; height:100%; border:none;"></iframe>';
            } else if (['jpg', 'jpeg', 'png', 'gif'].indexOf(ext) !== -1) {
                container.innerHTML = '<div class="d-flex justify-content-center align-items-center h-100 bg-light"><img src="' + file + '" style="max-width:100%; max-height:100%; object-fit:contain;" class="shadow rounded"></div>';
            } else {
                var icon = 'fa-file-alt';
                var colorClass = 'text-secondary';
                if (['doc', 'docx'].indexOf(ext) !== -1) {
                    icon = 'fa-file-word';
                    colorClass = 'text-primary';
                } else if (['xls', 'xlsx'].indexOf(ext) !== -1) {
                    icon = 'fa-file-excel';
                    colorClass = 'text-success';
                } else if (['ppt', 'pptx'].indexOf(ext) !== -1) {
                    icon = 'fa-file-powerpoint';
                    colorClass = 'text-warning';
                } else if (['zip', 'rar'].indexOf(ext) !== -1) {
                    icon = 'fa-file-archive';
                    colorClass = 'text-danger';
                }
                
                container.innerHTML = '<div class="d-flex flex-column justify-content-center align-items-center h-100 p-5 text-center">' +
                    '<i class="fas ' + icon + ' ' + colorClass + ' mb-3" style="font-size: 5rem;"></i>' +
                    '<h5 class="fw-bold">Pratinjau Langsung Tidak Didukung</h5>' +
                    '<p class="text-muted mx-auto" style="max-width: 400px;">Format berkas (.' + ext.toUpperCase() + ') tidak mendukung pratinjau langsung di browser. Silakan unduh dokumen untuk melihat isinya.</p>' +
                    '<a href="' + file + '" class="btn btn-success fw-bold px-4 py-2 mt-2" download><i class="fas fa-download me-1"></i> Unduh Berkas</a>' +
                    '</div>';
            }
            
            var myModal = new bootstrap.Modal(document.getElementById('previewModal'));
            myModal.show();
        }
    });
});
</script>

<?php include 'layouts/footer.php'; ?>
