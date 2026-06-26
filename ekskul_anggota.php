<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru']);

if (!isset($_GET['id'])) {
    header("Location: ekskul.php");
    exit;
}

$ekskul_id = (int)$_GET['id'];

// Ambil data ekskul
$stmt = $koneksi->prepare("SELECT e.*, g.nama as pembina FROM ekskul e LEFT JOIN guru g ON e.pembina_id = g.id WHERE e.id = ?");
$stmt->bind_param("i", $ekskul_id);
$stmt->execute();
$ekskul = $stmt->get_result()->fetch_assoc();

if (!$ekskul) {
    header("Location: ekskul.php");
    exit;
}

// Cek hak akses jika guru biasa (apakah dia pembina ekskul ini?)
if ($_SESSION['role'] == 'guru') {
    // Cari id guru berdasar user_id login
    $stmt_guru = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmt_guru->bind_param("i", $_SESSION['user_id']);
    $stmt_guru->execute();
    $guru_login = $stmt_guru->get_result()->fetch_assoc();
    
    if (!$guru_login || $ekskul['pembina_id'] != $guru_login['id']) {
        // Bukan pembina ekskul ini
        header("Location: index.php");
        exit;
    }
}

// Tambah Anggota
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_anggota'])) {
    if (isset($_POST['siswa_id']) && is_array($_POST['siswa_id'])) {
        $ids = array_map('intval', $_POST['siswa_id']);
        $tanggal_gabung = date('Y-m-d');
        
        foreach ($ids as $s_id) {
            // Cek sudah ada belum
            $cek = $koneksi->query("SELECT id FROM ekskul_siswa WHERE ekskul_id=$ekskul_id AND siswa_id=$s_id");
            if ($cek->num_rows == 0) {
                $koneksi->query("INSERT INTO ekskul_siswa (ekskul_id, siswa_id, tanggal_gabung) VALUES ($ekskul_id, $s_id, '$tanggal_gabung')");
            }
        }
        header("Location: ekskul_anggota.php?id=$ekskul_id&msg=added");
        exit;
    }
}

// Hapus Anggota
if (isset($_GET['remove'])) {
    $s_id = (int)$_GET['remove'];
    $koneksi->query("DELETE FROM ekskul_siswa WHERE ekskul_id=$ekskul_id AND siswa_id=$s_id");
    header("Location: ekskul_anggota.php?id=$ekskul_id&msg=removed");
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Ambil anggota ekskul
$query_anggota = "SELECT es.*, s.nama, s.nisn, k.nama_kelas 
                  FROM ekskul_siswa es 
                  JOIN siswa s ON es.siswa_id = s.id 
                  LEFT JOIN kelas k ON s.kelas_id = k.id 
                  WHERE es.ekskul_id = $ekskul_id 
                  ORDER BY k.tingkat ASC, k.nama_kelas ASC, s.nama ASC";
$anggota = $koneksi->query($query_anggota);

// Ambil semua siswa untuk dropdown/modal tambah (Siswa yang belum ikut ekskul ini)
$query_siswa_all = "SELECT s.id, s.nama, k.nama_kelas 
                    FROM siswa s 
                    LEFT JOIN kelas k ON s.kelas_id = k.id 
                    WHERE s.id NOT IN (SELECT siswa_id FROM ekskul_siswa WHERE ekskul_id = $ekskul_id) 
                    ORDER BY k.tingkat ASC, k.nama_kelas ASC, s.nama ASC";
$siswa_tersedia = $koneksi->query($query_siswa_all);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Anggota: <?= htmlspecialchars($ekskul['nama_ekskul']) ?></h3>
    <div>
        <a href="<?= $_SESSION['role'] == 'guru' ? 'ekskul_binaan.php' : 'ekskul.php' ?>" class="btn btn-secondary me-2">
            <i class="fas fa-arrow-left me-1"></i> Kembali
        </a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAnggotaModal">
            <i class="fas fa-user-plus me-1"></i> Tambah Anggota
        </button>
    </div>
</div>

<div class="card card-custom mb-4 border-0 bg-light shadow-sm">
    <div class="card-body">
        <div class="row text-muted">
            <div class="col-md-4">
                <strong>Guru Pembina:</strong><br>
                <i class="fas fa-user-tie me-1"></i> <?= htmlspecialchars($ekskul['pembina'] ?? 'Belum Diatur') ?>
            </div>
            <div class="col-md-4">
                <strong>Format Penilaian:</strong><br>
                <i class="fas fa-star me-1"></i> <?= htmlspecialchars($ekskul['format_penilaian'] ?? 'Angka') ?>
            </div>
            <div class="col-md-4">
                <strong>Total Anggota:</strong><br>
                <i class="fas fa-users me-1"></i> <?= $anggota->num_rows ?> Siswa
            </div>
        </div>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Data anggota berhasil <?= $_GET['msg'] == 'added' ? 'ditambahkan' : 'dihapus dari ekskul' ?>.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="5%" class="text-center">No</th>
                        <th>NISN</th>
                        <th>Nama Siswa</th>
                        <th>Kelas</th>
                        <th>Tanggal Gabung</th>
                        <th width="10%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($anggota->num_rows > 0): $no = 1; while($row = $anggota->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center"><?= $no++; ?></td>
                        <td><?= htmlspecialchars($row['nisn'] ?: '-') ?></td>
                        <td class="fw-bold"><?= htmlspecialchars($row['nama']) ?></td>
                        <td><span class="badge bg-primary rounded-pill px-3 py-2"><?= htmlspecialchars($row['nama_kelas'] ?? '-') ?></span></td>
                        <td><?= date('d/m/Y', strtotime($row['tanggal_gabung'])) ?></td>
                        <td class="text-center">
                            <a href="ekskul_anggota.php?id=<?= $ekskul_id ?>&remove=<?= $row['siswa_id'] ?>" class="btn btn-sm btn-danger rounded-pill" onclick="return confirm('Keluarkan siswa ini dari ekskul?')"><i class="fas fa-user-minus"></i> Keluarkan</a>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">Belum ada anggota terdaftar di ekstrakurikuler ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Anggota -->
<div class="modal fade" id="addAnggotaModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i> Tambah Anggota Ekskul</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2"><i class="fas fa-info-circle me-1"></i> Anda dapat memilih lebih dari satu siswa sekaligus.</div>
                <div class="table-responsive" style="max-height: 400px;">
                    <table class="table table-hover table-bordered">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th width="5%" class="text-center"><input type="checkbox" id="checkAll" class="form-check-input"></th>
                                <th>Nama Siswa</th>
                                <th>Kelas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($siswa_tersedia->num_rows > 0): while($s = $siswa_tersedia->fetch_assoc()): ?>
                            <tr>
                                <td class="text-center"><input type="checkbox" name="siswa_id[]" value="<?= $s['id'] ?>" class="form-check-input check-item"></td>
                                <td class="fw-bold"><?= htmlspecialchars($s['nama']) ?></td>
                                <td><?= htmlspecialchars($s['nama_kelas'] ?? '-') ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="3" class="text-center">Semua siswa sudah menjadi anggota.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="add_anggota" class="btn btn-primary"><i class="fas fa-save me-1"></i> Tambahkan Terpilih</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('checkAll')?.addEventListener('change', function() {
    var checkboxes = document.querySelectorAll('.check-item');
    for (var checkbox of checkboxes) {
        checkbox.checked = this.checked;
    }
});
</script>

<?php include 'layouts/footer.php'; ?>
