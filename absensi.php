<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru']);

$role = $_SESSION['role'];
$is_admin_or_staff = in_array($role, ['admin', 'kepsek', 'kurikulum', 'waka', 'tendik']);
$my_classes = [];

if ($is_admin_or_staff) {
    $kelas_res = $koneksi->query("SELECT id, nama_kelas, tingkat FROM kelas ORDER BY tingkat ASC, nama_kelas ASC");
    while ($k = $kelas_res->fetch_assoc()) {
        $my_classes[] = $k;
    }
} else {
    $stmt_guru = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmt_guru->bind_param("i", $_SESSION['user_id']);
    $stmt_guru->execute();
    $guru = $stmt_guru->get_result()->fetch_assoc();
    $guru_id = $guru ? $guru['id'] : 0;
    if ($guru_id > 0) {
        $kelas_res = $koneksi->query("SELECT id, nama_kelas, tingkat FROM kelas WHERE wali_kelas_id = $guru_id ORDER BY tingkat ASC, nama_kelas ASC");
        while ($k = $kelas_res->fetch_assoc()) {
            $my_classes[] = $k;
        }
    }
}

if (count($my_classes) == 0) {
    include 'layouts/header.php';
    include 'layouts/sidebar.php';
    echo "<div class='alert alert-danger m-4'><i class='fas fa-exclamation-triangle me-2'></i> " . ($is_admin_or_staff ? "Belum ada data kelas terdaftar." : "Anda tidak memiliki jabatan sebagai Wali Kelas.") . "</div>";
    include 'layouts/footer.php';
    exit;
}

$tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');
$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : $my_classes[0]['id'];

$is_valid_class = false;
foreach ($my_classes as $c) {
    if ($c['id'] == $kelas_id) {
        $is_valid_class = true;
        break;
    }
}
if (!$is_valid_class) {
    $kelas_id = $my_classes[0]['id'];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_absen'])) {
    $tgl_input = bersihkan_input($_POST['tanggal']);
    $kls_input = (int)$_POST['kelas_id'];
    
    $is_valid_post_class = false;
    foreach ($my_classes as $c) {
        if ($c['id'] == $kls_input) {
            $is_valid_post_class = true;
            break;
        }
    }
    if (!$is_valid_post_class) {
        $kls_input = $my_classes[0]['id'];
    }
    
    // Proses setiap siswa
    if (isset($_POST['status']) && is_array($_POST['status'])) {
        foreach ($_POST['status'] as $siswa_id => $status) {
            $siswa_id = (int)$siswa_id;
            $keterangan = bersihkan_input($_POST['keterangan'][$siswa_id] ?? '');
            
            // Insert or Update (menggunakan REPLACE atau ON DUPLICATE KEY UPDATE)
            $stmt = $koneksi->prepare("INSERT INTO absensi (tanggal, siswa_id, status, keterangan) 
                                       VALUES (?, ?, ?, ?) 
                                       ON DUPLICATE KEY UPDATE status=?, keterangan=?");
            $stmt->bind_param("sissss", $tgl_input, $siswa_id, $status, $keterangan, $status, $keterangan);
            $stmt->execute();
        }
        header("Location: absensi.php?kelas_id=$kls_input&tanggal=$tgl_input&msg=success");
        exit;
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

$kelases = $my_classes;

$siswas = [];
if ($kelas_id > 0) {
    // Ambil data siswa dan status absensinya di tanggal tersebut
    $query = "
        SELECT s.id, s.nisn, s.nama, s.jenis_kelamin, 
               COALESCE(a.status, 'Hadir') as status_absen,
               a.keterangan
        FROM siswa s
        LEFT JOIN absensi a ON s.id = a.siswa_id AND a.tanggal = '$tanggal'
        WHERE s.kelas_id = $kelas_id
        ORDER BY s.nama ASC
    ";
    $s_res = $koneksi->query($query);
    while ($s = $s_res->fetch_assoc()) $siswas[] = $s;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Absensi Harian Siswa</h3>
    <a href="absensi_rekap.php" class="btn btn-info text-white fw-bold">
        <i class="fas fa-chart-pie me-1"></i> Rekap Absensi
    </a>
</div>

<?php if(isset($_GET['msg']) && $_GET['msg'] == 'success'): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-1"></i> Data absensi berhasil disimpan.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom mb-4">
    <div class="card-body-custom">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-bold">Pilih Tanggal</label>
                <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($tanggal) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Pilih Kelas</label>
                <select name="kelas_id" class="form-select" required>
                    <option value="">-- Pilih Kelas --</option>
                    <?php foreach($kelases as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= $kelas_id == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kelas']) ?> (Tingkat <?= $k['tingkat'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i> Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<?php if($kelas_id > 0): ?>
<div class="card card-custom">
    <div class="card-header-custom d-flex justify-content-between align-items-center">
        <span><i class="fas fa-clipboard-list me-2 text-primary"></i> Input Presensi Kelas - <strong><?= date('d M Y', strtotime($tanggal)) ?></strong></span>
    </div>
    <div class="card-body-custom">
        <form method="POST">
            <input type="hidden" name="tanggal" value="<?= htmlspecialchars($tanggal) ?>">
            <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
            
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="table-light">
                        <tr class="text-center">
                            <th width="5%">No</th>
                            <th width="15%" class="text-start">NISN</th>
                            <th width="30%" class="text-start">Nama Siswa</th>
                            <th width="5%">L/P</th>
                            <th width="25%">Status Kehadiran</th>
                            <th width="20%">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($siswas) > 0): $no=1; foreach($siswas as $s): ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td><?= htmlspecialchars($s['nisn']) ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($s['nama']) ?></td>
                            <td class="text-center"><?= $s['jenis_kelamin'] == 'Laki-laki' ? 'L' : 'P' ?></td>
                            <td>
                                <div class="d-flex justify-content-center gap-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="status[<?= $s['id'] ?>]" id="hadir_<?= $s['id'] ?>" value="Hadir" <?= $s['status_absen'] == 'Hadir' ? 'checked' : '' ?>>
                                        <label class="form-check-label text-success fw-bold" for="hadir_<?= $s['id'] ?>">H</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="status[<?= $s['id'] ?>]" id="sakit_<?= $s['id'] ?>" value="Sakit" <?= $s['status_absen'] == 'Sakit' ? 'checked' : '' ?>>
                                        <label class="form-check-label text-info fw-bold" for="sakit_<?= $s['id'] ?>">S</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="status[<?= $s['id'] ?>]" id="izin_<?= $s['id'] ?>" value="Izin" <?= $s['status_absen'] == 'Izin' ? 'checked' : '' ?>>
                                        <label class="form-check-label text-warning fw-bold" for="izin_<?= $s['id'] ?>">I</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="status[<?= $s['id'] ?>]" id="alpa_<?= $s['id'] ?>" value="Alpa" <?= $s['status_absen'] == 'Alpa' ? 'checked' : '' ?>>
                                        <label class="form-check-label text-danger fw-bold" for="alpa_<?= $s['id'] ?>">A</label>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <input type="text" name="keterangan[<?= $s['id'] ?>]" class="form-control form-control-sm" placeholder="Opsional" value="<?= htmlspecialchars($s['keterangan'] ?? '') ?>">
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if(count($siswas) > 0): ?>
            <div class="text-end mt-3">
                <button type="submit" name="simpan_absen" class="btn btn-primary px-5"><i class="fas fa-save me-1"></i> Simpan Absensi</button>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include 'layouts/footer.php'; ?>
