<?php
require_once 'koneksi.php';
cek_akses(['admin']); // Hanya Admin yang memiliki akses penuh ke manajemen data

$role = $_SESSION['role'];
$user_id = (int)$_SESSION['user_id'];
$msg = isset($_GET['msg']) ? bersihkan_input($_GET['msg']) : '';
$error_msg = isset($_GET['err']) ? urldecode($_GET['err']) : '';

// 1. ACTION: DOWNLOAD BACKUP
if (isset($_GET['action']) && $_GET['action'] == 'download') {
    $dbname = "edata_sekolah";
    $backup_name = $dbname . "_backup_" . date("Y-m-d_H-i-s") . ".sql";
    
    // Bersihkan buffer output yang ada sebelumnya agar file tidak rusak
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    
    header('Content-Type: application/octet-stream');
    header("Content-Transfer-Encoding: Binary");
    header("Content-disposition: attachment; filename=\"".$backup_name."\"");
    
    // Tulis data secara berkala (streaming)
    echo "-- Backup Database SMS (School Management System) (Kecuali FAQ)\n";
    echo "-- Dibuat pada: " . date("Y-m-d H:i:s") . "\n\n";
    echo "SET FOREIGN_KEY_CHECKS=0;\n\n";
    
    $tables = [];
    $result = $koneksi->query("SHOW TABLES");
    while ($row = $result->fetch_row()) {
        $table_name = $row[0];
        // Sesuai request: KECUALI FAQ (lewati tabel faq atau faq_absensi jika ada di masa depan)
        if ($table_name === 'faq' || strpos($table_name, 'faq') !== false) {
            continue;
        }
        $tables[] = $table_name;
    }
    
    foreach ($tables as $table) {
        $result = $koneksi->query("SELECT * FROM `$table`");
        $num_fields = $result->field_count;
        $num_rows = $result->num_rows;
        
        echo "DROP TABLE IF EXISTS `$table`;\n";
        $row2 = $koneksi->query("SHOW CREATE TABLE `$table`")->fetch_row();
        echo $row2[1] . ";\n\n";
        
        for ($i = 0; $i < $num_rows; $i++) {
            $row = $result->fetch_row();
            echo "INSERT INTO `$table` VALUES(";
            for ($j = 0; $j < $num_fields; $j++) {
                if (isset($row[$j])) {
                    echo "'" . $koneksi->real_escape_string($row[$j]) . "'";
                } else {
                    echo "NULL";
                }
                if ($j < ($num_fields - 1)) {
                    echo ',';
                }
            }
            echo ");\n";
        }
        echo "\n\n\n";
        flush(); // Kirim data di buffer PHP/Server ke browser per tabel
    }
    
    echo "SET FOREIGN_KEY_CHECKS=1;\n";
    exit;
}

// 2. ACTION: IMPORT DATA
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action_import'])) {
    if (isset($_FILES['backup_file']) && $_FILES['backup_file']['error'] == UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['backup_file']['tmp_name'];
        $file_content = file_get_contents($file_tmp);
        
        // Nonaktifkan check constraints asing
        $koneksi->query("SET FOREIGN_KEY_CHECKS=0");
        
        $import_success = true;
        $error_message = '';
        
        try {
            if ($koneksi->multi_query($file_content)) {
                do {
                    if ($res = $koneksi->store_result()) {
                        $res->free();
                    }
                    if ($koneksi->errno) {
                        $import_success = false;
                        $error_message = $koneksi->error;
                        break;
                    }
                } while ($koneksi->more_results() && $koneksi->next_result());
                
                // Periksa kegagalan kueri terakhir setelah loop selesai
                if ($import_success && $koneksi->errno) {
                    $import_success = false;
                    $error_message = $koneksi->error;
                }
            } else {
                $import_success = false;
                $error_message = $koneksi->error;
            }
        } catch (mysqli_sql_exception $e) {
            $import_success = false;
            $error_message = $e->getMessage();
        }
        
        $koneksi->query("SET FOREIGN_KEY_CHECKS=1");
        
        if ($import_success) {
            header("Location: backup.php?msg=import_success");
            exit;
        } else {
            $error = urlencode($error_message);
            header("Location: backup.php?msg=import_failed&err=$error");
            exit;
        }
    } else {
        header("Location: backup.php?msg=import_failed&err=" . urlencode("Gagal mengunggah berkas. Pastikan berkas terpilih dengan benar."));
        exit;
    }
}

