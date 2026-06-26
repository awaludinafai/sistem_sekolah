<?php
require_once 'koneksi.php';
cek_akses(['guru']);

// Ambil ID Guru
$stmt_guru = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
$stmt_guru->bind_param("i", $_SESSION['user_id']);
$stmt_guru->execute();
$guru = $stmt_guru->get_result()->fetch_assoc();

if (!$guru) {
    include 'layouts/header.php';
    include 'layouts/sidebar.php';
    echo "<div class='alert alert-warning m-4'>Akun Anda belum ditautkan dengan data Guru.</div>";
    include 'layouts/footer.php';
    exit;
}

$guru_id = $guru['id'];

// Ambil daftar ekskul binaan
$ekskul_binaan = [];
$res_ekskul = $koneksi->query("SELECT * FROM ekskul WHERE pembina_id = $guru_id");
while($e = $res_ekskul->fetch_assoc()) {
    $ekskul_binaan[] = $e;
}

if (count($ekskul_binaan) == 0) {
    include 'layouts/header.php';
    include 'layouts/sidebar.php';
    echo "<div class='alert alert-info m-4'><i class='fas fa-info-circle me-2'></i> Anda belum ditetapkan sebagai Pembina untuk ekstrakurikuler apa pun.</div>";
    include 'layouts/footer.php';
    exit;
}

$active_ekskul_id = isset($_GET['id']) ? (int)$_GET['id'] : $ekskul_binaan[0]['id'];
$active_ekskul = null;
foreach ($ekskul_binaan as $e) {
    if ($e['id'] == $active_ekskul_id) {
        $active_ekskul = $e;
        break;
    }
}
if (!$active_ekskul) $active_ekskul = $ekskul_binaan[0];

// Proses Update Format Penilaian
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_format'])) {
    $format = bersihkan_input($_POST['format_penilaian']);
    $koneksi->query("UPDATE ekskul SET format_penilaian = '$format' WHERE id = $active_ekskul_id");
    header("Location: ekskul_binaan.php?id=$active_ekskul_id&msg=format_updated");
    exit;
}

// Proses Simpan Absensi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_absensi'])) {
    $tanggal = bersihkan_input($_POST['tanggal']);
    
    if (isset($_POST['status']) && is_array($_POST['status'])) {
        foreach ($_POST['status'] as $siswa_id => $status) {
            $siswa_id = (int)$siswa_id;
            $status = bersihkan_input($status);
            $keterangan = bersihkan_input($_POST['keterangan'][$siswa_id] ?? '');
            
            $stmt = $koneksi->prepare("INSERT INTO ekskul_absensi (ekskul_id, siswa_id, tanggal, status, keterangan) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status=?, keterangan=?");
            $stmt->bind_param("iisssss", $active_ekskul_id, $siswa_id, $tanggal, $status, $keterangan, $status, $keterangan);
            $stmt->execute();
        }
    }
    header("Location: ekskul_binaan.php?id=$active_ekskul_id&tab=absensi&msg=absensi_saved&tgl=$tanggal");
    exit;
}

// Proses Simpan Nilai
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_nilai'])) {
    $semester = (int)$_POST['semester'];
    $tahun_ajaran = bersihkan_input($_POST['tahun_ajaran']);
    
    if (isset($_POST['nilai']) && is_array($_POST['nilai'])) {
        foreach ($_POST['nilai'] as $siswa_id => $nilai) {
            $siswa_id = (int)$siswa_id;
            $nilai = bersihkan_input($nilai);
            $catatan = bersihkan_input($_POST['catatan'][$siswa_id] ?? '');
            
            $stmt = $koneksi->prepare("INSERT INTO ekskul_nilai (ekskul_id, siswa_id, semester, tahun_ajaran, nilai, catatan_pembina) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE nilai=?, catatan_pembina=?");
            $stmt->bind_param("iiisssss", $active_ekskul_id, $siswa_id, $semester, $tahun_ajaran, $nilai, $catatan, $nilai, $catatan);
            $stmt->execute();
        }
    }
    header("Location: ekskul_binaan.php?id=$active_ekskul_id&tab=nilai&msg=nilai_saved&smt=$semester&ta=$tahun_ajaran");
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Ambil anggota
$query_anggota = "SELECT s.id, s.nama, s.nisn, k.nama_kelas 
                  FROM ekskul_siswa es 
                  JOIN siswa s ON es.siswa_id = s.id 
                  LEFT JOIN kelas k ON s.kelas_id = k.id 
                  WHERE es.ekskul_id = $active_ekskul_id 
                  ORDER BY k.tingkat ASC, k.nama_kelas ASC, s.nama ASC";
$anggota_res = $koneksi->query($query_anggota);
$anggota = [];
while($a = $anggota_res->fetch_assoc()) $anggota[] = $a;

$active_tab = $_GET['tab'] ?? 'anggota';

// Data Absensi Form
$tgl_absen = $_GET['tgl'] ?? date('Y-m-d');
$absensi_data = [];
$res_absen = $koneksi->query("SELECT * FROM ekskul_absensi WHERE ekskul_id=$active_ekskul_id AND tanggal='$tgl_absen'");
while($ab = $res_absen->fetch_assoc()) {
    $absensi_data[$ab['siswa_id']] = $ab;
}

