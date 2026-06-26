<?php
require_once 'koneksi.php';
cek_akses(['admin', 'guru', 'kurikulum', 'siswa']);

$currentPage = basename($_SERVER['PHP_SELF']);

// Ambil ID Guru jika role guru
$guru_id = null;
if ($_SESSION['role'] == 'guru') {
    $stmt = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $guru_id = $res ? $res['id'] : 0;
}

// Ambil ID Siswa dan Kelas jika role siswa
$siswa_id = null;
$kelas_id = null;
if ($_SESSION['role'] == 'siswa') {
    $stmt = $koneksi->prepare("SELECT id, kelas_id FROM siswa WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    if ($res) {
        $siswa_id = $res['id'];
        $kelas_id = $res['kelas_id'];
    }
}

// Proses Aksi POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. Aksi Siswa Mengumpulkan Tugas
    if (isset($_POST['siswa_submit'])) {
        if ($_SESSION['role'] != 'siswa') {
            die("Akses ditolak.");
        }
        $materi_id = (int)$_POST['materi_id'];
        $catatan_siswa = bersihkan_input($_POST['catatan_siswa']);
        
        // Upload File Tugas
        $file_name = '';
        if (isset($_FILES['file_tugas']) && $_FILES['file_tugas']['error'] == 0) {
            $ext = pathinfo($_FILES['file_tugas']['name'], PATHINFO_EXTENSION);
            $subfolder = date('Y/m');
            $upload_dir = 'uploads/tugas/' . $subfolder . '/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $filename = "tugas_" . $siswa_id . "_" . time() . "_" . uniqid() . "." . $ext;
            $file_name = $subfolder . '/' . $filename;
            move_uploaded_file($_FILES['file_tugas']['tmp_name'], 'uploads/tugas/' . $file_name);
        } else {
            die("<script>alert('Gagal mengunggah file tugas!'); window.history.back();</script>");
        }

        // Cek jika sudah pernah mengumpulkan sebelumnya untuk tugas ini
        $cek_stmt = $koneksi->prepare("SELECT id, file_tugas FROM tugas_submit WHERE materi_id = ? AND siswa_id = ?");
        $cek_stmt->bind_param("ii", $materi_id, $siswa_id);
        $cek_stmt->execute();
        $existing = $cek_stmt->get_result()->fetch_assoc();

        if ($existing) {
            // Hapus file lama
            if (!empty($existing['file_tugas']) && file_exists('uploads/tugas/' . $existing['file_tugas'])) {
                @unlink('uploads/tugas/' . $existing['file_tugas']);
            }
            // Update
            $up_stmt = $koneksi->prepare("UPDATE tugas_submit SET file_tugas = ?, catatan_siswa = ?, tanggal_submit = CURRENT_TIMESTAMP WHERE id = ?");
            $up_stmt->bind_param("ssi", $file_name, $catatan_siswa, $existing['id']);
            $up_stmt->execute();
        } else {
            // Insert Baru
            $in_stmt = $koneksi->prepare("INSERT INTO tugas_submit (materi_id, siswa_id, file_tugas, catatan_siswa) VALUES (?, ?, ?, ?)");
            $in_stmt->bind_param("iiss", $materi_id, $siswa_id, $file_name, $catatan_siswa);
            $in_stmt->execute();
        }
        
        header("Location: tugas.php?msg=submitted");
        exit;
    }

    // 2. Aksi Guru Menilai Tugas
    if (isset($_POST['guru_nilai'])) {
        if (!in_array($_SESSION['role'], ['admin', 'guru', 'kurikulum'])) {
            die("Akses ditolak.");
        }
        $submission_id = (int)$_POST['submission_id'];
        $nilai = (int)$_POST['nilai'];
        $catatan_guru = bersihkan_input($_POST['catatan_guru']);

        $stmt = $koneksi->prepare("UPDATE tugas_submit SET nilai = ?, catatan_guru = ?, tanggal_dinilai = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->bind_param("isi", $nilai, $catatan_guru, $submission_id);
        
        if ($stmt->execute()) {
            header("Location: tugas.php?msg=graded");
        } else {
            header("Location: tugas.php?msg=failed");
        }
        exit;
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Pengumpulan Tugas</h3>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php
        if ($_GET['msg'] == 'submitted') echo 'Tugas Anda berhasil diunggah!';
        elseif ($_GET['msg'] == 'graded') echo 'Nilai dan umpan balik tugas berhasil disimpan!';
        elseif ($_GET['msg'] == 'failed') echo 'Terjadi kesalahan sistem saat menyimpan nilai.';
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- TAMPILAN GURU / ADMIN / KURIKULUM -->
<?php if (in_array($_SESSION['role'], ['admin', 'guru', 'kurikulum'])): ?>
    <?php
    // Filter
    $filter_kelas = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
    $filter_mapel = isset($_GET['mapel_id']) ? (int)$_GET['mapel_id'] : 0;

    $where = "WHERE mp.tipe = 'Tugas'";
    if ($_SESSION['role'] == 'guru') {
        $where .= " AND mp.guru_id = $guru_id";
    }
    if ($filter_kelas > 0) {
        $where .= " AND mp.kelas_id = $filter_kelas";
    }
    if ($filter_mapel > 0) {
        $where .= " AND mp.mapel_id = $filter_mapel";
    }

    // Ambil daftar pengumpulan tugas
    $query = "
        SELECT ts.*, s.nama as nama_siswa, s.nisn, k.nama_kelas, mp.judul, mp.pertemuan_ke, m.nama_mapel 
        FROM tugas_submit ts
        JOIN siswa s ON ts.siswa_id = s.id
        JOIN materi_pembelajaran mp ON ts.materi_id = mp.id
        JOIN mapel m ON mp.mapel_id = m.id
        JOIN kelas k ON mp.kelas_id = k.id
        $where
        ORDER BY ts.tanggal_submit DESC
    ";
    $result = $koneksi->query($query);

    // List filter
    $kelas_res = $koneksi->query("SELECT id, nama_kelas FROM kelas ORDER BY tingkat, nama_kelas");
    
    $mapel_query = "SELECT DISTINCT m.id, m.nama_mapel FROM mapel m";
    if ($_SESSION['role'] == 'guru') {
        $mapel_query .= " WHERE m.guru_id = $guru_id";
    }
    $mapel_res = $koneksi->query($mapel_query);
    ?>

    <div class="card card-custom mb-4 border-0 shadow-sm">
        <div class="card-body-custom py-3">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-md-4">
                    <label class="form-label text-muted small fw-bold">Filter Kelas</label>
                    <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                        <option value="0">-- Semua Kelas --</option>
                        <?php while ($k = $kelas_res->fetch_assoc()): ?>
                            <option value="<?= $k['id'] ?>" <?= $filter_kelas == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kelas']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-muted small fw-bold">Filter Mata Pelajaran</label>
                    <select name="mapel_id" class="form-select" onchange="this.form.submit()">
                        <option value="0">-- Semua Mapel --</option>
                        <?php while ($m = $mapel_res->fetch_assoc()): ?>
                            <option value="<?= $m['id'] ?>" <?= $filter_mapel == $m['id'] ? 'selected' : '' ?>><?= htmlspecialchars($m['nama_mapel']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-custom border-0 shadow-sm">
        <div class="card-body-custom">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-bordered text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th width="5%">No</th>
                            <th>Siswa</th>
                            <th>Tugas / Mapel</th>
                            <th>Tanggal Kirim</th>
                            <th>Berkas Jawaban</th>
                            <th>Catatan Siswa</th>
                            <th>Status / Nilai</th>
                            <th width="10%" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $modals = '';
                        if ($result && $result->num_rows > 0): 
                            $no = 1; 
                            while ($row = $result->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <strong class="text-dark"><?= htmlspecialchars($row['nama_siswa']) ?></strong>
                                <br><small class="text-muted">NISN: <?= htmlspecialchars($row['nisn']) ?> | Kelas: <?= htmlspecialchars($row['nama_kelas']) ?></small>
                            </td>
                            <td>
                                <span class="badge bg-primary mb-1"><?= htmlspecialchars($row['nama_mapel']) ?></span>
                                <br><span class="fw-bold"><?= htmlspecialchars($row['judul']) ?></span> <small class="text-muted">(Pert. <?= $row['pertemuan_ke'] ?>)</small>
                            </td>
                            <td><?= date('d-m-Y H:i', strtotime($row['tanggal_submit'])) ?></td>
                            <td>
                                <?php if($row['file_tugas']): ?>
                                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 mb-1" data-bs-toggle="modal" data-bs-target="#previewModalTugas<?= $row['id'] ?>">
                                        <i class="fas fa-eye me-1"></i> Preview
                                    </button>
                                    <br>
                                    <a href="uploads/tugas/<?= htmlspecialchars($row['file_tugas']) ?>" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                        <i class="fas fa-file-download me-1"></i> Unduh File
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="d-inline-block text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($row['catatan_siswa']) ?>">
                                    <?= htmlspecialchars($row['catatan_siswa']) ?: '<span class="text-muted"><i>Kosong</i></span>' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($row['nilai'] !== null): ?>
                                    <span class="badge bg-success px-3 py-2 fs-6">Nilai: <?= $row['nilai'] ?></span>
                                    <?php if ($row['catatan_guru']): ?>
                                        <br><small class="text-muted d-block mt-1">Umpan Balik: "<?= htmlspecialchars($row['catatan_guru']) ?>"</small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark px-3 py-2 fs-6">Belum Dinilai</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#nilaiModal<?= $row['id'] ?>">
                                    <i class="fas fa-pen-alt me-1"></i> <?= $row['nilai'] !== null ? 'Ubah Nilai' : 'Beri Nilai' ?>
                                </button>
                            </td>
                        </tr>

                        <?php
                        // Buat Modal Nilai untuk setiap baris
                        $modals .= '
                        <div class="modal fade" id="nilaiModal' . $row['id'] . '" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header border-0 pb-0">
                                        <h5 class="modal-title fw-bold text-secondary">Beri Penilaian Tugas</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form method="POST">
                                        <input type="hidden" name="submission_id" value="' . $row['id'] . '">
                                        <div class="modal-body py-4">
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Siswa</label>
                                                <input type="text" class="form-control" disabled value="' . htmlspecialchars($row['nama_siswa']) . '">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Tugas</label>
                                                <input type="text" class="form-control" disabled value="' . htmlspecialchars($row['judul']) . ' (' . htmlspecialchars($row['nama_mapel']) . ')">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold text-primary">Nilai Tugas (0-100) *</label>
                                                <input type="number" name="nilai" class="form-control" required min="0" max="100" value="' . ($row['nilai'] !== null ? $row['nilai'] : '') . '" placeholder="Contoh: 85">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Catatan Guru (Umpan Balik)</label>
                                                <textarea name="catatan_guru" class="form-control" rows="3" placeholder="Tulis masukan, apresiasi atau koreksi...">' . htmlspecialchars($row['catatan_guru'] ?? '') . '</textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0 pt-0">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="guru_nilai" class="btn btn-primary px-4">Simpan Nilai</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>';

                        // Buat Modal Preview untuk berkas tugas
                        $ext = strtolower(pathinfo($row['file_tugas'], PATHINFO_EXTENSION));
                        $file_url = 'uploads/tugas/' . htmlspecialchars($row['file_tugas']);
                        $preview_content = '';
                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                            $preview_content = '<img src="' . $file_url . '" class="img-fluid" style="max-height: 80vh; object-fit: contain;">';
                        } elseif ($ext === 'pdf') {
                            $preview_content = '<iframe src="' . $file_url . '" width="100%" height="600px" style="border:none;"></iframe>';
                        } else {
                            $preview_content = '<div class="p-5 text-center">
                                    <i class="fas fa-file-alt text-secondary mb-3" style="font-size: 5rem;"></i>
                                    <h5>Pratinjau tidak tersedia</h5>
                                    <p class="text-muted">Format berkas <strong>.' . $ext . '</strong> tidak dapat langsung dipratinjau.<br>Silakan unduh untuk membuka berkas.</p>
                                    <a href="' . $file_url . '" target="_blank" class="btn btn-success"><i class="fas fa-file-download me-1"></i> Unduh Berkas</a>
                                  </div>';
                        }

                        $modals .= '
                        <div class="modal fade" id="previewModalTugas' . $row['id'] . '" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-xl modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header bg-info text-white">
                                        <h5 class="modal-title fw-bold">Pratinjau Berkas Jawaban: ' . htmlspecialchars($row['nama_siswa']) . '</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-0 text-center bg-light position-relative">
                                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal" style="position: absolute; top: 15px; right: 15px; z-index: 1050; border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(0,0,0,0.3); border: 2px solid #fff;" title="Tutup Preview">
                                            <i class="fas fa-times" style="font-size: 18px; color: #fff;"></i>
                                        </button>
                                        ' . $preview_content . '
                                    </div>
                                </div>
                            </div>
                        </div>';
                        ?>
                        <?php endwhile; else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Belum ada pengumpulan tugas siswa yang terdaftar.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?= $modals ?>

<!-- TAMPILAN SISWA -->
<?php else: ?>
    <?php
    if (!$kelas_id) {
        echo "<div class='alert alert-warning'>Anda belum memiliki kelas.</div>";
        include 'layouts/footer.php';
        exit;
    }

    // Ambil daftar tugas yang diupload guru di kelas siswa ini
    $query = "
        SELECT mp.*, m.nama_mapel, g.nama as nama_guru, ts.id as submit_id, ts.file_tugas, ts.catatan_siswa, ts.nilai, ts.catatan_guru, ts.tanggal_submit
        FROM materi_pembelajaran mp
        JOIN mapel m ON mp.mapel_id = m.id
        JOIN guru g ON mp.guru_id = g.id
        LEFT JOIN tugas_submit ts ON mp.id = ts.materi_id AND ts.siswa_id = $siswa_id
        WHERE mp.kelas_id = $kelas_id AND mp.tipe = 'Tugas'
        ORDER BY mp.tanggal DESC, mp.pertemuan_ke DESC
    ";
    $result = $koneksi->query($query);
    ?>

    <div class="row">
        <?php 
        $modals = '';
        if ($result && $result->num_rows > 0): 
            while ($row = $result->fetch_assoc()): 
        ?>
        <div class="col-md-6 mb-4">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 15px;">
                <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between align-items-start">
                    <div>
                        <span class="badge bg-primary mb-2"><?= htmlspecialchars($row['nama_mapel']) ?></span>
                        <h5 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($row['judul']) ?></h5>
                    </div>
                    <span class="badge bg-light text-dark border">Pert. <?= $row['pertemuan_ke'] ?></span>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">
                        <i class="far fa-calendar-alt me-1"></i> <?= date('d M Y', strtotime($row['tanggal'])) ?> &nbsp;
                        <i class="fas fa-user-tie ms-2 me-1"></i> <?= htmlspecialchars($row['nama_guru']) ?>
                    </p>
                    <div class="bg-light p-3 rounded mb-3" style="font-size: 0.9rem; min-height: 80px;">
                        <?= nl2br(htmlspecialchars($row['ringkasan'])) ?: '<span class="text-muted fst-italic">Tidak ada ringkasan/catatan.</span>' ?>
                    </div>
                    
                    <!-- Lampiran dari Guru -->
                    <?php if ($row['file_materi']): ?>
                        <div class="mb-3">
                            <a href="uploads/materi/<?= htmlspecialchars($row['file_materi']) ?>" target="_blank" class="btn btn-xs btn-outline-primary rounded-pill py-1 px-3" style="font-size:0.8rem;">
                                <i class="fas fa-paperclip me-1"></i> Unduh Lampiran Tugas
                            </a>
                        </div>
                    <?php endif; ?>

                    <hr>

                    <!-- Status Pengumpulan -->
                    <div class="mt-3">
                        <label class="fw-bold small text-muted d-block mb-2">Status Pengumpulan Anda</label>
                        <?php if ($row['submit_id']): ?>
                            <div class="p-3 rounded <?= $row['nilai'] !== null ? 'bg-success bg-opacity-10 border border-success' : 'bg-warning bg-opacity-10 border border-warning' ?>">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold <?= $row['nilai'] !== null ? 'text-success' : 'text-warning' ?>">
                                        <i class="fas <?= $row['nilai'] !== null ? 'fa-check-circle' : 'fa-clock' ?> me-1"></i> 
                                        <?= $row['nilai'] !== null ? 'Sudah Dinilai' : 'Menunggu Penilaian' ?>
                                    </span>
                                    <small class="text-muted">Dikirim: <?= date('d-m-Y H:i', strtotime($row['tanggal_submit'])) ?></small>
                                </div>
                                
                                <a href="uploads/tugas/<?= htmlspecialchars($row['file_tugas']) ?>" target="_blank" class="small text-primary d-block mb-2">
                                    <i class="fas fa-file-download me-1"></i> Lihat Berkas Anda
                                </a>

                                <?php if ($row['nilai'] !== null): ?>
                                    <div class="mt-2 pt-2 border-top">
                                        <span class="badge bg-success fs-6 py-2 px-3">Nilai Tugas: <?= $row['nilai'] ?></span>
                                        <?php if ($row['catatan_guru']): ?>
                                            <p class="text-muted small mt-2 mb-0">Umpan Balik Guru: <br><strong>"<?= htmlspecialchars($row['catatan_guru']) ?>"</strong></p>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-secondary py-2 small mb-0">
                                <i class="fas fa-info-circle me-1"></i> Belum ada pengumpulan.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-footer bg-white border-0 pb-3 pt-0 text-center">
                    <?php if (!$row['nilai']): ?>
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-outline-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#uploadModal<?= $row['id'] ?>">
                                <i class="fas fa-upload me-2"></i> <?= $row['submit_id'] ? 'Kirim Ulang Jawaban' : 'Unggah Jawaban Tugas' ?>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php
            // Modal Upload untuk Siswa
            $modals .= '
            <div class="modal fade" id="uploadModal' . $row['id'] . '" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title fw-bold text-secondary">' . ($row['submit_id'] ? 'Kirim Ulang Jawaban' : 'Unggah Jawaban Tugas') . '</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="materi_id" value="' . $row['id'] . '">
                            <div class="modal-body py-4">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Tugas</label>
                                    <input type="text" class="form-control" disabled value="' . htmlspecialchars($row['judul']) . ' (' . htmlspecialchars($row['nama_mapel']) . ')">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold text-primary">Pilih Berkas Tugas *</label>
                                    <input type="file" name="file_tugas" class="form-control" required accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.zip">
                                    <small class="text-muted">Menerima Gambar, PDF, Word, Excel, atau ZIP</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Catatan Anda (Opsional)</label>
                                    <textarea name="catatan_siswa" class="form-control" rows="3" placeholder="Tulis catatan kepada guru jika ada...">' . htmlspecialchars($row['catatan_siswa'] ?? '') . '</textarea>
                                </div>
                            </div>
                            <div class="modal-footer border-0 pt-0">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" name="siswa_submit" class="btn btn-primary px-4">Kirim Tugas</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>';
            ?>
        </div>
        <?php endwhile; else: ?>
        <div class="col-12">
            <div class="alert alert-info">Belum ada tugas atau materi yang diunggah oleh guru Anda.</div>
        </div>
        <?php endif; ?>
    </div>
    <?= $modals ?>
<?php endif; ?>

<?php include 'layouts/footer.php'; ?>
