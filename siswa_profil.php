<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru', 'siswa']);

if (!isset($_GET['id'])) {
    header("Location: siswa.php");
    exit;
}

$id = (int)$_GET['id'];

// Pastikan siswa hanya bisa melihat profilnya sendiri (jika rolenya siswa)
if ($_SESSION['role'] == 'siswa') {
    // Ambil id siswa dari user_id
    $stmt = $koneksi->prepare("SELECT id FROM siswa WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $siswa_login = $stmt->get_result()->fetch_assoc();
    
    if (!$siswa_login || $siswa_login['id'] != $id) {
        header("Location: index.php");
        exit;
    }
}

$query = "
    SELECT s.*, k.nama_kelas, k.tingkat, j.nama_jurusan 
    FROM siswa s 
    LEFT JOIN kelas k ON s.kelas_id = k.id 
    LEFT JOIN jurusan j ON k.jurusan_id = j.id
    WHERE s.id = ?
";
$stmt = $koneksi->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();

if (!$siswa) {
    echo "<script>alert('Data siswa tidak ditemukan!'); window.location='siswa.php';</script>";
    exit;
}

// Handler untuk upload dokumen dari siswa / admin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_dokumen'])) {
    $doc_type = bersihkan_input($_POST['doc_type']);
    $valid_types = ['doc_kk', 'doc_akte', 'doc_ktp_ayah', 'doc_ktp_ibu', 'doc_ijazah', 'doc_skl', 'photo'];
    
    if (in_array($doc_type, $valid_types)) {
        $upload_dir = 'uploads/siswa/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        if (isset($_FILES['file_dokumen']) && $_FILES['file_dokumen']['error'] == 0) {
            $file_key = $doc_type;
            $filename = $_FILES['file_dokumen']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            $allowed_exts = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
            if ($doc_type === 'photo') {
                $allowed_exts = ['jpg', 'jpeg', 'png'];
            }
            
            if (!in_array($ext, $allowed_exts)) {
                header("Location: siswa_profil.php?id=$id&msg=invalid_file_type");
                exit;
            }
            
            $subfolder = date('Y/m');
            $upload_dir_sub = $upload_dir . $subfolder . '/';
            if (!is_dir($upload_dir_sub)) mkdir($upload_dir_sub, 0777, true);
            
            $name = $subfolder . '/' . time() . '_' . uniqid() . '_' . $file_key . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", $filename);
            
            if (move_uploaded_file($_FILES['file_dokumen']['tmp_name'], $upload_dir . $name)) {
                // Hapus berkas lama jika ada
                $old_file = $siswa[$doc_type] ?? '';
                if (!empty($old_file) && file_exists($upload_dir . $old_file)) {
                    @unlink($upload_dir . $old_file);
                }
                
                // Update di database
                $stmt_up = $koneksi->prepare("UPDATE siswa SET $doc_type = ? WHERE id = ?");
                $stmt_up->bind_param("si", $name, $id);
                $stmt_up->execute();
                
                header("Location: siswa_profil.php?id=$id&msg=upload_success");
                exit;
            } else {
                header("Location: siswa_profil.php?id=$id&msg=upload_failed");
                exit;
            }
        }
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Profil Siswa</h3>
    <a href="siswa.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
</div>

<?php if (isset($_GET['msg'])): ?>
    <?php if ($_GET['msg'] == 'upload_success'): ?>
        <div class="alert alert-success border-0 shadow-sm alert-dismissible fade show mb-4">
            <i class="fas fa-check-circle me-1"></i> Dokumen/Foto berhasil diunggah dan disimpan!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php elseif ($_GET['msg'] == 'upload_failed'): ?>
        <div class="alert alert-danger border-0 shadow-sm alert-dismissible fade show mb-4">
            <i class="fas fa-exclamation-circle me-1"></i> Gagal mengunggah dokumen. Silakan periksa ukuran file atau format berkas.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php elseif ($_GET['msg'] == 'invalid_file_type'): ?>
        <div class="alert alert-danger border-0 shadow-sm alert-dismissible fade show mb-4">
            <i class="fas fa-exclamation-circle me-1"></i> Format berkas tidak didukung! Format yang diperbolehkan: PDF, JPG, JPEG, PNG, DOC, DOCX (untuk foto profil hanya JPG, JPEG, PNG).
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
<?php endif; ?>

<div class="row">
    <!-- Kolom Kiri: Foto & Info Singkat -->
    <div class="col-md-4 mb-4">
        <div class="card card-custom text-center border-0 shadow-sm h-100">
            <div class="card-body-custom pt-5">
                <div class="mb-2">
                    <?php if($siswa['photo'] && file_exists('uploads/siswa/'.$siswa['photo'])): ?>
                        <img src="uploads/siswa/<?= htmlspecialchars($siswa['photo']) ?>" alt="Foto" class="rounded-circle shadow" style="width: 150px; height: 150px; object-fit: cover; border: 4px solid #fff;">
                    <?php else: ?>
                        <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center shadow" style="width: 150px; height: 150px; border: 4px solid #fff; font-size: 4rem;">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php endif; ?>
                </div>
                
                <form method="POST" enctype="multipart/form-data" class="d-print-none mb-3">
                    <input type="hidden" name="doc_type" value="photo">
                    <div class="input-group input-group-sm mx-auto" style="max-width: 220px;">
                        <input type="file" name="file_dokumen" class="form-control" required style="font-size: 11px;">
                        <button type="submit" name="upload_dokumen" class="btn btn-primary" title="Unggah Foto"><i class="fas fa-upload"></i></button>
                    </div>
                </form>
                
                <h4 class="fw-bold mb-1"><?= htmlspecialchars($siswa['nama']) ?></h4>
                <p class="text-muted mb-3">NISN: <?= htmlspecialchars($siswa['nisn'] ?: '-') ?></p>
                
                <div class="d-flex justify-content-center mb-4">
                    <span class="badge bg-primary rounded-pill px-3 py-2 me-2" style="font-size: 0.9rem;">
                        <i class="fas fa-chalkboard-teacher me-1"></i> <?= htmlspecialchars($siswa['nama_kelas'] ?? 'Belum Diatur') ?> <?= $siswa['nama_jurusan'] ? ' - ' . htmlspecialchars($siswa['nama_jurusan']) : '' ?>
                    </span>
                    <span class="badge <?= ($siswa['jenis_kelamin'] == 'Laki-laki' || $siswa['jenis_kelamin'] == 'L') ? 'bg-info' : 'bg-danger' ?> rounded-pill px-3 py-2 me-2" style="font-size: 0.9rem;">
                        <i class="fas <?= ($siswa['jenis_kelamin'] == 'Laki-laki' || $siswa['jenis_kelamin'] == 'L') ? 'fa-mars' : 'fa-venus' ?> me-1"></i> <?= htmlspecialchars($siswa['jenis_kelamin'] ?: '-') ?>
                    </span>
                    <?php 
                        $st = $siswa['status_lulus'] ?? 'Belum Lulus';
                        $b = 'bg-secondary';
                        if($st == 'Lulus') $b = 'bg-success';
                        if($st == 'Tidak Lulus') $b = 'bg-danger';
                    ?>
                    <span class="badge <?= $b ?> rounded-pill px-3 py-2" style="font-size: 0.9rem;">
                        <i class="fas fa-graduation-cap me-1"></i> <?= $st ?>
                    </span>
                    <?php if(($siswa['is_beasiswa'] ?? 'Tidak') == 'Ya'): ?>
                    <span class="badge bg-warning text-dark rounded-pill px-3 py-2 ms-2" style="font-size: 0.9rem;" title="<?= htmlspecialchars($siswa['jenis_beasiswa'] ?: 'Penerima Beasiswa') ?>">
                        <i class="fas fa-award me-1"></i> Beasiswa
                    </span>
                    <?php endif; ?>
                </div>

                <ul class="list-group list-group-flush text-start mt-4">
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span class="text-muted"><i class="fas fa-phone-alt me-2"></i> No. HP</span>
                        <span class="fw-medium"><?= htmlspecialchars($siswa['no_hp'] ?: '-') ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span class="text-muted"><i class="fas fa-envelope me-2"></i> Email</span>
                        <span class="fw-medium"><?= htmlspecialchars($siswa['email'] ?: '-') ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span class="text-muted"><i class="fas fa-ruler-vertical me-2"></i> Tinggi Badan</span>
                        <span class="fw-medium"><?= htmlspecialchars($siswa['tinggi_badan'] ?: '-') ?> cm</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span class="text-muted"><i class="fas fa-weight me-2"></i> Berat Badan</span>
                        <span class="fw-medium"><?= htmlspecialchars($siswa['berat_badan'] ?: '-') ?> kg</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span class="text-muted"><i class="fas fa-tape me-2"></i> Lingkar Kepala</span>
                        <span class="fw-medium"><?= htmlspecialchars($siswa['lingkar_kepala'] ?: '-') ?> cm</span>
                    </li>
                </ul>

                <div class="mt-4">
                    <a href="siswa_cetak.php?id=<?= $siswa['id'] ?>" class="btn btn-warning text-white w-100 rounded-pill mb-2" target="_blank">
                        <i class="fas fa-print me-1"></i> Cetak Biodata
                    </a>
                    <a href="transkrip.php?id=<?= $siswa['id'] ?>" class="btn btn-success text-white w-100 rounded-pill mb-2">
                        <i class="fas fa-file-contract me-1"></i> Transkrip Nilai
                    </a>
                    <a href="nilai_siswa.php?siswa_id=<?= $siswa['id'] ?>" class="btn btn-primary text-white w-100 rounded-pill mb-2">
                        <i class="fas fa-file-alt me-1"></i> Nilai Rapor
                    </a>
                    <?php if(in_array($_SESSION['role'], ['admin', 'kepsek', 'kurikulum'])): ?>
                        <a href="siswa_form.php?id=<?= $siswa['id'] ?>" class="btn btn-outline-primary w-100 rounded-pill">
                            <i class="fas fa-edit me-1"></i> Edit Data
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Detail Data -->
    <div class="col-md-8 mb-4">
        <div class="card card-custom border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 pb-0">
                <ul class="nav nav-tabs" id="profilTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold" id="pribadi-tab" data-bs-toggle="tab" data-bs-target="#pribadi" type="button" role="tab" aria-selected="true">Data Pribadi</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" id="ortu-tab" data-bs-toggle="tab" data-bs-target="#ortu" type="button" role="tab" aria-selected="false">Data Orang Tua</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" id="dokumen-tab" data-bs-toggle="tab" data-bs-target="#dokumen" type="button" role="tab" aria-selected="false">Dokumen</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" id="jadwal-tab" data-bs-toggle="tab" data-bs-target="#jadwal" type="button" role="tab" aria-selected="false">Jadwal Pelajaran</button>
                    </li>
                </ul>
            </div>
            <div class="card-body-custom pt-4">
                <div class="tab-content" id="profilTabsContent">
                    
                    <!-- TAB DATA PRIBADI -->
                    <div class="tab-pane fade show active" id="pribadi" role="tabpanel" aria-labelledby="pribadi-tab">
                        <h5 class="fw-bold mb-3 text-primary border-bottom pb-2">Informasi Umum</h5>
                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">NISN</label>
                                <div class="fw-medium"><?= htmlspecialchars($siswa['nisn'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">NIS</label>
                                <div class="fw-medium"><?= htmlspecialchars($siswa['nis'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">NIK</label>
                                <div class="fw-medium"><?= htmlspecialchars($siswa['nik'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Tempat, Tanggal Lahir</label>
                                <div class="fw-medium">
                                    <?= htmlspecialchars($siswa['tempat_lahir'] ?: '-') ?>, 
                                    <?= $siswa['tanggal_lahir'] ? date('d-m-Y', strtotime($siswa['tanggal_lahir'])) : '-' ?>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Tahun Masuk</label>
                                <div class="fw-medium"><?= htmlspecialchars(($siswa['tahun_masuk'] ?? '') ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Tanggal Diterima</label>
                                <div class="fw-medium">
                                    <?= $siswa['tanggal_diterima'] ? date('d-m-Y', strtotime($siswa['tanggal_diterima'])) : '-' ?>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Agama</label>
                                <div class="fw-medium"><?= htmlspecialchars($siswa['agama'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Status Beasiswa</label>
                                <div class="fw-medium">
                                    <?= ($siswa['is_beasiswa'] ?? 'Tidak') == 'Ya' ? 'Penerima Beasiswa (' . htmlspecialchars($siswa['jenis_beasiswa'] ?: 'Umum') . ')' : 'Bukan Penerima Beasiswa' ?>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Asal Sekolah</label>
                                <div class="fw-medium"><?= htmlspecialchars($siswa['asal_sekolah'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Anak Ke</label>
                                <div class="fw-medium"><?= htmlspecialchars($siswa['anak_ke'] ?: '1') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Jumlah Saudara</label>
                                <div class="fw-medium">
                                    Kandung: <?= htmlspecialchars($siswa['jml_saudara_kandung'] ?: '0') ?>, 
                                    Tiri: <?= htmlspecialchars($siswa['jml_saudara_tiri'] ?: '0') ?>
                                </div>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="text-muted small">Alamat Lengkap (Sesuai KK)</label>
                                <div class="fw-medium"><?= nl2br(htmlspecialchars($siswa['alamat'] ?: '-')) ?></div>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="text-muted small">Alamat Domisili</label>
                                <div class="fw-medium"><?= nl2br(htmlspecialchars($siswa['alamat_domisili'] ?: '-')) ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB DATA ORANG TUA -->
                    <div class="tab-pane fade" id="ortu" role="tabpanel" aria-labelledby="ortu-tab">
                        <div class="accordion accordion-flush" id="accordionOrtu">
                            
                            <!-- DATA AYAH -->
                            <div class="accordion-item border rounded mb-3">
                                <h2 class="accordion-header" id="headingAyah">
                                    <button class="accordion-button fw-bold text-primary" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAyah" aria-expanded="true" aria-controls="collapseAyah">
                                        <i class="fas fa-male me-2"></i> Data Ayah
                                    </button>
                                </h2>
                                <div id="collapseAyah" class="accordion-collapse collapse show" aria-labelledby="headingAyah" data-bs-parent="#accordionOrtu">
                                    <div class="accordion-body">
                                        <div class="row">
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Nama</span><span class="fw-medium"><?= htmlspecialchars($siswa['nama_ayah'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Keterangan</span><span class="fw-medium"><?= htmlspecialchars($siswa['ket_ayah'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Tempat, Tanggal Lahir</span><span class="fw-medium"><?= htmlspecialchars($siswa['tmp_tgl_lahir_ayah'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Pendidikan</span><span class="fw-medium"><?= htmlspecialchars($siswa['pendidikan_ayah'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Pekerjaan</span><span class="fw-medium"><?= htmlspecialchars($siswa['pekerjaan_ayah'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Penghasilan</span><span class="fw-medium"><?= htmlspecialchars($siswa['penghasilan_ayah'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">No. HP</span><span class="fw-medium"><?= htmlspecialchars($siswa['no_hp_ayah'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Email</span><span class="fw-medium"><?= htmlspecialchars($siswa['email_ayah'] ?: '-') ?></span></div>
                                            <div class="col-12 mb-2"><span class="text-muted d-block small">Alamat</span><span class="fw-medium"><?= htmlspecialchars($siswa['alamat_ayah'] ?: '-') ?></span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- DATA IBU -->
                            <div class="accordion-item border rounded mb-3">
                                <h2 class="accordion-header" id="headingIbu">
                                    <button class="accordion-button collapsed fw-bold text-primary" type="button" data-bs-toggle="collapse" data-bs-target="#collapseIbu" aria-expanded="false" aria-controls="collapseIbu">
                                        <i class="fas fa-female me-2"></i> Data Ibu
                                    </button>
                                </h2>
                                <div id="collapseIbu" class="accordion-collapse collapse" aria-labelledby="headingIbu" data-bs-parent="#accordionOrtu">
                                    <div class="accordion-body">
                                        <div class="row">
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Nama</span><span class="fw-medium"><?= htmlspecialchars($siswa['nama_ibu'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Keterangan</span><span class="fw-medium"><?= htmlspecialchars($siswa['ket_ibu'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Tempat, Tanggal Lahir</span><span class="fw-medium"><?= htmlspecialchars($siswa['tmp_tgl_lahir_ibu'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Pendidikan</span><span class="fw-medium"><?= htmlspecialchars($siswa['pendidikan_ibu'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Pekerjaan</span><span class="fw-medium"><?= htmlspecialchars($siswa['pekerjaan_ibu'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Penghasilan</span><span class="fw-medium"><?= htmlspecialchars($siswa['penghasilan_ibu'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">No. HP</span><span class="fw-medium"><?= htmlspecialchars($siswa['no_hp_ibu'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Email</span><span class="fw-medium"><?= htmlspecialchars($siswa['email_ibu'] ?: '-') ?></span></div>
                                            <div class="col-12 mb-2"><span class="text-muted d-block small">Alamat</span><span class="fw-medium"><?= htmlspecialchars($siswa['alamat_ibu'] ?: '-') ?></span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- DATA WALI -->
                            <div class="accordion-item border rounded">
                                <h2 class="accordion-header" id="headingWali">
                                    <button class="accordion-button collapsed fw-bold text-primary" type="button" data-bs-toggle="collapse" data-bs-target="#collapseWali" aria-expanded="false" aria-controls="collapseWali">
                                        <i class="fas fa-user-friends me-2"></i> Data Wali
                                    </button>
                                </h2>
                                <div id="collapseWali" class="accordion-collapse collapse" aria-labelledby="headingWali" data-bs-parent="#accordionOrtu">
                                    <div class="accordion-body">
                                        <div class="row">
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Nama</span><span class="fw-medium"><?= htmlspecialchars($siswa['nama_wali'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Tempat, Tanggal Lahir</span><span class="fw-medium"><?= htmlspecialchars($siswa['tmp_tgl_lahir_wali'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Pendidikan</span><span class="fw-medium"><?= htmlspecialchars($siswa['pendidikan_wali'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Pekerjaan</span><span class="fw-medium"><?= htmlspecialchars($siswa['pekerjaan_wali'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Penghasilan</span><span class="fw-medium"><?= htmlspecialchars($siswa['penghasilan_wali'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">No. HP</span><span class="fw-medium"><?= htmlspecialchars($siswa['no_hp_wali'] ?: '-') ?></span></div>
                                            <div class="col-md-6 mb-2"><span class="text-muted d-block small">Email</span><span class="fw-medium"><?= htmlspecialchars($siswa['email_wali'] ?: '-') ?></span></div>
                                            <div class="col-12 mb-2"><span class="text-muted d-block small">Alamat</span><span class="fw-medium"><?= htmlspecialchars($siswa['alamat_wali'] ?: '-') ?></span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- TAB DOKUMEN -->
                    <div class="tab-pane fade" id="dokumen" role="tabpanel" aria-labelledby="dokumen-tab">
                        <div class="row g-4">
                            <!-- Kartu Keluarga (KK) -->
                            <div class="col-md-6 col-lg-4">
                                <div class="border rounded p-3 text-center h-100 bg-light shadow-sm d-flex flex-column justify-content-between">
                                    <div>
                                        <i class="fas fa-users text-info fs-1 mb-3 mt-2"></i>
                                        <h6 class="fw-bold">Kartu Keluarga (KK)</h6>
                                        <?php if(!empty($siswa['doc_kk']) && file_exists('uploads/siswa/'.$siswa['doc_kk'])): ?>
                                            <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_kk']) ?>" target="_blank" class="btn btn-sm btn-info text-white rounded-pill mt-2 w-100">
                                                <i class="fas fa-eye me-1"></i> Lihat Dokumen
                                            </a>
                                            <?php if($_SESSION['role'] == 'admin'): ?>
                                                <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_kk']) ?>" download class="btn btn-sm btn-outline-info rounded-pill mt-1 w-100">
                                                    <i class="fas fa-download me-1"></i> Download
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <p class="text-muted small mt-2 mb-0">Belum ada dokumen</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-3 pt-2 border-top">
                                        <form method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-1">
                                            <input type="hidden" name="doc_type" value="doc_kk">
                                            <input type="file" name="file_dokumen" class="form-control form-control-sm" required style="font-size: 11px;">
                                            <button type="submit" name="upload_dokumen" class="btn btn-sm btn-outline-primary" title="Unggah KK"><i class="fas fa-upload"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Akte Kelahiran -->
                            <div class="col-md-6 col-lg-4">
                                <div class="border rounded p-3 text-center h-100 bg-light shadow-sm d-flex flex-column justify-content-between">
                                    <div>
                                        <i class="fas fa-baby text-warning fs-1 mb-3 mt-2"></i>
                                        <h6 class="fw-bold">Akte Kelahiran</h6>
                                        <?php if(!empty($siswa['doc_akte']) && file_exists('uploads/siswa/'.$siswa['doc_akte'])): ?>
                                            <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_akte']) ?>" target="_blank" class="btn btn-sm btn-warning text-white rounded-pill mt-2 w-100">
                                                <i class="fas fa-eye me-1"></i> Lihat Dokumen
                                            </a>
                                            <?php if($_SESSION['role'] == 'admin'): ?>
                                                <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_akte']) ?>" download class="btn btn-sm btn-outline-warning rounded-pill mt-1 w-100">
                                                    <i class="fas fa-download me-1"></i> Download
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <p class="text-muted small mt-2 mb-0">Belum ada dokumen</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-3 pt-2 border-top">
                                        <form method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-1">
                                            <input type="hidden" name="doc_type" value="doc_akte">
                                            <input type="file" name="file_dokumen" class="form-control form-control-sm" required style="font-size: 11px;">
                                            <button type="submit" name="upload_dokumen" class="btn btn-sm btn-outline-primary" title="Unggah Akte"><i class="fas fa-upload"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- KTP Ayah -->
                            <div class="col-md-6 col-lg-4">
                                <div class="border rounded p-3 text-center h-100 bg-light shadow-sm d-flex flex-column justify-content-between">
                                    <div>
                                        <i class="fas fa-id-card text-secondary fs-1 mb-3 mt-2"></i>
                                        <h6 class="fw-bold">KTP Ayah</h6>
                                        <?php if(!empty($siswa['doc_ktp_ayah']) && file_exists('uploads/siswa/'.$siswa['doc_ktp_ayah'])): ?>
                                            <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_ktp_ayah']) ?>" target="_blank" class="btn btn-sm btn-secondary text-white rounded-pill mt-2 w-100">
                                                <i class="fas fa-eye me-1"></i> Lihat Dokumen
                                            </a>
                                            <?php if($_SESSION['role'] == 'admin'): ?>
                                                <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_ktp_ayah']) ?>" download class="btn btn-sm btn-outline-secondary rounded-pill mt-1 w-100">
                                                    <i class="fas fa-download me-1"></i> Download
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <p class="text-muted small mt-2 mb-0">Belum ada dokumen</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-3 pt-2 border-top">
                                        <form method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-1">
                                            <input type="hidden" name="doc_type" value="doc_ktp_ayah">
                                            <input type="file" name="file_dokumen" class="form-control form-control-sm" required style="font-size: 11px;">
                                            <button type="submit" name="upload_dokumen" class="btn btn-sm btn-outline-primary" title="Unggah KTP Ayah"><i class="fas fa-upload"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- KTP Ibu -->
                            <div class="col-md-6 col-lg-4">
                                <div class="border rounded p-3 text-center h-100 bg-light shadow-sm d-flex flex-column justify-content-between">
                                    <div>
                                        <i class="fas fa-id-card text-danger fs-1 mb-3 mt-2"></i>
                                        <h6 class="fw-bold">KTP Ibu</h6>
                                        <?php if(!empty($siswa['doc_ktp_ibu']) && file_exists('uploads/siswa/'.$siswa['doc_ktp_ibu'])): ?>
                                            <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_ktp_ibu']) ?>" target="_blank" class="btn btn-sm btn-danger text-white rounded-pill mt-2 w-100">
                                                <i class="fas fa-eye me-1"></i> Lihat Dokumen
                                            </a>
                                            <?php if($_SESSION['role'] == 'admin'): ?>
                                                <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_ktp_ibu']) ?>" download class="btn btn-sm btn-outline-danger rounded-pill mt-1 w-100">
                                                    <i class="fas fa-download me-1"></i> Download
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <p class="text-muted small mt-2 mb-0">Belum ada dokumen</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-3 pt-2 border-top">
                                        <form method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-1">
                                            <input type="hidden" name="doc_type" value="doc_ktp_ibu">
                                            <input type="file" name="file_dokumen" class="form-control form-control-sm" required style="font-size: 11px;">
                                            <button type="submit" name="upload_dokumen" class="btn btn-sm btn-outline-primary" title="Unggah KTP Ibu"><i class="fas fa-upload"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Ijazah -->
                            <div class="col-md-6 col-lg-4">
                                <div class="border rounded p-3 text-center h-100 bg-light shadow-sm d-flex flex-column justify-content-between">
                                    <div>
                                        <i class="fas fa-file-alt text-primary fs-1 mb-3 mt-2"></i>
                                        <h6 class="fw-bold">Ijazah Terakhir</h6>
                                        <?php if(!empty($siswa['doc_ijazah']) && file_exists('uploads/siswa/'.$siswa['doc_ijazah'])): ?>
                                            <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_ijazah']) ?>" target="_blank" class="btn btn-sm btn-primary rounded-pill mt-2 w-100">
                                                <i class="fas fa-eye me-1"></i> Lihat Dokumen
                                            </a>
                                            <?php if($_SESSION['role'] == 'admin'): ?>
                                                <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_ijazah']) ?>" download class="btn btn-sm btn-outline-primary rounded-pill mt-1 w-100">
                                                    <i class="fas fa-download me-1"></i> Download
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <p class="text-muted small mt-2 mb-0">Belum ada dokumen</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-3 pt-2 border-top">
                                        <form method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-1">
                                            <input type="hidden" name="doc_type" value="doc_ijazah">
                                            <input type="file" name="file_dokumen" class="form-control form-control-sm" required style="font-size: 11px;">
                                            <button type="submit" name="upload_dokumen" class="btn btn-sm btn-outline-primary" title="Unggah Ijazah"><i class="fas fa-upload"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- SKL -->
                            <div class="col-md-6 col-lg-4">
                                <div class="border rounded p-3 text-center h-100 bg-light shadow-sm d-flex flex-column justify-content-between">
                                    <div>
                                        <i class="fas fa-file-signature text-success fs-1 mb-3 mt-2"></i>
                                        <h6 class="fw-bold">Surat Keterangan Lulus (SKL)</h6>
                                        <?php if(!empty($siswa['doc_skl']) && file_exists('uploads/siswa/'.$siswa['doc_skl'])): ?>
                                            <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_skl']) ?>" target="_blank" class="btn btn-sm btn-success rounded-pill mt-2 w-100">
                                                <i class="fas fa-eye me-1"></i> Lihat Dokumen
                                            </a>
                                            <?php if($_SESSION['role'] == 'admin'): ?>
                                                <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_skl']) ?>" download class="btn btn-sm btn-outline-success rounded-pill mt-1 w-100">
                                                    <i class="fas fa-download me-1"></i> Download
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <p class="text-muted small mt-2 mb-0">Belum ada dokumen</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-3 pt-2 border-top">
                                        <form method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-1">
                                            <input type="hidden" name="doc_type" value="doc_skl">
                                            <input type="file" name="file_dokumen" class="form-control form-control-sm" required style="font-size: 11px;">
                                            <button type="submit" name="upload_dokumen" class="btn btn-sm btn-outline-primary" title="Unggah SKL"><i class="fas fa-upload"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Dokumen & Informasi Bantuan -->
                            <?php 
                            $bantuans = json_decode($siswa['doc_bantuan'] ?? '[]', true);
                            $has_docs = is_array($bantuans) && count($bantuans) > 0;
                            $has_no = !empty($siswa['no_kartu_bantuan']);
                            if ($has_docs || $has_no):
                            ?>
                                <div class="col-12 mt-4">
                                    <h6 class="fw-bold mb-3 text-primary border-bottom pb-2">Informasi & Dokumen Bantuan</h6>
                                    <?php if ($has_no): ?>
                                        <p class="mb-3"><strong>Nomor Kartu Bantuan (KIP/PIP/KKS dll):</strong> <span class="badge bg-success px-3 py-2 fs-6"><?= htmlspecialchars($siswa['no_kartu_bantuan']) ?></span></p>
                                    <?php endif; ?>
                                    
                                    <?php if ($has_docs): ?>
                                        <div class="row g-3">
                                            <?php foreach ($bantuans as $idx => $bfile): ?>
                                                <?php if (file_exists('uploads/siswa/'.$bfile)): ?>
                                                    <div class="col-md-6 col-lg-4">
                                                        <div class="border rounded p-3 text-center bg-light shadow-sm">
                                                            <i class="fas fa-file-pdf text-danger fs-2 mb-2"></i>
                                                            <p class="small mb-2 text-truncate" title="<?= htmlspecialchars($bfile) ?>"><?= htmlspecialchars($bfile) ?></p>
                                                            <a href="uploads/siswa/<?= htmlspecialchars($bfile) ?>" target="_blank" class="btn btn-sm btn-outline-danger w-100 rounded-pill">Lihat Dokumen</a>
                                                            <?php if($_SESSION['role'] == 'admin'): ?>
                                                                <a href="uploads/siswa/<?= htmlspecialchars($bfile) ?>" download class="btn btn-sm btn-danger text-white w-100 rounded-pill mt-1"><i class="fas fa-download me-1"></i> Download</a>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- TAB JADWAL PELAJARAN -->
                    <div class="tab-pane fade" id="jadwal" role="tabpanel" aria-labelledby="jadwal-tab">
                        <h5 class="fw-bold mb-3 text-primary border-bottom pb-2">Jadwal Pelajaran Kelas <?= htmlspecialchars($siswa['nama_kelas'] ?? '-') ?></h5>
                        <?php if(empty($siswa['kelas_id'])): ?>
                            <div class="alert alert-warning">Siswa ini belum dimasukkan ke kelas mana pun.</div>
                        <?php else: 
                            $jadwal_res = $koneksi->query("
                                SELECT j.*, m.nama_mapel, g.nama as guru 
                                FROM jadwal j 
                                JOIN mapel m ON j.mapel_id = m.id 
                                LEFT JOIN guru g ON j.guru_id = g.id 
                                WHERE j.kelas_id = " . $siswa['kelas_id'] . " AND j.tahun_ajaran = '$tahun_ajaran_aktif' AND j.semester = $semester_aktif
                                ORDER BY FIELD(j.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), j.jam_mulai ASC
                            ");
                            
                            $jadwal_hari = ['Senin'=>[], 'Selasa'=>[], 'Rabu'=>[], 'Kamis'=>[], 'Jumat'=>[], 'Sabtu'=>[]];
                            while($jdwl = $jadwal_res->fetch_assoc()) {
                                $jadwal_hari[$jdwl['hari']][] = $jdwl;
                            }
                        ?>
                            <div class="row g-3">
                                <?php foreach($jadwal_hari as $hari => $list): ?>
                                <div class="col-md-6">
                                    <div class="card border shadow-sm">
                                        <div class="card-header bg-light py-2 fw-bold text-primary">
                                            <i class="fas fa-calendar-day me-2"></i> <?= $hari ?>
                                        </div>
                                        <ul class="list-group list-group-flush">
                                            <?php if(count($list)>0): foreach($list as $l): ?>
                                                <li class="list-group-item px-3 py-2">
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <span class="badge bg-secondary"><i class="far fa-clock"></i> <?= substr($l['jam_mulai'],0,5) ?> - <?= substr($l['jam_selesai'],0,5) ?></span>
                                                    </div>
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($l['nama_mapel']) ?></div>
                                                    <small class="text-muted"><i class="fas fa-user-tie me-1"></i> <?= htmlspecialchars($l['guru'] ?? '-') ?></small>
                                                </li>
                                            <?php endforeach; else: ?>
                                                <li class="list-group-item text-muted text-center py-3"><small>Kosong</small></li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </div></div>
        </div>
    </div>
</div>

<style>
.card-custom {
    border-radius: 15px;
    overflow: hidden;
}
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
.accordion-button:not(.collapsed) {
    background-color: #f8f9fa;
    box-shadow: inset 0 -1px 0 rgba(0,0,0,.125);
}
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('tab');
    if (tabParam) {
        const tabTrigger = document.querySelector('#' + tabParam + '-tab');
        if (tabTrigger) {
            const tab = new bootstrap.Tab(tabTrigger);
            tab.show();
        }
    }
});
</script>

<?php include 'layouts/footer.php'; ?>
