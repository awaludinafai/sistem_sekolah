<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru']);

if (!isset($_GET['id'])) {
    header("Location: guru.php");
    exit;
}

$id = (int)$_GET['id'];

// Pastikan guru hanya bisa melihat profilnya sendiri (jika rolenya guru)
if ($_SESSION['role'] == 'guru') {
    // Ambil id guru dari user_id
    $stmt = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $guru_login = $stmt->get_result()->fetch_assoc();
    
    if (!$guru_login || $guru_login['id'] != $id) {
        header("Location: index.php");
        exit;
    }
}

$query = "SELECT * FROM guru WHERE id = ?";
$stmt = $koneksi->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$guru = $stmt->get_result()->fetch_assoc();

if (!$guru) {
    echo "<script>alert('Data guru/tendik tidak ditemukan!'); window.location='guru.php';</script>";
    exit;
}

// Handler untuk upload dokumen dari guru / admin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_dokumen'])) {
    $doc_type = bersihkan_input($_POST['doc_type']);
    $valid_types = ['doc_sk_pertama', 'doc_buku_rekening', 'doc_npwp', 'photo'];
    
    if (in_array($doc_type, $valid_types)) {
        $upload_dir = 'uploads/guru/';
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
                header("Location: guru_profil.php?id=$id&msg=invalid_file_type");
                exit;
            }
            
            $subfolder = date('Y/m');
            $upload_dir_sub = $upload_dir . $subfolder . '/';
            if (!is_dir($upload_dir_sub)) mkdir($upload_dir_sub, 0777, true);
            
            $name = $subfolder . '/' . time() . '_' . uniqid() . '_' . $file_key . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", $filename);
            
            if (move_uploaded_file($_FILES['file_dokumen']['tmp_name'], $upload_dir . $name)) {
                // Hapus berkas lama jika ada
                $old_file = $guru[$doc_type] ?? '';
                if (!empty($old_file) && file_exists($upload_dir . $old_file)) {
                    @unlink($upload_dir . $old_file);
                }
                
                // Update di database
                $stmt_up = $koneksi->prepare("UPDATE guru SET $doc_type = ? WHERE id = ?");
                $stmt_up->bind_param("si", $name, $id);
                $stmt_up->execute();
                
                header("Location: guru_profil.php?id=$id&msg=upload_success");
                exit;
            } else {
                header("Location: guru_profil.php?id=$id&msg=upload_failed");
                exit;
            }
        }
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Profil Guru & Tendik</h3>
    <a href="guru.php" class="btn btn-secondary">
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
                    <?php if($guru['photo'] && file_exists('uploads/guru/'.$guru['photo'])): ?>
                        <img src="uploads/guru/<?= htmlspecialchars($guru['photo']) ?>" alt="Foto" class="rounded-circle shadow" style="width: 150px; height: 150px; object-fit: cover; border: 4px solid #fff;">
                    <?php else: ?>
                        <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center shadow" style="width: 150px; height: 150px; border: 4px solid #fff; font-size: 4rem;">
                            <i class="fas fa-user-tie"></i>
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
                
                <h4 class="fw-bold mb-1"><?= htmlspecialchars($guru['nama']) ?></h4>
                <p class="text-muted mb-3">NIP: <?= htmlspecialchars($guru['nip'] ?: '-') ?></p>
                
                <div class="d-flex justify-content-center mb-4">
                    <span class="badge bg-primary rounded-pill px-3 py-2 me-2" style="font-size: 0.9rem;">
                        <i class="fas fa-briefcase me-1"></i> <?= htmlspecialchars($guru['jabatan'] ?: 'Staf') ?>
                    </span>
                    <span class="badge bg-success rounded-pill px-3 py-2" style="font-size: 0.9rem;">
                        <i class="fas fa-user-shield me-1"></i> <?= htmlspecialchars($guru['jenis_gtk'] ?: 'Guru') ?>
                    </span>
                </div>

                <ul class="list-group list-group-flush text-start mt-4">
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span class="text-muted"><i class="fas fa-phone-alt me-2"></i> No. HP</span>
                        <span class="fw-medium"><?= htmlspecialchars($guru['no_hp'] ?: '-') ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span class="text-muted"><i class="fas fa-envelope me-2"></i> Email</span>
                        <span class="fw-medium text-truncate" style="max-width: 180px;"><?= htmlspecialchars($guru['email'] ?: '-') ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span class="text-muted"><i class="fas fa-info-circle me-2"></i> Status</span>
                        <span class="fw-medium"><?= htmlspecialchars($guru['status_pegawai'] ?: '-') ?></span>
                    </li>
                </ul>

                <div class="mt-4">
                    <a href="guru_cetak.php?id=<?= $guru['id'] ?>" class="btn btn-warning text-white w-100 rounded-pill mb-2" target="_blank">
                        <i class="fas fa-print me-1"></i> Cetak Biodata
                    </a>
                    <?php if(in_array($_SESSION['role'], ['admin', 'kepsek', 'kurikulum'])): ?>
                        <a href="guru_form.php?id=<?= $guru['id'] ?>" class="btn btn-outline-primary w-100 rounded-pill">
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
                        <button class="nav-link active fw-bold" id="kepegawaian-tab" data-bs-toggle="tab" data-bs-target="#kepegawaian" type="button" role="tab" aria-selected="true">Kepegawaian</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" id="pribadi-tab" data-bs-toggle="tab" data-bs-target="#pribadi" type="button" role="tab" aria-selected="false">Data Pribadi & Keluarga</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" id="kontak-tab" data-bs-toggle="tab" data-bs-target="#kontak" type="button" role="tab" aria-selected="false">Kontak</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" id="dokumen-tab" data-bs-toggle="tab" data-bs-target="#dokumen" type="button" role="tab" aria-selected="false">Dokumen Lampiran</button>
                    </li>
                    <?php if($guru['jenis_gtk'] == 'Guru'): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" id="jadwal-tab" data-bs-toggle="tab" data-bs-target="#jadwal" type="button" role="tab" aria-selected="false">Jadwal Mengajar</button>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="card-body-custom pt-4">
                <div class="tab-content" id="profilTabsContent">
                    
                    <!-- TAB KEPEGAWAIAN -->
                    <div class="tab-pane fade show active" id="kepegawaian" role="tabpanel" aria-labelledby="kepegawaian-tab">
                        <h5 class="fw-bold mb-3 text-primary border-bottom pb-2">Informasi Kepegawaian & Jabatan</h5>
                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">NIP</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['nip'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">NUPTK</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['nuptk'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">NRG (Nomor Registrasi Guru)</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['nrg'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">NPWP</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['npwp'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Jenis GTK</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['jenis_gtk'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Status Pegawai</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['status_pegawai'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Jabatan</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['jabatan'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Tahun Masuk</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['tahun_masuk'] ?: '-') ?></div>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="text-muted small">No. SK Pengangkatan</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['no_sk_pengangkatan'] ?: '-') ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB DATA PRIBADI & KELUARGA -->
                    <div class="tab-pane fade" id="pribadi" role="tabpanel" aria-labelledby="pribadi-tab">
                        <h5 class="fw-bold mb-3 text-primary border-bottom pb-2">Informasi Pribadi</h5>
                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">NIK</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['nik'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Tempat, Tanggal Lahir</label>
                                <div class="fw-medium">
                                    <?= htmlspecialchars($guru['tempat_lahir'] ?: '-') ?>, 
                                    <?= $guru['tanggal_lahir'] ? date('d-m-Y', strtotime($guru['tanggal_lahir'])) : '-' ?>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Jenis Kelamin</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['jenis_kelamin'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Agama</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['agama'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Pendidikan Terakhir</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['pendidikan_terakhir'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Nama Universitas</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['nama_universitas'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Nama Ibu Kandung</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['nama_ibu_kandung'] ?: '-') ?></div>
                            </div>
                        </div>

                        <h5 class="fw-bold mb-3 text-primary border-bottom pb-2 mt-2">Informasi Keluarga</h5>
                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Status Perkawinan</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['status_perkawinan'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Jumlah Anak</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['jumlah_anak'] ?? '0') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Nama Suami / Istri</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['nama_pasangan'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">No. HP Suami / Istri</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['no_hp_pasangan'] ?: '-') ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB KONTAK -->
                    <div class="tab-pane fade" id="kontak" role="tabpanel" aria-labelledby="kontak-tab">
                        <h5 class="fw-bold mb-3 text-primary border-bottom pb-2">Informasi Kontak & Domisili</h5>
                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">No. HP / WhatsApp</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['no_hp'] ?: '-') ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Email Resmi</label>
                                <div class="fw-medium"><?= htmlspecialchars($guru['email'] ?: '-') ?></div>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="text-muted small">Alamat Lengkap</label>
                                <div class="fw-medium"><?= nl2br(htmlspecialchars($guru['alamat'] ?: '-')) ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB DOKUMEN LAMPIRAN -->
                    <div class="tab-pane fade" id="dokumen" role="tabpanel" aria-labelledby="dokumen-tab">
                        <div class="row g-4">
                            <!-- SK Pengangkatan Pertama -->
                            <div class="col-md-6 col-lg-4">
                                <div class="border rounded p-3 text-center h-100 bg-light shadow-sm d-flex flex-column justify-content-between">
                                    <div>
                                        <i class="fas fa-file-contract text-info fs-1 mb-3 mt-2"></i>
                                        <h6 class="fw-bold">SK Pengangkatan Pertama</h6>
                                        <?php if(!empty($guru['doc_sk_pertama']) && file_exists('uploads/guru/'.$guru['doc_sk_pertama'])): ?>
                                            <a href="uploads/guru/<?= htmlspecialchars($guru['doc_sk_pertama']) ?>" target="_blank" class="btn btn-sm btn-info text-white rounded-pill mt-2 w-100">
                                                <i class="fas fa-eye me-1"></i> Lihat Dokumen
                                            </a>
                                        <?php else: ?>
                                            <p class="text-muted small mt-2 mb-0">Belum ada dokumen</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-3 pt-2 border-top">
                                        <form method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-1">
                                            <input type="hidden" name="doc_type" value="doc_sk_pertama">
                                            <input type="file" name="file_dokumen" class="form-control form-control-sm" required style="font-size: 11px;">
                                            <button type="submit" name="upload_dokumen" class="btn btn-sm btn-outline-primary" title="Unggah SK Pertama"><i class="fas fa-upload"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Buku Rekening -->
                            <div class="col-md-6 col-lg-4">
                                <div class="border rounded p-3 text-center h-100 bg-light shadow-sm d-flex flex-column justify-content-between">
                                    <div>
                                        <i class="fas fa-book text-warning fs-1 mb-3 mt-2"></i>
                                        <h6 class="fw-bold">Buku Rekening</h6>
                                        <?php if(!empty($guru['doc_buku_rekening']) && file_exists('uploads/guru/'.$guru['doc_buku_rekening'])): ?>
                                            <a href="uploads/guru/<?= htmlspecialchars($guru['doc_buku_rekening']) ?>" target="_blank" class="btn btn-sm btn-warning text-white rounded-pill mt-2 w-100">
                                                <i class="fas fa-eye me-1"></i> Lihat Dokumen
                                            </a>
                                        <?php else: ?>
                                            <p class="text-muted small mt-2 mb-0">Belum ada dokumen</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-3 pt-2 border-top">
                                        <form method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-1">
                                            <input type="hidden" name="doc_type" value="doc_buku_rekening">
                                            <input type="file" name="file_dokumen" class="form-control form-control-sm" required style="font-size: 11px;">
                                            <button type="submit" name="upload_dokumen" class="btn btn-sm btn-outline-primary" title="Unggah Buku Rekening"><i class="fas fa-upload"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- NPWP -->
                            <div class="col-md-6 col-lg-4">
                                <div class="border rounded p-3 text-center h-100 bg-light shadow-sm d-flex flex-column justify-content-between">
                                    <div>
                                        <i class="fas fa-id-card text-danger fs-1 mb-3 mt-2"></i>
                                        <h6 class="fw-bold">NPWP (Scan / Foto)</h6>
                                        <?php if(!empty($guru['doc_npwp']) && file_exists('uploads/guru/'.$guru['doc_npwp'])): ?>
                                            <a href="uploads/guru/<?= htmlspecialchars($guru['doc_npwp']) ?>" target="_blank" class="btn btn-sm btn-danger text-white rounded-pill mt-2 w-100">
                                                <i class="fas fa-eye me-1"></i> Lihat Dokumen
                                            </a>
                                        <?php else: ?>
                                            <p class="text-muted small mt-2 mb-0">Belum ada dokumen</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-3 pt-2 border-top">
                                        <form method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-1">
                                            <input type="hidden" name="doc_type" value="doc_npwp">
                                            <input type="file" name="file_dokumen" class="form-control form-control-sm" required style="font-size: 11px;">
                                            <button type="submit" name="upload_dokumen" class="btn btn-sm btn-outline-primary" title="Unggah NPWP"><i class="fas fa-upload"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB JADWAL MENGAJAR -->
                    <?php if($guru['jenis_gtk'] == 'Guru'): ?>
                    <div class="tab-pane fade" id="jadwal" role="tabpanel" aria-labelledby="jadwal-tab">
                        <h5 class="fw-bold mb-3 text-primary border-bottom pb-2">Jadwal Mengajar Mingguan (TA: <?= htmlspecialchars($tahun_ajaran_aktif) ?>, Semester: <?= htmlspecialchars($semester_aktif) ?>)</h5>
                        <?php 
                            $jadwal_res = $koneksi->query("
                                SELECT j.*, m.nama_mapel, k.nama_kelas 
                                FROM jadwal j 
                                JOIN mapel m ON j.mapel_id = m.id 
                                JOIN kelas k ON j.kelas_id = k.id 
                                WHERE j.guru_id = " . $guru['id'] . " AND j.tahun_ajaran = '$tahun_ajaran_aktif' AND j.semester = $semester_aktif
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
                                                    <span class="badge bg-primary"><?= htmlspecialchars($l['nama_kelas']) ?></span>
                                                </div>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($l['nama_mapel']) ?></div>
                                            </li>
                                        <?php endforeach; else: ?>
                                            <li class="list-group-item text-muted text-center py-3"><small>Tidak ada jam mengajar</small></li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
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