// 3. ACTION: CLEAR DATA
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action_clear'])) {
    $tables_to_clear = [
        'absensi', 'catatan_wali', 'ekskul_absensi', 'ekskul_nilai', 'ekskul_siswa',
        'ekskul', 'nilai', 'tugas_submit', 'materi_pembelajaran', 'rpp', 'jadwal', 
        'mapel_kelas', 'mapel', 'sarpras', 'keuangan', 'siswa', 'kelas', 'jurusan', 'guru'
    ];
    
    $koneksi->query("SET FOREIGN_KEY_CHECKS=0");
    
    $success = true;
    foreach ($tables_to_clear as $tbl) {
        // Cek apakah tabel ini ada di database sebelum TRUNCATE
        $check = $koneksi->query("SHOW TABLES LIKE '$tbl'");
        if ($check && $check->num_rows > 0) {
            if (!$koneksi->query("TRUNCATE TABLE `$tbl`")) {
                $success = false;
                break;
            }
        }
    }
    
    if ($success) {
        // Hapus semua pengguna kecuali user yang sedang login saat ini dan pengguna ber-role Admin lainnya
        if (!$koneksi->query("DELETE FROM users WHERE id != $user_id AND role != 'admin'")) {
            $success = false;
        }
    }
    
    $koneksi->query("SET FOREIGN_KEY_CHECKS=1");
    
    if ($success) {
        header("Location: backup.php?msg=clear_success");
        exit;
    } else {
        $error = urlencode($koneksi->error);
        header("Location: backup.php?msg=clear_failed&err=$error");
        exit;
    }
}

$hide_footer = false;
include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Cadangan & Manajemen Data</h3>
</div>