// Data Nilai Form
$smt_nilai = $_GET['smt'] ?? $semester_aktif;
$ta_nilai = $_GET['ta'] ?? $tahun_ajaran_aktif;
$nilai_data = [];
$res_nilai = $koneksi->query("SELECT * FROM ekskul_nilai WHERE ekskul_id=$active_ekskul_id AND semester=$smt_nilai AND tahun_ajaran='$ta_nilai'");
while($nl = $res_nilai->fetch_assoc()) {
    $nilai_data[$nl['siswa_id']] = $nl;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Ekskul Binaan</h3>
    <select class="form-select w-auto fw-bold text-primary border-primary" onchange="window.location='?id='+this.value">
        <?php foreach($ekskul_binaan as $e): ?>
            <option value="<?= $e['id'] ?>" <?= $active_ekskul_id == $e['id'] ? 'selected' : '' ?>><?= htmlspecialchars($e['nama_ekskul']) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php 
            if($_GET['msg'] == 'format_updated') echo "Format penilaian berhasil diperbarui.";
            elseif($_GET['msg'] == 'absensi_saved') echo "Data absensi berhasil disimpan.";
            elseif($_GET['msg'] == 'nilai_saved') echo "Data penilaian berhasil disimpan.";
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom mb-4 border-0 shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold mb-1 text-primary"><?= htmlspecialchars($active_ekskul['nama_ekskul']) ?></h4>
                <p class="text-muted mb-0"><i class="fas fa-users me-1"></i> Total Anggota: <?= count($anggota) ?> Siswa</p>
            </div>
            <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#formatModal">
                <i class="fas fa-cog me-1"></i> Format Penilaian: <?= htmlspecialchars($active_ekskul['format_penilaian'] ?: 'Angka') ?>
            </button>
        </div>
    </div>
</div>

<div class="card card-custom border-0 shadow-sm h-100">
    <div class="card-header bg-white border-0 pt-4 pb-0">
        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link fw-bold <?= $active_tab == 'anggota' ? 'active' : '' ?>" href="?id=<?= $active_ekskul_id ?>&tab=anggota">Anggota</a>
            </li>
            <li class="nav-item">
                <a class="nav-link fw-bold <?= $active_tab == 'absensi' ? 'active' : '' ?>" href="?id=<?= $active_ekskul_id ?>&tab=absensi">Absensi Rutin</a>
            </li>
            <li class="nav-item">
                <a class="nav-link fw-bold <?= $active_tab == 'nilai' ? 'active' : '' ?>" href="?id=<?= $active_ekskul_id ?>&tab=nilai">Penilaian (Rapor)</a>
            </li>
        </ul>
    </div>
    <div class="card-body-custom pt-4">
        
        <?php if($active_tab == 'anggota'): ?>
            <div class="d-flex justify-content-end mb-3">
                <a href="ekskul_anggota.php?id=<?= $active_ekskul_id ?>" class="btn btn-success"><i class="fas fa-user-plus me-1"></i> Kelola Anggota</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th width="5%">No</th>
                            <th>NISN</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($anggota) > 0): $no=1; foreach($anggota as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row['nisn'] ?: '-') ?></td>
                            <td class="fw-bold text-primary"><?= htmlspecialchars($row['nama']) ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($row['nama_kelas'] ?? '-') ?></span></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada anggota.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif($active_tab == 'absensi'): ?>
            <form method="GET" class="row bg-light p-3 rounded mb-4 align-items-end g-3">
                <input type="hidden" name="id" value="<?= $active_ekskul_id ?>">
                <input type="hidden" name="tab" value="absensi">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Pilih Tanggal Kegiatan:</label>
                    <input type="date" name="tgl" class="form-control border-primary" value="<?= htmlspecialchars($tgl_absen) ?>" onchange="this.form.submit()">
                </div>
            </form>

            <form method="POST">
                <input type="hidden" name="tanggal" value="<?= htmlspecialchars($tgl_absen) ?>">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th width="5%">No</th>
                                <th>Nama Siswa</th>
                                <th width="35%">Status Kehadiran</th>
                                <th width="35%">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($anggota) > 0): $no=1; foreach($anggota as $row): 
                                $s_id = $row['id'];
                                $status = $absensi_data[$s_id]['status'] ?? 'Hadir';
                                $ket = $absensi_data[$s_id]['keterangan'] ?? '';
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($row['nama']) ?> <br><small class="text-muted"><?= htmlspecialchars($row['nama_kelas']) ?></small></td>
                                <td>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="status[<?= $s_id ?>]" value="Hadir" <?= $status=='Hadir'?'checked':'' ?>>
                                            <label class="form-check-label text-success">Hadir</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="status[<?= $s_id ?>]" value="Sakit" <?= $status=='Sakit'?'checked':'' ?>>
                                            <label class="form-check-label text-warning">Sakit</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="status[<?= $s_id ?>]" value="Izin" <?= $status=='Izin'?'checked':'' ?>>
                                            <label class="form-check-label text-info">Izin</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="status[<?= $s_id ?>]" value="Alpa" <?= $status=='Alpa'?'checked':'' ?>>
                                            <label class="form-check-label text-danger">Alpa</label>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <input type="text" name="keterangan[<?= $s_id ?>]" class="form-control form-control-sm" value="<?= htmlspecialchars($ket) ?>" placeholder="Opsional...">
                                </td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada anggota.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if(count($anggota) > 0): ?>
                <div class="text-end mt-3">
                    <button type="submit" name="simpan_absensi" class="btn btn-primary px-4 fw-bold"><i class="fas fa-save me-2"></i> Simpan Absensi</button>
                </div>
                <?php endif; ?>
            </form>

        <?php elseif($active_tab == 'nilai'): ?>
            <form method="GET" class="row bg-light p-3 rounded mb-4 align-items-end g-3">
                <input type="hidden" name="id" value="<?= $active_ekskul_id ?>">
                <input type="hidden" name="tab" value="nilai">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Semester:</label>
                    <select name="smt" class="form-select border-primary" onchange="this.form.submit()">
                        <option value="1" <?= $smt_nilai == 1 ? 'selected' : '' ?>>1 (Ganjil)</option>
                        <option value="2" <?= $smt_nilai == 2 ? 'selected' : '' ?>>2 (Genap)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Tahun Ajaran:</label>
                    <select name="ta" class="form-select border-primary" onchange="this.form.submit()">
                        <?php
                        $ta_res = $koneksi->query("SELECT DISTINCT tahun_ajaran FROM tahun_pelajaran ORDER BY tahun_ajaran DESC");
                        while($t = $ta_res->fetch_assoc()):
                            $sel = ($ta_nilai == $t['tahun_ajaran']) ? 'selected' : '';
                        ?>
                            <option value="<?= htmlspecialchars($t['tahun_ajaran']) ?>" <?= $sel ?>><?= htmlspecialchars($t['tahun_ajaran']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </form>

            <form method="POST">
                <input type="hidden" name="semester" value="<?= htmlspecialchars($smt_nilai) ?>">
                <input type="hidden" name="tahun_ajaran" value="<?= htmlspecialchars($ta_nilai) ?>">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th width="5%">No</th>
                                <th>Nama Siswa</th>
                                <th width="20%">Nilai <br><small class="text-primary fw-normal">(Format: <?= htmlspecialchars($active_ekskul['format_penilaian'] ?: 'Angka') ?>)</small></th>
                                <th width="40%">Catatan Pembina (Tampil di Rapor)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($anggota) > 0): $no=1; foreach($anggota as $row): 
                                $s_id = $row['id'];
                                $nilai = $nilai_data[$s_id]['nilai'] ?? '';
                                $catatan = $nilai_data[$s_id]['catatan_pembina'] ?? '';
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($row['nama']) ?> <br><small class="text-muted"><?= htmlspecialchars($row['nama_kelas']) ?></small></td>
                                <td>
                                    <input type="text" name="nilai[<?= $s_id ?>]" class="form-control fw-bold text-center" value="<?= htmlspecialchars($nilai) ?>" required>
                                </td>
                                <td>
                                    <textarea name="catatan[<?= $s_id ?>]" class="form-control form-control-sm" rows="2" placeholder="Catatan perkembangan siswa..."><?= htmlspecialchars($catatan) ?></textarea>
                                </td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada anggota.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if(count($anggota) > 0): ?>
                <div class="text-end mt-3">
                    <button type="submit" name="simpan_nilai" class="btn btn-primary px-4 fw-bold"><i class="fas fa-save me-2"></i> Simpan Penilaian</button>
                </div>
                <?php endif; ?>
            </form>

        <?php endif; ?>
    </div>
