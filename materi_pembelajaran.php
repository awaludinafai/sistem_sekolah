<?php
require_once 'koneksi.php';
cek_akses(['guru', 'admin', 'kurikulum']);

// Ambil ID Guru
$guru_id = null;
if ($_SESSION['role'] == 'guru') {
    $stmt = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $guru_id = $res ? $res['id'] : 0;
}

// Proses Tambah / Edit / Hapus
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $mapel_kelas = explode('_', $_POST['mapel_kelas']); // format: mapelId_kelasId_guruId
        $mapel_id = (int)$mapel_kelas[0];
        $kelas_id = (int)$mapel_kelas[1];
        
        // Ambil guru_id dari jadwal (jika ada) atau gunakan guru_id login
        $jadwal_guru_id = isset($mapel_kelas[2]) ? (int)$mapel_kelas[2] : 0;
        $final_guru_id = ($guru_id > 0) ? $guru_id : $jadwal_guru_id;

        $tipe = !empty($_POST['tipe']) ? bersihkan_input($_POST['tipe']) : 'Materi';
        $pertemuan_ke = (int)$_POST['pertemuan_ke'];
        $judul = bersihkan_input($_POST['judul']);
        $ringkasan = bersihkan_input($_POST['ringkasan']);
        $tanggal = bersihkan_input($_POST['tanggal']);
        
        $file_name = null;
        if (!empty($_FILES['file_materi']['name'])) {
            $ext = pathinfo($_FILES['file_materi']['name'], PATHINFO_EXTENSION);
            $subfolder = date('Y/m');
            $upload_dir = "uploads/materi/" . $subfolder . "/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $filename = "materi_" . time() . "_" . uniqid() . "." . $ext;
            $file_name = $subfolder . "/" . $filename;
            move_uploaded_file($_FILES['file_materi']['tmp_name'], "uploads/materi/" . $file_name);
        }
        
        $stmt = $koneksi->prepare("INSERT INTO materi_pembelajaran (guru_id, mapel_id, kelas_id, tipe, pertemuan_ke, judul, ringkasan, file_materi, tanggal) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiisssss", $final_guru_id, $mapel_id, $kelas_id, $tipe, $pertemuan_ke, $judul, $ringkasan, $file_name, $tanggal);
        $stmt->execute();
        header("Location: materi_pembelajaran.php?msg=added");
        exit;
    } elseif (isset($_POST['edit'])) {
        $id = (int)$_POST['id'];
        $tipe = !empty($_POST['tipe']) ? bersihkan_input($_POST['tipe']) : 'Materi';
        $pertemuan_ke = (int)$_POST['pertemuan_ke'];
        $judul = bersihkan_input($_POST['judul']);
        $ringkasan = bersihkan_input($_POST['ringkasan']);
        $tanggal = bersihkan_input($_POST['tanggal']);
        
        $file_name = $_POST['old_file'];
        if (!empty($_FILES['file_materi']['name'])) {
            if ($file_name && file_exists("uploads/materi/" . $file_name)) {
                @unlink("uploads/materi/" . $file_name);
            }
            $ext = pathinfo($_FILES['file_materi']['name'], PATHINFO_EXTENSION);
            $subfolder = date('Y/m');
            $upload_dir = "uploads/materi/" . $subfolder . "/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $filename = "materi_" . time() . "_" . uniqid() . "." . $ext;
            $file_name = $subfolder . "/" . $filename;
            move_uploaded_file($_FILES['file_materi']['tmp_name'], "uploads/materi/" . $file_name);
        }
        
        $stmt = $koneksi->prepare("UPDATE materi_pembelajaran SET tipe=?, pertemuan_ke=?, judul=?, ringkasan=?, file_materi=?, tanggal=? WHERE id=?");
        $stmt->bind_param("sissssi", $tipe, $pertemuan_ke, $judul, $ringkasan, $file_name, $tanggal, $id);
        $stmt->execute();
        header("Location: materi_pembelajaran.php?msg=updated");
        exit;
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Cek file
    $stmt = $koneksi->prepare("SELECT file_materi, guru_id FROM materi_pembelajaran WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    
    if ($res) {
        if ($guru_id > 0 && $res['guru_id'] != $guru_id) {
            header("Location: materi_pembelajaran.php?msg=error_permission");
            exit;
        }
        
        if ($res['file_materi'] && file_exists("uploads/materi/" . $res['file_materi'])) {
            @unlink("uploads/materi/" . $res['file_materi']);
        }
        
        $koneksi->query("DELETE FROM materi_pembelajaran WHERE id=$id");
        header("Location: materi_pembelajaran.php?msg=deleted");
    } else {
        header("Location: materi_pembelajaran.php");
    }
    exit;
}

// Handle Bulk Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_delete'])) {
    if (!empty($_POST['ids'])) {
        $ids_array = array_map('intval', explode(',', $_POST['ids']));
        $ids_list = implode(',', $ids_array);
        
        // Fetch files to unlink and check permissions if guru
        if ($guru_id > 0) {
            $check_res = $koneksi->query("SELECT id, file_materi FROM materi_pembelajaran WHERE id IN ($ids_list) AND guru_id = $guru_id");
        } else {
            $check_res = $koneksi->query("SELECT id, file_materi FROM materi_pembelajaran WHERE id IN ($ids_list)");
        }
        
        $valid_ids = [];
        while ($row = $check_res->fetch_assoc()) {
            $valid_ids[] = $row['id'];
            if ($row['file_materi'] && file_exists('uploads/materi/' . $row['file_materi'])) {
                @unlink('uploads/materi/' . $row['file_materi']);
            }
        }
        
        if (!empty($valid_ids)) {
            $valid_ids_list = implode(',', $valid_ids);
            $koneksi->query("DELETE FROM materi_pembelajaran WHERE id IN ($valid_ids_list)");
            header("Location: materi_pembelajaran.php?msg=deleted");
        } else {
            header("Location: materi_pembelajaran.php?msg=error_permission");
        }
    } else {
        header("Location: materi_pembelajaran.php");
    }
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

if (!$guru_id && $_SESSION['role'] == 'guru') {
    echo "<div class='alert alert-danger m-4'>Error: Akun Anda belum tertaut dengan data Guru. Hubungi Admin.</div>";
    include 'layouts/footer.php';
    exit;
}

$where_guru = $guru_id > 0 ? "WHERE j.guru_id = $guru_id" : "";
$jadwal_q = "SELECT DISTINCT j.mapel_id, j.kelas_id, j.guru_id, m.nama_mapel, k.nama_kelas, k.tingkat, jur.nama_jurusan 
             FROM jadwal j 
             JOIN mapel m ON j.mapel_id = m.id 
             JOIN kelas k ON j.kelas_id = k.id 
             LEFT JOIN jurusan jur ON k.jurusan_id = jur.id
             $where_guru";
$jadwal_res = $koneksi->query($jadwal_q);
$mengajar = [];
while($j = $jadwal_res->fetch_assoc()) $mengajar[] = $j;

// Filter Kelas
$filter_kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$where_materi = $guru_id > 0 ? "WHERE mp.guru_id = $guru_id" : "WHERE 1=1";
if ($filter_kelas_id > 0) {
    $where_materi .= " AND mp.kelas_id = $filter_kelas_id";
}

// Ambil daftar materi
$materi_q = "SELECT mp.*, m.nama_mapel, k.nama_kelas, jur.nama_jurusan 
             FROM materi_pembelajaran mp 
             JOIN mapel m ON mp.mapel_id = m.id 
             JOIN kelas k ON mp.kelas_id = k.id 
             LEFT JOIN jurusan jur ON k.jurusan_id = jur.id
             $where_materi 
             ORDER BY mp.tanggal DESC, mp.pertemuan_ke DESC";
$materi_res = $koneksi->query($materi_q);

// Ambil data untuk filter dropdown
$filter_kelas_q = "SELECT DISTINCT k.id, k.nama_kelas, jur.nama_jurusan FROM materi_pembelajaran mp JOIN kelas k ON mp.kelas_id = k.id LEFT JOIN jurusan jur ON k.jurusan_id = jur.id " . ($guru_id > 0 ? "WHERE mp.guru_id = $guru_id" : "") . " ORDER BY k.tingkat ASC, k.nama_kelas ASC";
$filter_kelas_res = $koneksi->query($filter_kelas_q);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Materi Pembelajaran & Kegiatan</h3>
    <div>
        <form method="POST" id="form-bulk-delete" class="d-inline-block me-2" style="display: none;">
            <input type="hidden" name="ids" id="selected-ids">
            <button type="submit" name="bulk_delete" id="btn-bulk-delete" class="btn btn-danger fw-bold" onclick="return confirm('Hapus semua materi pembelajaran yang dicentang?')">
                <i class="fas fa-trash me-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
            </button>
        </form>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fas fa-plus-circle me-1"></i> Tambah Materi
        </button>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Data materi berhasil <?= $_GET['msg'] == 'added' ? 'ditambahkan' : ($_GET['msg'] == 'updated' ? 'diperbarui' : 'dihapus') ?>.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-header-custom d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-list me-2"></i> Daftar Materi</h5>
        <form method="GET" class="d-flex align-items-center">
            <select name="kelas_id" class="form-select form-select-sm me-2" onchange="this.form.submit()">
                <option value="">-- Filter Berdasarkan Kelas --</option>
                <?php while($fk = $filter_kelas_res->fetch_assoc()): ?>
                    <option value="<?= $fk['id'] ?>" <?= $filter_kelas_id == $fk['id'] ? 'selected' : '' ?>>
                        Kelas <?= htmlspecialchars($fk['nama_kelas']) ?> <?= !empty($fk['nama_jurusan']) ? '('.htmlspecialchars($fk['nama_jurusan']).')' : '' ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <?php if($filter_kelas_id > 0): ?>
                <a href="materi_pembelajaran.php" class="btn btn-sm btn-outline-danger text-nowrap"><i class="fas fa-times"></i> Reset</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="3%" class="text-center no-sort"><input type="checkbox" id="check-all" class="form-check-input"></th>
                        <th width="5%" class="text-center">No</th>
                        <th>Tanggal</th>
                        <th>Kelas & Mapel</th>
                        <th width="8%" class="text-center">Tipe</th>
                        <th>Pertemuan</th>
                        <th>Judul Materi / Tugas</th>
                        <th width="15%" class="text-center">Lampiran</th>
                        <th width="10%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $modals = ''; if($materi_res->num_rows > 0): $no = 1; while($row = $materi_res->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center">
                            <input type="checkbox" class="row-checkbox form-check-input" value="<?= $row['id']; ?>">
                        </td>
                        <td class="text-center"><?= $no++; ?></td>
                        <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                        <td>
                            <div class="fw-bold"><?= htmlspecialchars($row['nama_kelas']) ?> <?= !empty($row['nama_jurusan']) ? '<small class="text-secondary">('.htmlspecialchars($row['nama_jurusan']).')</small>' : '' ?></div>
                            <small class="text-muted"><?= htmlspecialchars($row['nama_mapel']) ?></small>
                        </td>
                        <td class="text-center">
                            <span class="badge <?= $row['tipe'] == 'Tugas' ? 'bg-warning text-dark' : 'bg-success text-white' ?>">
                                <?= htmlspecialchars($row['tipe']) ?>
                            </span>
                        </td>
                        <td class="text-center"><span class="badge bg-info text-dark">Ke-<?= $row['pertemuan_ke'] ?></span></td>
                        <td>
                            <div class="fw-bold text-primary"><?= htmlspecialchars($row['judul']) ?></div>
                            <small class="text-muted text-truncate d-inline-block" style="max-width: 250px;"><?= htmlspecialchars($row['ringkasan']) ?></small>
                        </td>
                        <td class="text-center">
                            <?php if($row['file_materi']): ?>
                                <button type="button" class="btn btn-sm btn-outline-info rounded-pill mb-1" data-bs-toggle="modal" data-bs-target="#previewModal<?= $row['id'] ?>">
                                    <i class="fas fa-eye me-1"></i> Preview
                                </button>
                                <a href="uploads/materi/<?= htmlspecialchars($row['file_materi']) ?>" target="_blank" class="btn btn-sm btn-outline-success rounded-pill mb-1">
                                    <i class="fas fa-download me-1"></i> Unduh
                                </a>
                            <?php else: ?>
                                <span class="text-muted small">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>"><i class="fas fa-edit"></i></button>
                            <a href="materi_pembelajaran.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus materi ini?')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>

                    <!-- Edit Modal -->
                    <?php ob_start(); ?>
                    <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <form class="modal-content" method="POST" enctype="multipart/form-data">
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit Materi / Tugas</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body text-start">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="old_file" value="<?= htmlspecialchars($row['file_materi']) ?>">
                                    
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Tipe Kegiatan *</label>
                                            <select name="tipe" class="form-select" required>
                                                <option value="Materi" <?= $row['tipe'] == 'Materi' ? 'selected' : '' ?>>Materi</option>
                                                <option value="Tugas" <?= $row['tipe'] == 'Tugas' ? 'selected' : '' ?>>Tugas</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Tanggal</label>
                                            <input type="date" name="tanggal" class="form-control" required value="<?= $row['tanggal'] ?>">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Pertemuan Ke-</label>
                                            <input type="number" name="pertemuan_ke" class="form-control" required min="1" value="<?= $row['pertemuan_ke'] ?>">
                                        </div>
                                        <div class="col-12 mb-3">
                                            <label class="form-label">Judul Materi / Topik</label>
                                            <input type="text" name="judul" class="form-control" required value="<?= htmlspecialchars($row['judul']) ?>">
                                        </div>
                                        <div class="col-12 mb-3">
                                            <label class="form-label">Ringkasan Kegiatan / Catatan</label>
                                            <textarea name="ringkasan" class="form-control" rows="3"><?= htmlspecialchars($row['ringkasan']) ?></textarea>
                                        </div>
                                        <div class="col-12 mb-3">
                                            <label class="form-label">File Lampiran (Opsional)</label>
                                            <input type="file" name="file_materi" class="form-control">
                                            <?php if($row['file_materi']): ?>
                                                <small class="text-muted d-block mt-1">File saat ini: <?= htmlspecialchars($row['file_materi']) ?></small>
                                            <?php endif; ?>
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

                    <!-- Preview Modal -->
                    <div class="modal fade" id="previewModal<?= $row['id'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-xl">
                            <div class="modal-content">
                                <div class="modal-header bg-info text-white">
                                    <h5 class="modal-title">Preview: <?= htmlspecialchars($row['judul']) ?></h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body p-0 text-center bg-light position-relative">
                                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" style="position: absolute; top: 15px; right: 15px; z-index: 1050; border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(0,0,0,0.3); border: 2px solid #fff;" title="Tutup Preview">
                                        <i class="fas fa-times" style="font-size: 18px; color: #fff;"></i>
                                    </button>
                                    <?php
                                    $ext = strtolower(pathinfo($row['file_materi'], PATHINFO_EXTENSION));
                                    $file_url = "uploads/materi/" . htmlspecialchars($row['file_materi']);
                                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                                        echo "<img src='$file_url' class='img-fluid' style='max-height: 80vh; object-fit: contain;'>";
                                    } elseif (in_array($ext, ['pdf'])) {
                                        echo "<iframe src='$file_url' width='100%' height='700px' style='border:none;'></iframe>";
                                    } elseif (in_array($ext, ['mp4', 'webm', 'ogg'])) {
                                        echo "<video width='100%' style='max-height: 700px;' controls><source src='$file_url' type='video/$ext'>Browser Anda tidak mendukung video.</video>";
                                    } else {
                                        echo "<div class='p-5'>
                                                <i class='fas fa-file-alt text-secondary mb-3' style='font-size: 5rem;'></i>
                                                <h5>Preview tidak tersedia</h5>
                                                <p class='text-muted'>Format file <strong>.$ext</strong> tidak dapat dipreview langsung di browser.<br>Silakan unduh file untuk membukanya.</p>
                                                <a href='$file_url' target='_blank' class='btn btn-success'><i class='fas fa-download me-1'></i> Unduh File</a>
                                              </div>";
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php $modals .= ob_get_clean(); ?>

                    <?php endwhile; else: ?>
                    <tr><td colspan="9" class="text-center text-muted py-5">Belum ada materi yang diunggah.</td></tr>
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
                <h5 class="modal-title">Unggah Materi Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-start">
                <div class="mb-3">
                    <label class="form-label">Pilih Kelas & Mata Pelajaran *</label>
                    <select name="mapel_kelas" class="form-select" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach($mengajar as $m): ?>
                            <option value="<?= $m['mapel_id'].'_'.$m['kelas_id'].'_'.$m['guru_id'] ?>">Kelas <?= htmlspecialchars($m['nama_kelas']) ?> <?= !empty($m['nama_jurusan']) ? '('.htmlspecialchars($m['nama_jurusan']).')' : '' ?> - <?= htmlspecialchars($m['nama_mapel']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Tipe Kegiatan *</label>
                        <select name="tipe" class="form-select" required>
                            <option value="Materi">Materi</option>
                            <option value="Tugas">Tugas</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Tanggal Pelaksanaan *</label>
                        <input type="date" name="tanggal" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Pertemuan Ke- *</label>
                        <input type="number" name="pertemuan_ke" class="form-control" required min="1" value="1">
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Judul Materi / Topik *</label>
                        <input type="text" name="judul" class="form-control" required placeholder="Contoh: Pengenalan Aljabar">
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Ringkasan Kegiatan / Instruksi Siswa</label>
                        <textarea name="ringkasan" class="form-control" rows="3" placeholder="Tuliskan catatan untuk siswa..."></textarea>
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">File Lampiran (PDF, Word, PPT, dll)</label>
                        <input type="file" name="file_materi" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="add" class="btn btn-primary">Unggah Materi</button>
            </div>
        </form>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