<?php if ($msg === 'import_success'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i> <strong>Sukses!</strong> Data berhasil diimpor dari file cadangan.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php elseif ($msg === 'import_failed'): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i> <strong>Gagal!</strong> Impor data gagal dilakukan.
        <?php if (!empty($error_msg)): ?>
            <br><small class="text-dark">Detail: <?= htmlspecialchars($error_msg) ?></small>
        <?php endif; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php elseif ($msg === 'clear_success'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i> <strong>Sukses!</strong> Seluruh data transaksi aplikasi berhasil dibersihkan dari database.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php elseif ($msg === 'clear_failed'): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i> <strong>Gagal!</strong> Pembersihan data gagal dilakukan.
        <?php if (!empty($error_msg)): ?>
            <br><small class="text-dark">Detail: <?= htmlspecialchars($error_msg) ?></small>
        <?php endif; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Card Backup -->
    <div class="col-md-6">
        <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
            <div class="card-header bg-primary text-white py-3 border-0">
                <h5 class="card-title mb-0 fw-bold"><i class="fas fa-download me-2"></i> Ekspor / Cadangan Data</h5>
            </div>
            <div class="card-body py-4 d-flex flex-column justify-content-between">
                <div>
                    <p class="text-muted">Gunakan fitur ini untuk mengunduh seluruh data aplikasi (siswa, guru, nilai, absen, dll) dalam bentuk berkas SQL. Berkas ini dapat digunakan sewaktu-waktu untuk memulihkan data.</p>
                    <div class="alert alert-info py-2" role="alert" style="font-size: 13px;">
                        <i class="fas fa-info-circle me-1"></i> Data bantuan/FAQ sekolah <strong>tidak ikut dicadangkan</strong> sesuai dengan konfigurasi pengecualian.
                    </div>
                </div>
                <div class="d-grid mt-3">
                    <a href="backup.php?action=download" class="btn btn-primary fw-bold py-2"><i class="fas fa-file-download me-2"></i> Unduh Berkas Cadangan</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Impor -->
    <div class="col-md-6">
        <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
            <div class="card-header bg-success text-white py-3 border-0">
                <h5 class="card-title mb-0 fw-bold"><i class="fas fa-upload me-2"></i> Impor Data Aplikasi</h5>
            </div>
            <div class="card-body py-4 d-flex flex-column justify-content-between">
                <form action="backup.php" method="POST" enctype="multipart/form-data">
                    <p class="text-muted">Pulihkan data aplikasi Anda dari file cadangan database yang sebelumnya telah diunduh.</p>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted">Pilih Berkas Cadangan</label>
                        <input type="file" name="backup_file" class="form-control" accept=".sql" required>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" name="action_import" class="btn btn-success fw-bold py-2"><i class="fas fa-file-import me-2"></i> Mulai Impor Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Card Clear Data -->
    <div class="col-md-12">
        <div class="card border-0 shadow-sm border-start border-danger border-5" style="border-radius: 12px; overflow: hidden;">
            <div class="card-body py-4">
                <div class="row align-items-center">
                    <div class="col-lg-9">
                        <h5 class="text-danger fw-bold mb-2"><i class="fas fa-radiation me-2"></i> Danger Zone: Bersihkan Semua Data Aplikasi</h5>
                        <p class="text-muted mb-0">Fitur ini akan menghapus <strong>seluruh data siswa, guru, kelas, mata pelajaran, jadwal, absensi, keuangan, nilai rapor, dan tugas</strong> dari database. Pengaturan Instansi, Tahun Pelajaran, dan akun-akun Administrator utama akan <strong>tetap dipertahankan</strong> agar Anda tidak kehilangan akses masuk aplikasi.</p>
                        <div class="alert alert-warning mt-3 mb-0 py-2" role="alert" style="font-size: 13px;">
                            <i class="fas fa-exclamation-triangle me-1"></i> <strong>Perhatian:</strong> Tindakan ini bersifat permanen dan tidak dapat dibatalkan! Harap pastikan Anda telah mencadangkan database terlebih dahulu sebelum melakukan pembersihan data.
                        </div>
                    </div>
                    <div class="col-lg-3 text-lg-end mt-3 mt-lg-0">
                        <button type="button" class="btn btn-danger fw-bold py-2.5 px-4" data-bs-toggle="modal" data-bs-target="#clearModal">
                            <i class="fas fa-trash-alt me-2"></i> Bersihkan Semua Data
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Pembersihan Data -->
<div class="modal fade" id="clearModal" tabindex="-1" aria-labelledby="clearModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form action="backup.php" method="POST" class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="clearModalLabel"><i class="fas fa-exclamation-triangle me-2"></i> Konfirmasi Pembersihan Data</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda benar-benar yakin ingin menghapus seluruh data transaksi di aplikasi SMS (School Management System)?</p>
                <p class="text-danger fw-bold">Tindakan ini akan menghapus permanen:</p>
                <ul class="text-muted" style="font-size: 14px;">
                    <li>Seluruh data siswa aktif dan data alumni/mutasi</li>
                    <li>Seluruh data guru & tenaga kependidikan (GTK)</li>
                    <li>Seluruh data kelas, jurusan, mata pelajaran, dan jadwal</li>
                    <li>Seluruh data nilai akademik rapor dan pengumpulan tugas</li>
                    <li>Seluruh data riwayat absensi dan nota pengeluaran keuangan</li>
                    <li>Seluruh akun pengguna non-admin (siswa, guru, orang tua)</li>
                </ul>
                <p class="mb-0 text-dark font-monospace" style="font-size: 13px;">Untuk melanjutkan, silakan konfirmasi bahwa Anda telah menyetujui konsekuensi di atas.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="action_clear" class="btn btn-danger fw-bold">Ya, Bersihkan Semua Data</button>
            </div>
        </form>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