</div>

<!-- Modal Format Penilaian -->
<div class="modal fade" id="formatModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Setting Format Penilaian</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-start">
                <div class="alert alert-info">Format penilaian adalah petunjuk teks yang muncul di kolom input nilai. Nilai yang disimpan berupa teks bebas, sehingga Anda bisa menggunakan Angka (85, 90) maupun Huruf (A, B, Sangat Baik).</div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Format Penilaian yang dianjurkan</label>
                    <input type="text" name="format_penilaian" class="form-control" value="<?= htmlspecialchars($active_ekskul['format_penilaian']) ?>" placeholder="Contoh: A, B, C atau Sangat Baik, Baik, Cukup" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="update_format" class="btn btn-primary">Simpan Format</button>
            </div>
        </form>
    </div>
</div>

<style>
.nav-tabs .nav-link {
    color: #6c757d;
    border: none;
    border-bottom: 3px solid transparent;
    padding: 0.75rem 1.5rem;
}
.nav-tabs .nav-link:hover {
    border-color: transparent;
    color: #0d6efd;
}
.nav-tabs .nav-link.active {
    color: #0d6efd;
    background: transparent;
    border-color: transparent;
    border-bottom: 3px solid #0d6efd;
}
</style>

<?php include 'layouts/footer.php'; ?>
