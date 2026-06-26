<?php
require_once 'koneksi.php';
cek_akses(['siswa']);

// Ambil ID Siswa dan Kelas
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

if (!$kelas_id) {
    include 'layouts/header.php';
    include 'layouts/sidebar.php';
    echo "<div class='alert alert-warning m-4'>Anda belum terdaftar di kelas mana pun. Silakan hubungi Admin.</div>";
    include 'layouts/footer.php';
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Ambil filter mapel
$filter_mapel = isset($_GET['mapel_id']) ? (int)$_GET['mapel_id'] : 0;
$where_mapel = $filter_mapel > 0 ? "AND mp.mapel_id = $filter_mapel" : "";

// Ambil semua materi untuk kelas siswa
$query = "SELECT mp.*, m.nama_mapel, g.nama as nama_guru 
          FROM materi_pembelajaran mp 
          JOIN mapel m ON mp.mapel_id = m.id 
          JOIN guru g ON mp.guru_id = g.id 
          WHERE mp.kelas_id = $kelas_id AND mp.tipe = 'Materi' $where_mapel 
          ORDER BY mp.tanggal DESC, mp.pertemuan_ke DESC";
$result = $koneksi->query($query);

// Ambil mapel untuk filter
$mapel_q = "SELECT DISTINCT m.id, m.nama_mapel 
            FROM jadwal j 
            JOIN mapel m ON j.mapel_id = m.id 
            WHERE j.kelas_id = $kelas_id 
            ORDER BY m.nama_mapel";
$mapel_res = $koneksi->query($mapel_q);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Materi Pembelajaran</h3>
</div>

<div class="card card-custom mb-4 border-0 shadow-sm">
    <div class="card-body-custom py-3">
        <form method="GET" class="d-flex align-items-center">
            <label class="me-2 fw-bold text-muted">Filter Mata Pelajaran:</label>
            <select name="mapel_id" class="form-select w-auto me-2" onchange="this.form.submit()">
                <option value="0">-- Semua Mapel --</option>
                <?php while($m = $mapel_res->fetch_assoc()): ?>
                    <option value="<?= $m['id'] ?>" <?= $filter_mapel == $m['id'] ? 'selected' : '' ?>><?= htmlspecialchars($m['nama_mapel']) ?></option>
                <?php endwhile; ?>
            </select>
        </form>
    </div>
</div>

<div class="row">
    <?php $modals = ''; if($result->num_rows > 0): while($row = $result->fetch_assoc()): ?>
    <div class="col-md-6 col-lg-4 mb-4">
        <div class="card h-100 border-0 shadow-sm" style="border-radius: 15px; transition: transform 0.2s;">
            <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between align-items-start">
                <div>
                    <span class="badge bg-primary mb-2 fw-normal" style="font-size: 0.75rem;"><?= htmlspecialchars($row['nama_mapel']) ?></span>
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
                
            </div>
            <div class="card-footer bg-white border-0 pb-3 pt-0 text-center">
                <?php if($row['file_materi']): ?>
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-outline-info rounded-pill" data-bs-toggle="modal" data-bs-target="#previewModal<?= $row['id'] ?>">
                            <i class="fas fa-eye me-2"></i> Pratinjau Materi
                        </button>
                        <a href="uploads/materi/<?= htmlspecialchars($row['file_materi']) ?>" target="_blank" class="btn btn-outline-primary rounded-pill">
                            <i class="fas fa-file-download me-2"></i> Unduh Lampiran
                        </a>
                    </div>
                <?php else: ?>
                    <button class="btn btn-light w-100 rounded-pill text-muted" disabled>Tidak ada lampiran file</button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Preview Modal -->
    <?php ob_start(); ?>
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
        <div class="col-12">
            <div class="alert alert-info text-center py-5 rounded-4 shadow-sm">
                <i class="fas fa-folder-open text-primary mb-3" style="font-size: 3rem;"></i>
                <h5>Belum ada materi dibagikan</h5>
                <p class="text-muted">Guru belum mengunggah materi untuk kelas Anda saat ini.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<?= $modals ?>


<style>
.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
}
</style>

<?php include 'layouts/footer.php'; ?>
