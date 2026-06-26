<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru']);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$mapel = null;
$selected_kelas = [];

if ($id > 0) {
    $stmt = $koneksi->prepare("SELECT * FROM mapel WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $mapel = $stmt->get_result()->fetch_assoc();
    
    if (!$mapel) {
        header("Location: mapel.php");
        exit;
    }
    
    // Ambil kelas yang sudah dipilih
    $k_stmt = $koneksi->query("SELECT kelas_id FROM mapel_kelas WHERE mapel_id = $id");
    while($k = $k_stmt->fetch_assoc()) {
        $selected_kelas[] = $k['kelas_id'];
    }
}

$is_guru = ($_SESSION['role'] == 'guru');
$guru_id = 0;
if ($is_guru) {
    // Ambil ID Guru
    $stmt_g = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmt_g->bind_param("i", $_SESSION['user_id']);
    $stmt_g->execute();
    $res_g = $stmt_g->get_result()->fetch_assoc();
    $guru_id = $res_g ? $res_g['id'] : 0;
    
    // Jika edit, pastikan guru_id mapel sesuai
    if ($id > 0 && (!$mapel || $mapel['guru_id'] != $guru_id)) {
        header("Location: mapel.php");
        exit;
    }
    // Jika tambah, guru tidak boleh menambah mapel
    if ($id <= 0) {
        header("Location: mapel.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($is_guru) {
        $kode_mapel = $mapel['kode_mapel'];
        $nama_mapel = $mapel['nama_mapel'];
        $final_guru_id = $mapel['guru_id'];
        $no_urut = (int)$mapel['no_urut'];
    } else {
        $kode_mapel = bersihkan_input($_POST['kode_mapel']);
        $nama_mapel = bersihkan_input($_POST['nama_mapel']);
        $final_guru_id = !empty($_POST['guru_id']) ? (int)$_POST['guru_id'] : NULL;
        $no_urut = isset($_POST['no_urut']) ? (int)$_POST['no_urut'] : 0;
    }
    $persen_tugas = (int)$_POST['persen_tugas'];
    $persen_uh = (int)$_POST['persen_uh'];
    $persen_uts = (int)$_POST['persen_uts'];
    $persen_uas = (int)$_POST['persen_uas'];
    $persen_absen = isset($_POST['persen_absen']) ? (int)$_POST['persen_absen'] : 0;
    $kkm = isset($_POST['kkm']) ? (int)$_POST['kkm'] : 75;
    $kelas_ids = isset($_POST['kelas_id']) ? $_POST['kelas_id'] : [];
    
    // Validasi persentase
    if (($persen_tugas + $persen_uh + $persen_uts + $persen_uas + $persen_absen) != 100) {
        $error = "Total persentase nilai (Tugas + UH + UTS + UAS + Kehadiran) harus persis 100%!";
    } else {
        if ($id > 0) {
            $stmt = $koneksi->prepare("UPDATE mapel SET kode_mapel=?, nama_mapel=?, guru_id=?, persen_tugas=?, persen_uh=?, persen_uts=?, persen_uas=?, persen_absen=?, kkm=?, no_urut=? WHERE id=?");
            $stmt->bind_param("ssiiiiiiiii", $kode_mapel, $nama_mapel, $final_guru_id, $persen_tugas, $persen_uh, $persen_uts, $persen_uas, $persen_absen, $kkm, $no_urut, $id);
            $stmt->execute();
            
            if (!$is_guru) {
                // Update mapel_kelas (hapus lama, insert baru)
                $koneksi->query("DELETE FROM mapel_kelas WHERE mapel_id = $id");
                // Insert kelas_id ke mapel_kelas
                if (!empty($kelas_ids)) {
                    $stmt_k = $koneksi->prepare("INSERT INTO mapel_kelas (mapel_id, kelas_id) VALUES (?, ?)");
                    foreach ($kelas_ids as $k_id) {
                        $stmt_k->bind_param("ii", $id, $k_id);
                        $stmt_k->execute();
                    }
                }
            }
        } else {
            $stmt = $koneksi->prepare("INSERT INTO mapel (kode_mapel, nama_mapel, guru_id, persen_tugas, persen_uh, persen_uts, persen_uas, persen_absen, kkm, no_urut) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssiiiiiiii", $kode_mapel, $nama_mapel, $final_guru_id, $persen_tugas, $persen_uh, $persen_uts, $persen_uas, $persen_absen, $kkm, $no_urut);
            $stmt->execute();
            $mapel_id = $stmt->insert_id;
            
            // Insert kelas_id ke mapel_kelas
            if (!empty($kelas_ids)) {
                $stmt_k = $koneksi->prepare("INSERT INTO mapel_kelas (mapel_id, kelas_id) VALUES (?, ?)");
                foreach ($kelas_ids as $k_id) {
                    $stmt_k->bind_param("ii", $mapel_id, $k_id);
                    $stmt_k->execute();
                }
            }
        }
        
        header("Location: mapel.php?msg=" . ($id > 0 ? "updated" : "added"));
        exit;
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Ambil data guru
$gurus = [];
$g_res = $koneksi->query("SELECT id, nama FROM guru ORDER BY nama");
while ($g = $g_res->fetch_assoc()) $gurus[] = $g;

// Ambil data kelas
$kelases = [];
$k_res = $koneksi->query("SELECT id, nama_kelas, tingkat FROM kelas ORDER BY tingkat, nama_kelas");
while ($k = $k_res->fetch_assoc()) $kelases[] = $k;
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold"><?= $id > 0 ? 'Edit' : 'Tambah' ?> Mata Pelajaran</h3>
    <a href="mapel.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
</div>

<?php if(isset($error)): ?>
    <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body-custom">
        <form method="POST" id="mapelForm">
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">Kode Mapel *</label>
                    <input type="text" name="kode_mapel" class="form-control" required value="<?= htmlspecialchars($mapel['kode_mapel'] ?? '') ?>" placeholder="Cth: MAT-10" <?= $is_guru ? 'disabled' : '' ?>>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nama Mata Pelajaran *</label>
                    <input type="text" name="nama_mapel" class="form-control" required value="<?= htmlspecialchars($mapel['nama_mapel'] ?? '') ?>" placeholder="Cth: Matematika Wajib" <?= $is_guru ? 'disabled' : '' ?>>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Nomor Urut Mapel *</label>
                    <input type="number" name="no_urut" class="form-control" required value="<?= htmlspecialchars($mapel['no_urut'] ?? '0') ?>" placeholder="Cth: 1" <?= $is_guru ? 'disabled' : '' ?>>
                </div>
                
                <div class="col-md-12 mb-4">
                    <label class="form-label">Guru Pengampu</label>
                    <select name="guru_id" class="form-select" <?= $is_guru ? 'disabled' : '' ?>>
                        <option value="">-- Pilih Guru --</option>
                        <?php foreach($gurus as $g): ?>
                            <option value="<?= $g['id'] ?>" <?= ($mapel['guru_id'] ?? '') == $g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 mb-2">
                    <h5 class="text-primary border-bottom pb-2">Pilih Kelas yang Mendapat Mapel Ini</h5>
                </div>
                <div class="col-12 mb-4">
                    <div class="row">
                        <?php foreach($kelases as $k): ?>
                        <div class="col-md-3 col-sm-4 col-6 mb-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="kelas_id[]" value="<?= $k['id'] ?>" id="kelas<?= $k['id'] ?>" <?= in_array($k['id'], $selected_kelas) ? 'checked' : '' ?> <?= $is_guru ? 'disabled' : '' ?>>
                                <label class="form-check-label" for="kelas<?= $k['id'] ?>">
                                    <?= htmlspecialchars($k['nama_kelas']) ?> <span class="badge bg-light text-dark ms-1">Kls <?= $k['tingkat'] ?></span>
                                </label>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="col-12 mb-2">
                    <h5 class="text-primary border-bottom pb-2">Pengaturan Bobot Penilaian (%)</h5>
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label">Bobot Tugas</label>
                    <input type="number" name="persen_tugas" id="p_tugas" class="form-control bobot-input" required min="0" max="100" value="<?= $mapel['persen_tugas'] ?? 20 ?>">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label">Bobot UH</label>
                    <input type="number" name="persen_uh" id="p_uh" class="form-control bobot-input" required min="0" max="100" value="<?= $mapel['persen_uh'] ?? 20 ?>">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label">Bobot UTS</label>
                    <input type="number" name="persen_uts" id="p_uts" class="form-control bobot-input" required min="0" max="100" value="<?= $mapel['persen_uts'] ?? 30 ?>">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label">Bobot UAS</label>
                    <input type="number" name="persen_uas" id="p_uas" class="form-control bobot-input" required min="0" max="100" value="<?= $mapel['persen_uas'] ?? 30 ?>">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label">Bobot Kehadiran</label>
                    <input type="number" name="persen_absen" id="p_absen" class="form-control bobot-input" required min="0" max="100" value="<?= $mapel['persen_absen'] ?? 0 ?>">
                </div>
                
                <div class="col-12 mb-3">
                    <div class="alert alert-info py-2" id="bobot-alert">Total Bobot: <strong id="total-bobot">100</strong>%</div>
                </div>

                <div class="col-12 mb-2 mt-2">
                    <h5 class="text-primary border-bottom pb-2">Kriteria Ketuntasan Minimal (KKM)</h5>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Nilai KKM</label>
                    <input type="number" name="kkm" id="kkm" class="form-control" required min="0" max="100" value="<?= $mapel['kkm'] ?? 75 ?>">
                </div>
            </div>

            <hr>
            <div class="text-end">
                <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save me-1"></i> Simpan Mapel</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.querySelectorAll('.bobot-input').forEach(input => {
        input.addEventListener('input', function() {
            let t = parseInt(document.getElementById('p_tugas').value) || 0;
            let uh = parseInt(document.getElementById('p_uh').value) || 0;
            let u1 = parseInt(document.getElementById('p_uts').value) || 0;
            let u2 = parseInt(document.getElementById('p_uas').value) || 0;
            let ab = parseInt(document.getElementById('p_absen').value) || 0;
            let total = t + uh + u1 + u2 + ab;
            let tb = document.getElementById('total-bobot');
            let alertBox = document.getElementById('bobot-alert');
            
            tb.innerText = total;
            
            if (total !== 100) {
                alertBox.className = "alert alert-danger py-2";
                alertBox.innerHTML = `Total Bobot: <strong id="total-bobot">${total}</strong>% (Harus pas 100%)`;
            } else {
                alertBox.className = "alert alert-success py-2";
                alertBox.innerHTML = `Total Bobot: <strong id="total-bobot">${total}</strong>% (Valid)`;
            }
        });
    });

    document.getElementById('mapelForm').addEventListener('submit', function(e) {
        let t = parseInt(document.getElementById('p_tugas').value) || 0;
        let uh = parseInt(document.getElementById('p_uh').value) || 0;
        let u1 = parseInt(document.getElementById('p_uts').value) || 0;
        let u2 = parseInt(document.getElementById('p_uas').value) || 0;
        let ab = parseInt(document.getElementById('p_absen').value) || 0;
        if ((t + uh + u1 + u2 + ab) !== 100) {
            e.preventDefault();
            alert("Gagal menyimpan! Total bobot nilai harus 100%.");
        }
    });
</script>

<?php include 'layouts/footer.php'; ?>
