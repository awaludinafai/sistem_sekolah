<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'waka', 'tendik']);

// Proses Kenaikan Kelas
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['proses_pindah'])) {
    $kelas_tujuan = (int)$_POST['kelas_tujuan'];
    $kelas_asal = (int)$_POST['kelas_asal'];
    
    if (isset($_POST['siswa_id']) && is_array($_POST['siswa_id']) && $kelas_tujuan > 0) {
        $ids = array_map('intval', $_POST['siswa_id']);
        
        if (!empty($ids)) {
            $id_str = implode(',', $ids);
            // Update kelas_id untuk siswa terpilih
            $koneksi->query("UPDATE siswa SET kelas_id = $kelas_tujuan WHERE id IN ($id_str)");
            header("Location: kenaikan_kelas.php?msg=success_moved&kelas_asal=$kelas_asal");
            exit;
        }
    } else {
        header("Location: kenaikan_kelas.php?msg=error_no_selection&kelas_asal=$kelas_asal");
        exit;
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Filter Kelas Asal
$kelas_asal = isset($_GET['kelas_asal']) ? (int)$_GET['kelas_asal'] : 0;
$where = $kelas_asal > 0 ? "WHERE s.kelas_id = $kelas_asal" : "WHERE s.kelas_id = 0 AND 1=0"; // Default kosong jika belum pilih

$query = "
    SELECT s.*, k.nama_kelas, k.tingkat 
    FROM siswa s 
    LEFT JOIN kelas k ON s.kelas_id = k.id 
    $where
    ORDER BY s.nama ASC
";
$result = $koneksi->query($query);

// Ambil daftar semua kelas untuk dropdown
$kelas_list = [];
$kelas_res = $koneksi->query("SELECT k.id, k.nama_kelas, k.tingkat, j.nama_jurusan FROM kelas k LEFT JOIN jurusan j ON k.jurusan_id = j.id ORDER BY k.tingkat, k.nama_kelas");
while($k = $kelas_res->fetch_assoc()) {
    $kelas_list[] = $k;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Kenaikan / Mutasi Kelas</h3>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-<?= strpos($_GET['msg'], 'error') !== false ? 'danger' : 'success' ?> alert-dismissible fade show">
        <?php 
            if($_GET['msg'] == 'success_moved') echo "Siswa yang dipilih berhasil dipindahkan ke kelas tujuan.";
            elseif($_GET['msg'] == 'error_no_selection') echo "Gagal! Pastikan Anda memilih kelas tujuan dan mencentang minimal 1 siswa.";
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom mb-4">
    <div class="card-body-custom py-4">
        <form method="GET" class="row g-3 align-items-center">
            <div class="col-md-5">
                <label class="form-label fw-bold text-muted">1. Pilih Kelas Asal:</label>
                <select name="kelas_asal" class="form-select" onchange="this.form.submit()">
                    <option value="0">-- Pilih Kelas Asal --</option>
                    <?php foreach($kelas_list as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= $kelas_asal == $k['id'] ? 'selected' : '' ?>>Tingkat <?= $k['tingkat'] ?> - <?= htmlspecialchars($k['nama_kelas']) ?> <?= $k['nama_jurusan'] ? '('.$k['nama_jurusan'].')' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<?php if($kelas_asal > 0): ?>
<form method="POST" action="">
    <input type="hidden" name="kelas_asal" value="<?= $kelas_asal ?>">
    <div class="card card-custom">
        <div class="card-body-custom">
            
            <div class="row bg-light p-3 rounded mb-4 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-bold text-primary">2. Pilih Kelas Tujuan:</label>
                    <select name="kelas_tujuan" class="form-select border-primary" required>
                        <option value="">-- Pilih Kelas Tujuan --</option>
                        <?php foreach($kelas_list as $k): 
                            // Disable if same as asal
                            if($k['id'] == $kelas_asal) continue;
                        ?>
                            <option value="<?= $k['id'] ?>">Tingkat <?= $k['tingkat'] ?> - <?= htmlspecialchars($k['nama_kelas']) ?> <?= $k['nama_jurusan'] ? '('.$k['nama_jurusan'].')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-7 text-md-end mt-3 mt-md-0">
                    <button type="submit" name="proses_pindah" class="btn btn-primary fw-bold" onclick="return confirm('Proses perpindahan kelas akan merubah Kelas saat ini untuk siswa yang dicentang. Lanjutkan?')">
                        <i class="fas fa-exchange-alt me-1"></i> Proses Pindah Kelas
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th width="5%" class="text-center">
                                <input class="form-check-input" type="checkbox" id="checkAll">
                            </th>
                            <th width="5%">No</th>
                            <th>NISN</th>
                            <th>Nama Lengkap</th>
                            <th>L/P</th>
                            <th>Status Lulus</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($result->num_rows > 0): $no = 1; while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td class="text-center">
                                <input class="form-check-input check-item" type="checkbox" name="siswa_id[]" value="<?= $row['id'] ?>">
                            </td>
                            <td><?= $no++; ?></td>
                            <td><?= htmlspecialchars($row['nisn'] ?: '-'); ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($row['nama']); ?></td>
                            <td><?= htmlspecialchars($row['jenis_kelamin'] ?? '-'); ?></td>
                            <td>
                                <?php
                                    $st = $row['status_lulus'] ?? 'Belum Lulus';
                                    $b = 'bg-secondary';
                                    if($st == 'Lulus') $b = 'bg-success';
                                    if($st == 'Tidak Lulus') $b = 'bg-danger';
                                ?>
                                <span class="badge <?= $b ?> fs-6"><?= $st ?></span>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data siswa di kelas ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="alert alert-info mt-3">
                <i class="fas fa-info-circle me-2"></i>
                <b>Catatan:</b> Centang siswa yang ingin dinaikkan/dipindahkan. Nilai rapor dari kelas sebelumnya akan tetap tersimpan berdasarkan riwayat semester.
            </div>

        </div>
    </div>
</form>

<script>
document.getElementById('checkAll')?.addEventListener('change', function() {
    var checkboxes = document.querySelectorAll('.check-item');
    for (var checkbox of checkboxes) {
        checkbox.checked = this.checked;
    }
});
</script>
<?php endif; ?>

<?php include 'layouts/footer.php'; ?>
