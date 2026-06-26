<?php
require_once 'koneksi.php';
cek_akses(['siswa']);

// Ambil data siswa
$stmt = $koneksi->prepare("
    SELECT s.*, k.nama_kelas, j.nama_jurusan 
    FROM siswa s 
    LEFT JOIN kelas k ON s.kelas_id = k.id 
    LEFT JOIN jurusan j ON k.jurusan_id = j.id 
    WHERE s.user_id = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();

if (!$siswa) {
    die("Data siswa tidak ditemukan.");
}

// Pastikan benar-benar lulus, lulus tertunda, keluar, atau mutasi, jika tidak redirect ke index.php
if (!in_array($siswa['status_lulus'], ['Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi'])) {
    header("Location: index.php");
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Ambil profil instansi untuk Kop Surat
$inst_res = $koneksi->query("SELECT * FROM instansi ORDER BY id DESC LIMIT 1");
$instansi = $inst_res->num_rows > 0 ? $inst_res->fetch_assoc() : null;
?>
<div class="container py-4">
    <div class="card card-custom border-0 shadow-sm overflow-hidden">
        <!-- Banner Sukses/Lulus/Lulus Tertunda/Keluar/Mutasi -->
        <?php 
            $is_tertunda = ($siswa['status_lulus'] == 'Lulus Tertunda');
            $is_mutasi = in_array($siswa['status_lulus'], ['Keluar', 'Mutasi']);
            if ($is_mutasi) {
                $banner_bg = 'bg-danger text-white';
                $banner_text_muted = 'text-white-50';
                $banner_title = 'STATUS: KELUAR / MUTASI';
                $banner_icon = 'fas fa-user-times';
                $banner_subtext = 'SMS (School Management System)';
            } else {
                $banner_bg = $is_tertunda ? 'bg-warning text-dark' : 'bg-success text-white';
                $banner_text_muted = $is_tertunda ? 'text-dark-50' : 'text-white-50';
                $banner_title = $is_tertunda ? 'STATUS KELULUSAN TERTUNDA' : 'PEMBERITAHUAN KELULUSAN SISWA';
                $banner_icon = 'fas fa-graduation-cap';
                $banner_subtext = 'Tahun Ajaran ' . htmlspecialchars($siswa['tahun_lulus'] ?: '-');
            }
        ?>
        <div class="<?= $banner_bg ?> text-center py-5 px-4 position-relative">
            <div class="position-absolute top-50 start-50 translate-middle" style="opacity: 0.1; font-size: 10rem; pointer-events: none;">
                <i class="<?= $banner_icon ?>"></i>
            </div>
            <i class="<?= $banner_icon ?> fs-1 mb-3"></i>
            <h2 class="fw-bold mb-1"><?= $banner_title ?></h2>
            <p class="mb-0 <?= $banner_text_muted ?>"><?= $banner_subtext ?></p>
        </div>

        <div class="card-body-custom p-5">
            <?php if ($instansi): ?>
                <!-- Kop Surat / Info Instansi -->
                <div class="text-center mb-5 border-bottom pb-4">
                    <h4 class="fw-bold mb-1 text-primary"><?= htmlspecialchars($instansi['nama_instansi']) ?></h4>
                    <p class="text-muted mb-0 small">NPSN: <?= htmlspecialchars($instansi['npsn'] ?: '-') ?> | Telp: <?= htmlspecialchars($instansi['no_telpon'] ?: '-') ?></p>
                    <p class="text-muted mb-0 small"><?= htmlspecialchars($instansi['alamat'] ?: '-') ?></p>
                </div>
            <?php endif; ?>

            <?php if ($is_mutasi): ?>
                <div class="text-center mb-5">
                    <p class="mb-1 text-muted fs-5">Menginformasikan bahwa status siswa berikut saat ini adalah <strong><?= htmlspecialchars($siswa['status_lulus']) ?></strong>:</p>
                    <h3 class="fw-bold text-dark mt-3 mb-4"><?= htmlspecialchars($siswa['nama']) ?></h3>
                </div>

                <div class="row justify-content-center mb-5">
                    <div class="col-md-8">
                        <table class="table table-borderless bg-light rounded p-4">
                            <tr>
                                <td width="35%" class="fw-bold text-muted ps-3">NISN</td>
                                <td width="5%">:</td>
                                <td class="fw-bold"><?= htmlspecialchars($siswa['nisn'] ?: '-') ?></td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-muted ps-3">NIS</td>
                                <td>:</td>
                                <td><?= htmlspecialchars($siswa['nis'] ?: '-') ?></td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-muted ps-3">Kelas Terakhir</td>
                                <td>:</td>
                                <td><?= htmlspecialchars($siswa['nama_kelas'] ?? '-') ?> <?= $siswa['nama_jurusan'] ? ' - ' . htmlspecialchars($siswa['nama_jurusan']) : '' ?></td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-muted ps-3">Status Siswa</td>
                                <td>:</td>
                                <td><span class="badge bg-danger px-3 py-2 fs-6"><?= htmlspecialchars($siswa['status_lulus']) ?></span></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="alert alert-danger px-4 py-3 shadow-sm border-0 text-center mx-auto" style="max-width: 600px;">
                    <i class="fas fa-exclamation-circle me-2"></i> <strong>Pemberitahuan:</strong> Akun Anda telah dinonaktifkan dari sistem pembelajaran sekolah karena status Anda yang telah keluar/mutasi. Silakan hubungi bagian Tata Usaha / Administrasi sekolah untuk memproses berkas fisik atau surat mutasi Anda.
                </div>

                <div class="text-center mt-5">
                    <a href="siswa_cetak.php?id=<?= $siswa['id'] ?>" target="_blank" class="btn btn-outline-primary py-3 px-5 rounded-pill fw-bold me-2">
                        <i class="fas fa-print me-2"></i> Cetak Biodata Terakhir
                    </a>
                    <a href="nilai_siswa.php" class="btn btn-outline-success py-3 px-5 rounded-pill fw-bold me-2">
                        <i class="fas fa-file-alt me-2"></i> Lihat Nilai Rapor
                    </a>
                    <a href="logout.php" class="btn btn-danger py-3 px-5 rounded-pill fw-bold">
                        <i class="fas fa-sign-out-alt me-2"></i> Keluar Aplikasi
                    </a>
                </div>
            <?php else: ?>
                <div class="text-center mb-5">
                    <p class="mb-1 text-muted fs-5">Berdasarkan keputusan rapat Dewan Guru tentang kriteria kelulusan siswa, dengan ini menerangkan bahwa:</p>
                    <h3 class="fw-bold text-dark mt-3 mb-4"><?= htmlspecialchars($siswa['nama']) ?></h3>
                </div>

                <!-- Detail Siswa -->
                <div class="row justify-content-center mb-5">
                    <div class="col-md-8">
                        <table class="table table-borderless bg-light rounded p-4">
                            <tr>
                                <td width="35%" class="fw-bold text-muted ps-3">NISN</td>
                                <td width="5%">:</td>
                                <td class="fw-bold"><?= htmlspecialchars($siswa['nisn'] ?: '-') ?></td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-muted ps-3">NIS</td>
                                <td>:</td>
                                <td><?= htmlspecialchars($siswa['nis'] ?: '-') ?></td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-muted ps-3">Kelas / Program</td>
                                <td>:</td>
                                <td><?= htmlspecialchars($siswa['nama_kelas'] ?? '-') ?> <?= $siswa['nama_jurusan'] ? ' - ' . htmlspecialchars($siswa['nama_jurusan']) : '' ?></td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-muted ps-3">Tahun Kelulusan</td>
                                <td>:</td>
                                <td><span class="badge bg-secondary px-3 py-2 fs-6"><?= htmlspecialchars($siswa['tahun_lulus'] ?: '-') ?></span></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="text-center mb-5">
                    <p class="mb-2 text-muted fw-bold text-uppercase" style="letter-spacing: 1px;">Dinyatakan:</p>
                    <?php if ($is_tertunda): ?>
                        <span class="badge bg-warning text-dark px-5 py-3 fs-3 shadow-sm rounded-pill">
                            <i class="fas fa-exclamation-triangle me-2"></i> L U L U S &nbsp; T E R T U N D A
                        </span>
                        <div class="d-flex justify-content-center mt-3">
                            <div class="alert alert-warning px-4 py-3 text-start shadow-sm border-0" style="max-width: 600px;">
                                <i class="fas fa-info-circle me-2"></i> <strong>Informasi:</strong> Kelulusan Anda saat ini ditangguhkan/tertunda karena ada persyaratan akademik atau administrasi yang belum terpenuhi. Silakan hubungi pihak sekolah (BK/Wali Kelas) untuk info selengkapnya.
                            </div>
                        </div>
                    <?php else: ?>
                        <span class="badge bg-success px-5 py-3 fs-3 shadow-sm rounded-pill">
                            <i class="fas fa-check-circle me-2"></i> L U L U S
                        </span>
                    <?php endif; ?>
                </div>

                <div class="border-top pt-4">
                    <h5 class="fw-bold mb-3 text-secondary"><i class="fas fa-file-download me-2"></i> Unduh Berkas Kelulusan</h5>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <?php if ($siswa['doc_biodata'] && file_exists('uploads/siswa/' . $siswa['doc_biodata'])): ?>
                                <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_biodata']) ?>" target="_blank" class="btn btn-success text-white w-100 py-3 rounded-pill fw-bold">
                                    <i class="fas fa-print me-2"></i> Unduh Biodata
                                </a>
                            <?php else: ?>
                                <a href="siswa_cetak.php?id=<?= $siswa['id'] ?>" target="_blank" class="btn btn-outline-primary w-100 py-3 rounded-pill fw-bold">
                                    <i class="fas fa-print me-2"></i> Cetak Biodata
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-3">
                            <?php if ($siswa['doc_transkrip'] && file_exists('uploads/siswa/' . $siswa['doc_transkrip'])): ?>
                                <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_transkrip']) ?>" target="_blank" class="btn btn-success text-white w-100 py-3 rounded-pill fw-bold">
                                    <i class="fas fa-file-contract me-2"></i> Unduh Transkrip Nilai
                                </a>
                            <?php else: ?>
                                <a href="transkrip.php?id=<?= $siswa['id'] ?>" class="btn btn-outline-success w-100 py-3 rounded-pill fw-bold">
                                    <i class="fas fa-file-contract me-2"></i> Transkrip Nilai (Sistem)
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-3">
                            <?php if ($siswa['doc_skl'] && file_exists('uploads/siswa/' . $siswa['doc_skl'])): ?>
                                <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_skl']) ?>" target="_blank" class="btn btn-success text-white w-100 py-3 rounded-pill fw-bold">
                                    <i class="fas fa-certificate me-2"></i> Unduh SKL
                                </a>
                            <?php else: ?>
                                <button class="btn btn-light w-100 py-3 rounded-pill fw-bold text-muted" disabled>
                                    <i class="fas fa-certificate me-2"></i> SKL Belum Tersedia
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-3">
                            <?php if ($siswa['doc_ijazah'] && file_exists('uploads/siswa/' . $siswa['doc_ijazah'])): ?>
                                <a href="uploads/siswa/<?= htmlspecialchars($siswa['doc_ijazah']) ?>" target="_blank" class="btn btn-warning text-white w-100 py-3 rounded-pill fw-bold">
                                    <i class="fas fa-graduation-cap me-2"></i> Unduh Ijazah Resmi
                                </a>
                            <?php else: ?>
                                <button class="btn btn-light w-100 py-3 rounded-pill fw-bold text-muted" disabled>
                                    <i class="fas fa-graduation-cap me-2"></i> Ijazah Belum Tersedia
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="row g-3 mt-2">
                        <div class="col-md-12">
                            <a href="nilai_siswa.php" class="btn btn-outline-primary w-100 py-3 rounded-pill fw-bold">
                                <i class="fas fa-file-alt me-2"></i> Lihat Nilai Rapor
                            </a>
                        </div>
                    </div>
                </div>

                <div class="mt-5 text-center bg-light p-4 rounded text-muted">
                    <i class="fas fa-info-circle me-1"></i> Jika terdapat perbedaan data atau berkas kelulusan Anda belum lengkap, silakan hubungi bagian Tata Usaha sekolah.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
include 'layouts/footer.php';
?>
